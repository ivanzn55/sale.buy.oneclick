<?php

use Bitrix\Currency\CurrencyManager;
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Mail\Event;
use Bitrix\Sale\Basket;
use Bitrix\Sale\Delivery;
use Bitrix\Sale\Order;
use Bitrix\Sale\PaySystem;
use Bitrix\Sale\Fuser;


Loader::includeModule('iblock');
Loader::includeModule('sale');
Loader::includeModule('catalog');

class ByuOneClickComponent extends \CBitrixComponent implements Controllerable
{

    /** @var Order $order */
    protected $order;

    protected $arElementId = [];

    /**
     * @return void
     */
    public function executeComponent()
    {
        global $APPLICATION;

        $this->arResult['user'] = [
            'NAME' => '',
            'PHONE' => '',
            'EMAIL' => '',
        ];
        if (CurrentUser::get()->getId()) {

            $userData = \Bitrix\Main\UserTable::getRow([
                'filter' => ['=ID' => CurrentUser::get()->getId()],
                'select' => ['ID','PHONE' => 'PERSONAL_PHONE'],
            ]);     

            $this->arResult['user']['NAME'] = CurrentUser::get()->getFullName();
            $this->arResult['user']['PHONE'] = $formatted = '+' . preg_replace('/^8/', '7', preg_replace('/\D/', '', $userData['PHONE']));
            $this->arResult['user']['EMAIL'] = CurrentUser::get()->getEmail();
        }

        $this->arResult['USE_FIELD_EMAIL'] = $this->arParams['USE_FIELD_EMAIL'];
        $this->arResult['USE_FIELD_COMMENT'] = $this->arParams['USE_FIELD_COMMENT'];

        $this->arResult["CAPTCHA_CODE"] = null;
        if (!isset($this->arParams['USE_CAPTCHA'])) {
            $this->arParams['USE_CAPTCHA'] = 'N';
        }
        if ($this->arParams['USE_CAPTCHA'] === 'Y') {
            $this->arResult["CAPTCHA_CODE"] = htmlspecialchars($APPLICATION->CaptchaGetCode());
        }

        $this->arResult['ITEMS'] = $this->getItems()['ITEMS'];

        $this->includeComponentTemplate();
    }

    public function getItems(){

        $siteId = Context::getCurrent()->getSite();
        $basket = Basket::loadItemsForFUser(Fuser::getId(),$siteId)->getOrderableItems();


        $productsList = [];
        $productsListInfo = [];
        $productIds = [];

        foreach ($basket as $basketItem) {
            $productIds[] = $basketItem->getProductId();
            $basketPropertyCollection = $basketItem->getPropertyCollection();
            $properties = $basketPropertyCollection->getPropertyValues();
            $strProps = '';
            foreach ($properties as $property) {
                $strProps .= $property["NAME"] . ':' . $property["VALUE"]."<hr>";
            }

            $productsList[$basketItem->getId()] = [
                'ID' => $basketItem->getId(),
                'PRODUCT_ID' => $basketItem->getProductId(),
                'NAME' => $basketItem->getField('NAME'),
                'QUANTITY' => $basketItem->getQuantity(),
                'PRICE' => $basketItem->getPrice(),
                'SUM' => $basketItem->getFinalPrice(),
                'PRODUCT_PARAMS' => $strProps,
            ];
        }

        $arSelectProducts = ['ID', 'IBLOCK_ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'PROPERTY_ARTICLE', 'PROPERTY_SHOW_PRICE'];
        $arFilterProducts = ['ID'=>$productIds];
        $resProductList = \CIBlockElement::GetList(['ID'=>'ASC'], $arFilterProducts, false, false, $arSelectProducts);
        while($arItem = $resProductList->GetNext()) {

            $productsListInfo[$arItem['ID']]['DETAIL_PAGE_URL'] = $arItem['DETAIL_PAGE_URL'];
            $productsListInfo[$arItem['ID']]['NAME'] = $arItem['NAME'];
            $productsListInfo[$arItem['ID']]['PREVIEW_PICTURE'] = \CFile::GetPath($arItem['PREVIEW_PICTURE']);
            $productsListInfo[$arItem['ID']]['SHOW_PRICE'] = $arItem['PROPERTY_SHOW_PRICE_VALUE'] === 'Да';

        }

        foreach($productsList as $k => $product){

            $info = $productsListInfo[$product['PRODUCT_ID']] ?? false;

            if($info){
                $productsList[$k] = array_merge($productsList[$k], $info);
            }

        }

        return ['ITEMS' => $productsList];

    }



    /**
     * @return int
     */
    protected function getProductId()
    {
        if ($this->arParams['PRODUCT_ID']) {
            return intval($this->arParams['PRODUCT_ID']);
        }
        return 0;
    }

    /**
     * @return array[]
     */
    public function configureActions(): array
    {
        return [
            'sendForm' => [
                'prefilters' => [],
            ],
        ];
    }

    /**
     * Обработчик для формы с результатами
     * @param $requestData
     * @return array
     */
    public function sendFormAction()
    {
        $errors = [];

        try {

            Loader::includeModule('sale');
            Loader::includeModule('catalog');

            $request = Application::getInstance()->getContext()->getRequest();
            $paramsRequest = $request->getPostList()->toArray();
            $required = ['NAME', 'PHONE', 'AGREE_PROCESSING'];

            foreach($required as  $param){
                if(!isset($paramsRequest[$param]) || !trim($paramsRequest[$param])){
                    $errors[$param] = 'Обязательно для заполнения';
                }
            }


            if($errors){
                throw new \Exception('Неверно заполнены поля');
            }


            $siteId = Context::getCurrent()->getSite();
            $currency = CurrencyManager::getBaseCurrency();
            $basket = Basket::loadItemsForFUser(Fuser::getId(),$siteId);

            $orderId = false;
            $userId = CurrentUser::get()->getId();

            if(!$userId){
                $userId = \CSaleUser::GetAnonymousUserID();
            }

            if($order = Order::create($siteId,$userId,$currency))
            {

                $order->setPersonTypeId(1);
                $order->setBasket($basket);

                $shipmentCollection = $order->getShipmentCollection();
                $shipment = $shipmentCollection->createItem();
                $service = Delivery\Services\Manager::getById(Delivery\Services\EmptyDeliveryService::getEmptyDeliveryServiceId());
                $shipment->setFields(array(
                    'DELIVERY_ID' => $service['ID'],
                    'DELIVERY_NAME' => $service['NAME'],
                ));
                $shipmentItemCollection = $shipment->getShipmentItemCollection();

                foreach ($basket as $position)
                {
                    $shipmentItem = $shipmentItemCollection->createItem($position);
                    $shipmentItem->setQuantity($position->getQuantity());
                }


                $paymentCollection = $order->getPaymentCollection();
                $payment = $paymentCollection->createItem();

                $paymentId = 2;

                $paySystemService = PaySystem\Manager::getObjectById($paymentId);
                $payment->setFields(array(
                    'PAY_SYSTEM_ID' => $paySystemService->getField("PAY_SYSTEM_ID"),
                    'PAY_SYSTEM_NAME' => $paySystemService->getField("NAME"),
                ));

                $propertyCollection = $order->getPropertyCollection();
                $nameProp = $propertyCollection->getPayerName();

                if($paramsRequest['NAME']){
                    $nameProp->setValue($paramsRequest['NAME']);
                }

                if($paramsRequest['EMAIL']){
                    $emailProp = $propertyCollection->getUserEmail();
                    $emailProp->setValue($paramsRequest['EMAIL']);
                }

                if($paramsRequest['PHONE']){
                    $phoneProp = $propertyCollection->getPhone();
                    $phoneProp->setValue($paramsRequest['PHONE']);
                }

                $payment->setField('SUM', $order->getPrice());

                $order->setField('USER_DESCRIPTION', $paramsRequest['COMMENT']);

                $order->doFinalAction(true);

                $result = $order->save();

                if($result->isSuccess())

                {

                    $orderId = $order->getId();
                    $accountNumber = $order->getField('ACCOUNT_NUMBER'); // генерируемый номер заказа
                }

                else

                {
                    throw new \Exception("Ошибка создания заказа: ".implode(", ",$result->getErrorMessages()));
                }
            }

            return [
                'orderId' => $orderId,
                'success' => true,
                'message' => 'Заявка отправлена'
            ];
        } catch (\Throwable $e) {

            return [
                'orderId' => false,
                'success' => false,
                'error' => $e->getMessage(),
                'errors' =>  $errors
            ];
        }
    }



    function getUserByEmail($email,$newUserProps)
    {

        if(!$email)
            return false;

        $user = \Bitrix\Main\UserTable::getRow(array(

            'filter' => array(

                '=LOGIN' => $email,

            ),

            'select' => array('ID')

        ));

        if($user['ID'])

        {

            return $user['ID'];

        }

        else

        {

            $user = new \CUser;

            $fields = self::getDefaultData(array_merge($newUserProps,array('EMAIL'=>$email)));


            $fields = array_merge($newUserProps,$fields);

            $addRes = $user->Add($fields);

            if(!intval($addRes))
                $GLOBALS['APPLICATION']->ThrowException($user->LAST_ERROR);

            return intval($addRes);

        }

    }

    function getDefaultData($userProps)
    {

        $userEmail = isset($userProps['EMAIL']) ? trim((string)$userProps['EMAIL']) : '';

        $newName = '';

        $newLastName = '';

        $fio = isset($userProps['FIO']) ? trim((string)$userProps['FIO']) : '';

        if (!empty($fio))

        {

            $arNames = explode(' ', $fio);

            if (isset($arNames[1]))

            {

                $newName = $arNames[1];

                $newLastName = $arNames[0];

            }

            else

            {

                $newName = $arNames[0];

            }

        }



        $groupIds = [];

        $defaultGroups = Option::get('main', 'new_user_registration_def_group', '');

        if (!empty($defaultGroups))
        {
            $groupIds = explode(',', $defaultGroups);
        }

        $arPolicy = $GLOBALS["USER"]->GetGroupPolicy($groupIds);
        $passwordMinLength = (int)$arPolicy['PASSWORD_LENGTH'];
        if ($passwordMinLength <= 0)
        {
            $passwordMinLength = 6;
        }

        $passwordChars = array(

            'abcdefghijklnmopqrstuvwxyz',

            'ABCDEFGHIJKLNMOPQRSTUVWXYZ',

            '0123456789',

        );

        if ($arPolicy['PASSWORD_PUNCTUATION'] === 'Y')

        {

            $passwordChars[] = ",.<>/?;:'\"[]{}\|`~!@#\$%^&*()-_+=";

        }

        $newPassword = \Bitrix\Main\Security\Random::getStringByCharsets($passwordMinLength + 2, implode('',$passwordChars));



        return array(

            'EMAIL' => $userEmail,

            'LOGIN' => $userEmail,

            'NAME' => $newName,

            'LAST_NAME' => $newLastName,

            'PASSWORD' => $newPassword,

            'PASSWORD_CONFIRM' => $newPassword,

            'GROUP_ID' => $groupIds

        );

    }


}

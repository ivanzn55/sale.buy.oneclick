<? if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;
?>
<div class="one-click-form">

    <?//echo "<pre>"; var_dump($arResult['ITEMS']); echo "</pre>";?>

    <div class="one-click-form__title">
        <?php echo Loc::getMessage("ITB_ONECLICK_TITLE_FORM"); ?>
    </div>

    <div class="one-click-form__basket">

        <?foreach($arResult['ITEMS'] as $item){?>
        <div class="one-click-form__basket-item js-basket-item-row">
            <a href="<?=$item["DETAIL_PAGE_URL"]?>" class="one-click-form__basket-item-image">

                <?if($item["PREVIEW_PICTURE"]){?>
                    <?$image['SRC'] = $item["PREVIEW_PICTURE"];?>
                <?}else{?>
                    <?$image['SRC'] = $this->GetFolder().'/images/no_photo.png';?>
                <?}?>

                <img src="<?=$image['SRC']?>" alt="" class="one-click-form__basket-item-img">
            </a>
            <div class="one-click-form__basket-item-desc">
                <a href="<?=$item["DETAIL_PAGE_URL"]?>" class="one-click-form__basket-item-name"><?=$item["NAME"]?></a>
                <div class="one-click-form__basket-item-quantity"><?=$item["QUANTITY"]?> шт.</div>
                <?if($item['SHOW_PRICE'] && $item['PRICE']){?>
                    <div class="one-click-form__price">
                        <?=CCurrencyLang::CurrencyFormat($item['PRICE'], 'RUB', true);?>
                    </div>
                <?}?>
            </div>
            <div class="one-click-form__basket-item-actions">

                <div class="one-click-form__favorite js-favorite-set" data-favorite-id="<?=$item['PRODUCT_ID']?>">
                    <svg width="20" height="19" viewBox="0 0 20 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 4.69428C8 -0.000160456 1 0.49984 1 6.49987C1 12.4999 10 17.5001 10 17.5001C10 17.5001 19 12.4999 19 6.49987C19 0.49984 12 -0.000160456 10 4.69428Z" stroke="#8D94A0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </div>

                <div class="one-click-form__delete js-remove-basket" data-id="<?=$item['ID']?>">
                    <svg width="18" height="20" viewBox="0 0 18 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M16 5L15.1327 17.1425C15.0579 18.1891 14.187 19 13.1378 19H4.86224C3.81296 19 2.94208 18.1891 2.86732 17.1425L2 5M7 9V15M11 9V15M12 5V2C12 1.44772 11.5523 1 11 1H7C6.44772 1 6 1.44772 6 2V5M1 5H17" stroke="#8D94A0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </div>

            </div>


        </div>
        <?}?>

    </div>


    <div class="one-click-form__form">

        <div class="one-click-form__title"><?php echo Loc::getMessage("ITB_ONECLICK_TITLE2_FORM"); ?></div>

        <form action="" method="post" enctype="multipart/form-data" data-form="oneclick">
            <div class="one-click-form__status" data-form="result"></div>
            <?= bitrix_sessid_post() ?>
            <div class="one-click-form__form-fields">

                <div class="one-click-form__row">
                    <label class="one-click-form__label" for="order-user-name">Ваше имя</label>
                    <input class="one-click-form__input" id="order-user-name" name="NAME" value="<?=$arResult['user']['NAME']?>" type="text" placeholder="<?php echo Loc::getMessage("ITB_ONECLICK_USER_NAME"); ?>">
                </div>

                <?php if ($arResult['USE_FIELD_EMAIL'] === 'Y') { ?>
                <div class="one-click-form__row">
                    <label class="one-click-form__label" for="order-user-email">E-mail</label>
                    <input class="one-click-form__input" id="order-user-email" name="EMAIL" value="<?=$arResult['user']['EMAIL']?>" type="tel" placeholder="<?php echo Loc::getMessage("ITB_ONECLICK_USER_EMAIL"); ?>">
                </div>
                <?php } ?>

                <div class="one-click-form__row">
                    <label class="one-click-form__label" for="order-user-phone">Телефон</label>
                    <input class="one-click-form__input" id="order-user-phone" name="PHONE" value="<?=$arResult['user']['PHONE']?>" type="text" placeholder="<?php echo Loc::getMessage("ITB_ONECLICK_USER_PHONE"); ?>">
                </div>

                <?php //if ($arResult['USE_FIELD_COMMENT'] === 'Y') { ?>
                <div class="one-click-form__row">
                    <label class="one-click-form__label" for="order-comment">Комментарий к заказу</label>
                    <textarea id="order-comment" class="one-click-form__textarea" name="COMMENT"  cols="30" rows="10" placeholder="<?php echo Loc::getMessage("ITB_ONECLICK_USER_COMMENT"); ?>"></textarea>
                </div>
                <?php // } ?>


                <div class="one-click-form__row agree">

                    <label class="one-click-form__checkbox">
                        <input name="AGREE_PROCESSING" value="Y" type="checkbox" checked>
                        <span class="one-click-form__checkbox-icon"></span>
                        <span class="one-click-form__checkbox-caption">
                             Нажимая кнопку “Отправить”, Вы соглашаетесь c условиями <a target="_blank" href="/privace/">политики конфиденциальности</a>
                        </span>
                    </label>


                </div>

            <div class="one-click-form__footer">

                <div class="one-click-form__buttons">

                    <button class="one-click-form__button one-click-form__button--cancel" type="button" data-micromodal-close><?php echo Loc::getMessage("ITB_ONECLICK_BTN_CLOSE"); ?></button>
                    <button class="one-click-form__button one-click-form__button--submit" type="submit"><?php echo Loc::getMessage("ITB_ONECLICK_BTN_SUBMIT"); ?></button>
                </div>
            </div>

        </form>
    </div>

</div>
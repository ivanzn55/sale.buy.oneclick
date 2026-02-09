<?php
use Bitrix\Main\Localization\Loc;
Loc::loadMessages(__FILE__);

$arComponentParameters = array(
    "PARAMETERS" => array(
        "PRODUCT_ID" => [
            "PARENT" => "BASE",
            "NAME" => Loc::getMessage("ITB_ONECLICK_PRODUCT_ID"),
            "TYPE" => "STRING",
            "DEFAULT" => "#ELEMENT_ID#"
        ],
        "USE_FIELD_COMMENT" => [
            "PARENT" => "BASE",
            "NAME" => Loc::getMessage("ITB_ONECLICK_USE_FIELD_COMMENT"),
            'TYPE' => 'CHECKBOX',
            "DEFAULT" => "Y"
        ],
        "USE_FIELD_EMAIL" => [
            "PARENT" => "BASE",
            "NAME" => Loc::getMessage("ITB_ONECLICK_USE_FIELD_EMAIL"),
            'TYPE' => 'CHECKBOX',
            "DEFAULT" => "Y"
        ],
        "USE_CAPTCHA" => [//
            "PARENT" => "BASE",
            "NAME" => Loc::getMessage("ITB_ONECLICK_CAPTCHA"),
            'TYPE' => 'CHECKBOX',
            "DEFAULT" => "Y"
        ]
    ),
);
<?php

use Bitrix\Iblock\IblockTable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

// Выбор инфоблока
$paramIblockValues = [];
$iblocks = IblockTable::getList([
    'filter' => [
        'ACTIVE' => 'Y',
    ],
    'order' => [
        'NAME' => 'ASC',
    ],
    'select' => [
        'ID',
        'NAME',
    ],
])->fetchCollection();
foreach ($iblocks as $iblock) {
    $iblockId = $iblock->getId();
    $paramIblockValues[$iblockId] = sprintf('%s (%s)', $iblock->getName(), $iblockId);
}

$arComponentParameters = [
    'PARAMETERS' => [
        'IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'ID инфоблока веб-формы',
            'TYPE' => 'LIST',
            'VALUES' => $paramIblockValues,
            'DEFAULT' => '',
            'ADDITIONAL_VALUES' => 'Y',
            'REFRESH' => 'N',
        ],
        'FORM_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'ID формы на странице',
            'TYPE' => 'STRING',
            'DEFAULT' => ''
        ],
    ]
];

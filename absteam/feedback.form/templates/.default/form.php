<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 */

if (empty($arResult['FORM']['FIELDS'])) {
    return;
}
?>

<form id="<?= $arResult['FORM']['ID'] ?>" action="<?= $arResult['FORM']['ACTION'] ?>" method="<?= $arResult['FORM']['METHOD'] ?>">
    <?php
    foreach ($arResult['FORM']['FIELDS'] as $field) {
        // Для вывода различных типов полей
        match ($field['type']) {
            'S' => include 'fields/text.php',
        };
    }
    ?>

    <button type="submit">Отправить</button>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        addSubmitHandler('<?= $arResult['FORM']['ID'] ?>');
    });
</script>
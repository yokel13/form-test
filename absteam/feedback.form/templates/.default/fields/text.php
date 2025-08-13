<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 * @var array $field
 */
?>

<label for="<?= $arResult['FORM']['ID'] ?>_field_<?= $field['id'] ?>">
    <?= ($field['name'] . ($field['isRequired'] ? '*' : '')) ?>
</label>

<?php if ($field['rows'] > 1) { ?>
    <textarea id="<?= $arResult['FORM']['ID'] ?>_field_<?= $field['id'] ?>"
              name="<?= $field['code'] ?>"
              cols="<?= $field['cols'] ?>"
              rows="<?= $field['rows'] ?>"
              <?= $field['isRequired'] ? 'required' : '' ?>></textarea>
<?php } else { ?>
    <input id="<?= $arResult['FORM']['ID'] ?>_field_<?= $field['id'] ?>"
           type="text"
           name="<?= $field['code'] ?>"
           size="<?= $field['cols'] ?>"
           <?= $field['isRequired'] ? 'required' : '' ?>
    />
<?php } ?>

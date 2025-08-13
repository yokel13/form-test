<?php

use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\UrlManager;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Iblock\PropertyTable;
use Bitrix\Main\Loader;

/**
 * Форма обратной связи
 *
 * @property array $arResult
 */
class AbsteamFeedbackFormComponent extends CBitrixComponent implements Controllerable, Errorable
{

    /**
     * Метод по умолчанию (actionStart)
     */
    public const DEFAULT_ACTION = 'start';

    /**
     * @var string Метод
     */
    protected string $action = self::DEFAULT_ACTION;

    /**
     * @var ErrorCollection Коллекция ошибок
     */
    protected ErrorCollection $errorCollection;

    /**
     * @var array Параметры компонента
     */
    protected array $params = [];

    /**
     * @inheritdoc
     */
    public function configureActions(): array
    {
        return [
            'send' => [
                'prefilters' => []
            ]
        ];
    }

    /**
     * @param $component
     */
    public function __construct($component = null)
    {
        parent::__construct($component);

        $this->errorCollection = new ErrorCollection();
    }

    /**
     * @return array
     */
    public function startAction(): array
    {
        // Проверка настроек
        foreach (['IBLOCK_ID', 'FORM_ID'] as $param) {
            if (!$this->getParam($param)) {
                $this->throwInvalidParam($param);
            }
        }

        return [
            'FORM' => [
                'ID' => $this->getParam('FORM_ID'),
                'FIELDS' => $this->getFormFields($this->getParam('IBLOCK_ID')),
                'ACTION' => $this->getActionUri('send', $this->getParams()),
                'METHOD' => 'POST',
            ],
        ];
    }

    /**
     * Обработчик формы
     *
     * @return array|null
     */
    public function sendAction(): ?array
    {
        $formFields = $this->getFormFields($this->request->get('IBLOCK_ID'));

        // Валидация
        if (!$this->validate($formFields)) {
            return null;
        }

        // Поля формы
        $propertyValues = [];
        foreach ($formFields as $field) {
            $propertyValues[$field['code']] = $this->request->get($field['code']);
        }

        // Сохраняем в инфоблок
        if (!$this->addElement($this->request->get('IBLOCK_ID'), $propertyValues)) {
            return null;
        }

        return [];
    }

    /**
     * @inheritdoc
     */
    public function onPrepareComponentParams($arParams): array
    {
        $this->params = $arParams;

        return $arParams;
    }

    /**
     * @inheritdoc
     */
    public function executeComponent(): void
    {
        try {
            $method = $this->action . 'Action';
            if (!method_exists($this, $method)) {
                $this->throwMethodNotFound($method);
            }

            // Выполняем нужный метод компонента
            $this->arResult = $this->{$method}();

            // Подключаем шаблон
            $this->includeComponentTemplate();
        } catch (Exception $e) {
            ShowError($e->getMessage());
        }
    }

    /**
     * Возвращает ссылку на action компонента
     *
     * @param string $action
     * @param array $params
     * @param bool $absolute
     * @return string
     */
    public function getActionUri(string $action, array $params = [], bool $absolute = false): string
    {
        return UrlManager::getInstance()->createByBitrixComponent($this, $action, $params, $absolute)->getUri();
    }

    /**
     * Возвращает параметры компонента
     *
     * @return array
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Возвращает значение указанного параметра компонента
     *
     * @param string $param
     * @return mixed
     */
    public function getParam(string $param): mixed
    {
        return $this->params[$param] ?? null;
    }

    /**
     * @inheritdoc
     */
    public function getErrors(): array
    {
        return $this->errorCollection->toArray();
    }

    /**
     * @inheritdoc
     */
    public function getErrorByCode($code): Error
    {
        return $this->errorCollection->getErrorByCode($code);
    }

    /**
     * Добавляет ошибку в коллекцию
     *
     * @param string $error
     * @param string $code
     * @param array $params
     * @return void
     */
    public function addError(string $error, string $code = '', array $params = []): void
    {
        $this->errorCollection[] = new Error($error, $code, $params);
    }

    /**
     * Проверяет, есть ли ошибки в коллекции
     *
     * @return bool
     */
    public function hasErrors(): bool
    {
        return count($this->errorCollection) > 0;
    }

    /**
     * Выбрасывает исключение, если в компоненте отсутствует вызываемый метод
     *
     * @param string $method
     * @return void
     */
    protected function throwMethodNotFound(string $method): void
    {
        throw new BadMethodCallException(
            sprintf('Method %s not found in %s', $method, get_class($this))
        );
    }

    /**
     * Выбрасывает исключение, если не заполнен параметр компонента
     *
     * @param string $param
     * @return void
     */
    protected function throwInvalidParam(string $param): void
    {
        throw new InvalidArgumentException("Не заполнен параметр $param");
    }

    /**
     * Получает поля формы из инфоблока
     *
     * @param int $iblockId
     * @return array
     */
    private function getFormFields(int $iblockId): array
    {
        $props = PropertyTable::getList([
            'filter' => [
                'IBLOCK_ID' => $iblockId,
                'PROPERTY_TYPE' => 'S',
                'ACTIVE' => 'Y',
            ],
            'select' => [
                'ID',
                'NAME',
                'CODE',
                'COL_COUNT',
                'ROW_COUNT',
                'PROPERTY_TYPE',
                'IS_REQUIRED',
            ],
            'order' => [
                'SORT' => 'ASC',
            ],
        ])->fetchCollection();

        $result = [];
        foreach ($props as $prop) {
            $result[] = [
                'id' => $prop->getId(),
                'name' => $prop->getName(),
                'code' => $prop->getCode(),
                'cols' => $prop->getColCount(),
                'rows' => $prop->getRowCount(),
                'type' => $prop->getPropertyType(),
                'isRequired' => $prop->getIsRequired(),
            ];
        }

        return $result;
    }

    /**
     * Валидация обязательных полей формы
     *
     * @param array $formFields
     * @return bool
     */
    private function validate(array $formFields = []): bool
    {
        foreach ($formFields as $field) {
            if (!$field['isRequired']) {
                continue;
            }

            if (empty($this->request->get($field['code']))) {
                $this->addError('Не заполнено поле ' . $field['name'], $field['code']);
            }
        }

        return !$this->hasErrors();
    }

    /**
     * Добавляет элемент в инфоблок
     *
     * @param int $iblockId
     * @param array $fields
     * @return bool
     */
    private function addElement(int $iblockId, array $fields): bool
    {
        Loader::includeModule('iblock');

        $element = new CIBlockElement;
        $elementId = (int)$element->Add([
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'N',
            'NAME' => 'Отзыв от ' . date('d.m.Y H:i:s'),
            'PROPERTY_VALUES' => $fields,
        ]);

        if ($elementId <= 0) {
            $this->addError(strip_tags($element->LAST_ERROR));

            return false;
        }

        return true;
    }

}
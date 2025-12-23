<?php

namespace Filtron\SimpleFiltron;

class FiltronConfigData {

    /**
         * @var object[]
         * @var FieldConfig[]
         */
    public function __construct( private array $fieldData, private array $fieldConfig ) {}

    /**
     * @return FieldConfig[]
     */
    public function getFieldConfig(): array {
        return $this->fieldConfig;
    }

    /**
     * @return object[]
     */
    public function getFieldData(): array {
        return $this->fieldData;
    }
}

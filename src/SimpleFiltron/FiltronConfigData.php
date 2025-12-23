<?php

namespace Filtron\SimpleFiltron;

readonly class FiltronConfigData {

    /**
         * @param object[]      $fieldData
         * @param FieldConfig[] $fieldConfig
         */
    public function __construct( public array $fieldData, public array $fieldConfig ) {}

}

<?php

namespace Filtron\SimpleFiltron;

use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
readonly class FiltronConfigData {

    /**
         * @param object[]      $fieldData
         * @param FieldConfig[] $fieldConfig
         */
    public function __construct( public array $fieldData, public array $fieldConfig ) {}

}

<?php

namespace Filtron\Support;

use Filtron\FieldConfig;
use Filtron\Dto\FieldConfigDto;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated('This class is deprecated and will be removed as FieldConfigDto does not support external data loading functionality')]
final readonly class FieldDataLoaderContext {

    public function __construct( public mixed $item, public FieldConfig|FieldConfigDto $fieldConfig ) {}
}

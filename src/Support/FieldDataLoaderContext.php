<?php

namespace Filtron\Support;

use Filtron\FieldConfig;
use Filtron\Dto\FieldConfigDto;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
final readonly class FieldDataLoaderContext {

    public function __construct( public mixed $item, public FieldConfig|FieldConfigDto $fieldConfig ) {}
}

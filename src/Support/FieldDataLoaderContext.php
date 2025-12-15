<?php

namespace Filtron\Support;

use Filtron\FieldConfig;

final readonly class FieldDataLoaderContext {

    public function __construct( public mixed $item, public FieldConfig $fieldConfig ) {}
}

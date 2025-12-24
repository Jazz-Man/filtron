<?php

namespace Filtron\SimpleFiltron;

use Closure;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
class FieldLoadConfig {

    public function __construct( public FieldConfig $fieldConfig, public Closure $loader ) {}

}

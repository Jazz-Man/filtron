<?php

namespace Filtron\SimpleFiltron;

use Closure;

class FieldLoadConfig {

    public function __construct( public FieldConfig $fieldConfig, public Closure $loader ) {}

}

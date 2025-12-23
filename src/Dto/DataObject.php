<?php

namespace Filtron\Dto;

use AllowDynamicProperties;
use stdClass;

#[AllowDynamicProperties]
final class DataObject extends stdClass {

    public function __construct( private readonly mixed $__entity ) {}

    public function getEntity(): mixed {
        return $this->__entity;
    }
}

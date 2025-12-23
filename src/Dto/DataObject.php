<?php

namespace Filtron\Dto;

use AllowDynamicProperties;
use stdClass;

#[AllowDynamicProperties]
final class DataObject extends stdClass {

    public readonly object $__entity;

    public function __construct( array|object $__entity ) {

        $this->__entity = (object) $__entity;

    }
}

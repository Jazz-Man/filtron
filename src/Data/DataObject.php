<?php

namespace Filtron\Data;

use AllowDynamicProperties;
use Exception;
use stdClass;

#[AllowDynamicProperties]
final class DataObject extends stdClass {

    public readonly object $__entity;

    public function __construct( array|object $__entity ) {

        $this->__entity = (object) $__entity;

    }

    /**
     * @throws Exception
     */
    public function __set( string $name, mixed $value ): void {
        // check if property if already exists
        if ( property_exists( $this, $name ) ) {
            throw new Exception( \sprintf( 'Property %s already exists', $name ) );
        }

        $this->{$name} = $value;

    }

    /**
     * @throws Exception
     */
    public function __get( string $name ): mixed {

        if ( ! property_exists( $this, $name ) ) {
            throw new Exception( \sprintf( 'Property %s does not exist', $name ) );
        }

        return $this->{$name};
    }
}

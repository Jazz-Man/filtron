<?php

namespace Filtron\Traits;

use ArrayIterator;
use Closure;
use Exception;
use Iterator;
use IteratorAggregate;
use IteratorIterator;

trait ResolveIteratorTrait {

    /**
         * Resolve source (Closure or iterable) to Iterator.
         *
         * @throws Exception
         */
    public function resolveIterator( Closure|iterable $source ): Iterator {
        // If Closure, call it to get iterable
        $resolved = $source instanceof Closure ? $source() : $source;

        if ( $resolved instanceof Iterator ) {
            return $resolved;
        }

        if ( $resolved instanceof IteratorAggregate ) {
            return $resolved->getIterator();
        }

        if ( \is_array( $resolved ) ) {
            return new ArrayIterator( $resolved );
        }

        return new IteratorIterator( $resolved );
    }
}

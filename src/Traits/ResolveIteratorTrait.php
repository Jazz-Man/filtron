<?php

namespace Filtron\Traits;

use ArrayIterator;
use Closure;
use Exception;
use Filtron\Exceptions\DeserializationException;
use Generator;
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

    public function mapIterator( callable|Closure $callback, Closure|iterable $source ): Generator {

        /**
         * @throws Exception
         */
        $newSource = function ( callable $callback ) use ( $source ): Generator {
            foreach ( $this->resolveIterator( source: $source ) as $key => $value ) {

                if ( ! is_iterable( $value ) ) {

                    throw new DeserializationException( \sprintf( 'Cannot deserialize non-iterable value. Got: %s', get_debug_type( $value ) ) );
                }

                yield $key => $callback( $value, $key );
            }
        };

        yield from $newSource( $callback );

    }
}

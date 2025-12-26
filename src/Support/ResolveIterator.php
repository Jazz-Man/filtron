<?php

namespace Filtron\Support;

use ArrayIterator;
use Closure;
use Exception;
use Filtron\Exceptions\DeserializationException;
use Generator;
use Iterator;
use IteratorAggregate;
use IteratorIterator;

class ResolveIterator {

    /**
         * @throws Exception
         */
    public static function resolveIterator( Closure|iterable $source ): ArrayIterator|Iterator|IteratorIterator {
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

    /**
     * @throws Exception
     */
    public static function mapIterator( callable $mapCallback, Closure|iterable $source ): Generator {

        $callback = self::prepareClosure( $mapCallback );

        if ( null === $callback ) {
            throw new Exception( 'Callback is null' );
        }

        foreach ( self::resolveIterator( $source ) as $key => $value ) {
            if ( ! is_iterable( $value ) ) {
                throw new DeserializationException( \sprintf( 'Cannot deserialize non-iterable value. Got: %s', get_debug_type( $value ) ) );
            }

            yield $key => $callback( $value, $key );
        }
    }

    public static function prepareClosure( callable|Closure|null $closure ): ?Closure {
        if ( null === $closure ) {
            return null;
        }

        return $closure instanceof Closure ? $closure : Closure::fromCallable( $closure );
    }
}

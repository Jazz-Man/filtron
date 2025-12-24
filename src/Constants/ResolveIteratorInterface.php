<?php

namespace Filtron\Constants;

use Closure;
use Generator;
use Iterator;
use IteratorAggregate;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
interface ResolveIteratorInterface extends IteratorAggregate {

    /**
         * Resolve source (Closure or iterable) to Iterator.
         */
    public function resolveIterator( Closure|iterable $source ): Iterator;

    public function mapIterator( callable $callback, Closure|iterable $source ): Generator;
}

<?php

namespace Filtron\Constants;

use Closure;
use Iterator;
use IteratorAggregate;

interface ResolveIteratorInterface extends IteratorAggregate {

    /**
         * Resolve source (Closure or iterable) to Iterator.
         */
    public function resolveIterator( Closure|iterable $source ): Iterator;
}

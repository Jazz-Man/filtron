<?php

namespace Filtron\Tests\MockData\Simple;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;

class FailingBatchLoaderForTest implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_individual';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        throw new Exception('Batch loading failed');
    }
}
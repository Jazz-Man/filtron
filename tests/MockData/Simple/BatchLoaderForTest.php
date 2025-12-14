<?php

namespace Filtron\Tests\MockData\Simple;

use Filtron\Contracts\FieldDataLoaderInterface;

class BatchLoaderForTest implements FieldDataLoaderInterface
{
    public function load(mixed $value, mixed $context): mixed
    {
        return $value . '_individual';
    }

    public function loadBatch(array $values, mixed $context): array
    {
        $results = [];
        foreach ($values as $key => $value) {
            if ($value === 'error') {
                $results[$key] = null;
            } else {
                $results[$key] = $value . '_batch';
            }
        }
        return $results;
    }
}
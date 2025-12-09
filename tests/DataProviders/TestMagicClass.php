<?php

namespace Filtron\Tests\DataProviders;

class TestMagicClass {

    private array $data = [
            'name' => 'John',
            'age' => 30,
        ];

    public function __isset( string $name ): bool {
        return isset( $this->data[$name] );
    }

    public function __get( string $name ) {
        return $this->data[$name] ?? null;
    }
}

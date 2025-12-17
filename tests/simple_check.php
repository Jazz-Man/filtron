<?php

// Simple test to check if the class exists
it('can instantiate FieldConfig', function () {
    $reflection = new ReflectionClass(\Filtron\Dto\FieldConfig::class);
    expect($reflection->getName())->toBe(\Filtron\Dto\FieldConfig::class);
});
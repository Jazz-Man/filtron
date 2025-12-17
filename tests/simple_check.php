<?php

// Simple test to check if the class exists
it('can instantiate FieldConfig', function () {
    $reflection = new ReflectionClass(\Filtron\Dto\FieldConfigDto::class);
    expect($reflection->getName())->toBe(\Filtron\Dto\FieldConfigDto::class);
});
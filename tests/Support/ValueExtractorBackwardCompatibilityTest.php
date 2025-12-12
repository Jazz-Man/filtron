<?php

use Filtron\Support\ValueExtractor;
use Filtron\FieldConfig;
use Filtron\Enums\Type;

// Test backward compatibility - existing functionality should still work
it('maintains backward compatibility without FieldConfig parameter', function () {
    $data = ['user' => ['name' => 'John', 'age' => 30]];
    
    $result = ValueExtractor::get($data, 'user.name');
    expect($result)->toBe('John');
    
    $result2 = ValueExtractor::get($data, 'user.age');
    expect($result2)->toBe(30);
    
    $result3 = ValueExtractor::get($data, 'user.missing', 'default');
    expect($result3)->toBe('default');
});

// Test with null FieldConfig - should behave like without parameter
it('handles null FieldConfig parameter', function () {
    $data = ['user' => ['name' => 'John', 'age' => 30]];
    
    $result = ValueExtractor::get($data, 'user.name', null, '.', null);
    expect($result)->toBe('John');
    
    $result2 = ValueExtractor::get($data, 'user.missing', 'default', '.', null);
    expect($result2)->toBe('default');
});
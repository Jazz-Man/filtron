<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;

beforeEach( function (): void {
    // Common setup for all tests
    $this->fieldConfig1 = new FieldConfigDto( name: 'name', type: TypeEnum::String, required: true );
    $this->fieldConfig2 = new FieldConfigDto( name: 'age', type: TypeEnum::Int, required: false );
    $this->fieldConfig3 = new FieldConfigDto( name: 'email', type: TypeEnum::String, required: false, isNullable: true );
} );

// 1. Constructor with optional initial field configs
it( 'creates an empty collection when no initial configs provided', function (): void {
    $collection = new FieldConfigCollection();

    expect( $collection )->toBeInstanceOf( FieldConfigCollection::class )
        ->and( $collection->all() )->toBeEmpty()
        ->and( $collection->count() )->toBe( 0 )
    ;
} );

it( 'creates a collection with initial field configs', function (): void {
    $configs = [$this->fieldConfig1, $this->fieldConfig2];
    $collection = new FieldConfigCollection( $configs );

    expect( $collection->all() )->toHaveCount( 2 )
        ->and( $collection->count() )->toBe( 2 )
        ->and( $collection->get( 'name' ) )->toBe( $this->fieldConfig1 )
        ->and( $collection->get( 'age' ) )->toBe( $this->fieldConfig2 )
    ;
} );

it( 'throws exception when initial configs contain non-FieldConfig objects', function (): void {
    new FieldConfigCollection( ['invalid'] );
} )->throws( InvalidArgumentException::class );

// 2. add() method to add FieldConfig objects
it( 'adds a FieldConfig to the collection', function (): void {
    $collection = new FieldConfigCollection();

    $result = $collection->add( $this->fieldConfig1 );

    expect( $result )->toBe( $collection ) // Returns itself for method chaining
        ->and( $collection->get( 'name' ) )->toBe( $this->fieldConfig1 )
        ->and( $collection->count() )->toBe( 1 )
    ;
} );

it( 'replaces FieldConfig with same name when added again', function (): void {
    $collection = new FieldConfigCollection();
    $newFieldConfig = new FieldConfigDto( 'name', TypeEnum::Int ); // Different type

    $collection->add( $this->fieldConfig1 );
    $collection->add( $newFieldConfig );

    expect( $collection->get( 'name' ) )->toBe( $newFieldConfig )
        ->and( $collection->count() )->toBe( 1 )
    ;
} );

it( 'supports method chaining after add', function (): void {
    $collection = new FieldConfigCollection();

    $result = $collection->add( $this->fieldConfig1 )->add( $this->fieldConfig2 );

    expect( $result )->toBe( $collection )
        ->and( $collection->count() )->toBe( 2 )
    ;
} );

// 3. get() method to retrieve FieldConfig by name
it( 'returns FieldConfig when exists', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1] );

    expect( $collection->get( 'name' ) )->toBe( $this->fieldConfig1 );
} );

it( 'returns null when FieldConfig does not exist', function (): void {
    $collection = new FieldConfigCollection();

    expect( $collection->get( 'nonexistent' ) )->toBeNull();
} );

// 4. all() method to get all FieldConfigs
it( 'returns all FieldConfigs in the collection', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1, $this->fieldConfig2] );
    $allConfigs = $collection->all();

    expect( $allConfigs )->toHaveCount( 2 )
        ->and( $allConfigs['name'] )->toBe( $this->fieldConfig1 )
        ->and( $allConfigs['age'] )->toBe( $this->fieldConfig2 )
    ;
} );

it( 'returns empty array when collection is empty', function (): void {
    $collection = new FieldConfigCollection();

    expect( $collection->all() )->toBeEmpty();
} );

// 5. remove() method to remove FieldConfig by name
it( 'removes FieldConfig by name and returns true', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1, $this->fieldConfig2] );

    $result = $collection->remove( 'name' );

    expect( $result )->toBeTrue()
        ->and( $collection->get( 'name' ) )->toBeNull()
        ->and( $collection->count() )->toBe( 1 )
    ;
} );

it( 'returns false when trying to remove non-existent FieldConfig', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1] );

    $result = $collection->remove( 'nonexistent' );

    expect( $result )->toBeFalse()
        ->and( $collection->count() )->toBe( 1 )
    ;
} );

// 6. has() method to check existence of FieldConfig
it( 'returns true when FieldConfig exists', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1] );

    expect( $collection->has( 'name' ) )->toBeTrue();
} );

it( 'returns false when FieldConfig does not exist', function (): void {
    $collection = new FieldConfigCollection();

    expect( $collection->has( 'nonexistent' ) )->toBeFalse();
} );

// 7. clear() method to clear all FieldConfigs
it( 'clears all FieldConfigs from the collection', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1, $this->fieldConfig2] );

    $collection->clear();

    expect( $collection->all() )->toBeEmpty()
        ->and( $collection->count() )->toBe( 0 )
        ->and( $collection->get( 'name' ) )->toBeNull()
        ->and( $collection->get( 'age' ) )->toBeNull()
    ;
} );

// 8. count() method to count FieldConfigs
it( 'returns correct count of FieldConfigs', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1, $this->fieldConfig2] );

    expect( $collection->count() )->toBe( 2 );
} );

it( 'returns 0 when collection is empty', function (): void {
    $collection = new FieldConfigCollection();

    expect( $collection->count() )->toBe( 0 );
} );

// 9. IteratorAggregate functionality to iterate through FieldConfigs
it( 'can be iterated using foreach', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1, $this->fieldConfig2] );
    $names = [];

    foreach ( $collection as $name => $config ) {
        $names[] = $name;
    }

    expect( $names )->toContain( 'name', 'age' );
} );

it( 'returns ArrayIterator from getIterator method', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1] );

    $iterator = $collection->getIterator();

    expect( $iterator )->toBeInstanceOf( ArrayIterator::class );
} );

it( 'iterates through all FieldConfigs correctly', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1, $this->fieldConfig2] );
    $collectedConfigs = [];

    foreach ( $collection as $name => $config ) {
        $collectedConfigs[$name] = $config;
    }

    expect( $collectedConfigs )->toHaveCount( 2 )
        ->and( $collectedConfigs['name'] )->toBe( $this->fieldConfig1 )
        ->and( $collectedConfigs['age'] )->toBe( $this->fieldConfig2 )
    ;
} );

// 10. Edge cases
it( 'handles adding duplicate names by replacing the previous one', function (): void {
    $collection = new FieldConfigCollection();
    $originalConfig = new FieldConfigDto( 'duplicate', TypeEnum::String );
    $replacementConfig = new FieldConfigDto( 'duplicate', TypeEnum::Int );

    $collection->add( $originalConfig );
    $collection->add( $replacementConfig );

    expect( $collection->get( 'duplicate' ) )->toBe( $replacementConfig )
        ->and( $collection->count() )->toBe( 1 )
    ;
} );

it( 'correctly handles accessing non-existent configs', function (): void {
    $collection = new FieldConfigCollection( [$this->fieldConfig1] );

    expect( $collection->get( 'nonexistent' ) )->toBeNull()
        ->and( $collection->has( 'nonexistent' ) )->toBeFalse()
        ->and( $collection->remove( 'nonexistent' ) )->toBeFalse()
    ;
} );

it( 'maintains integrity after multiple operations', function (): void {
    $collection = new FieldConfigCollection();

    // Add configs
    $collection->add( $this->fieldConfig1 );
    $collection->add( $this->fieldConfig2 );
    $collection->add( $this->fieldConfig3 );

    expect( $collection->count() )->toBe( 3 )
        ->and( $collection->has( 'name' ) )->toBeTrue()
        ->and( $collection->has( 'age' ) )->toBeTrue()
        ->and( $collection->has( 'email' ) )->toBeTrue()
    ;

    // Remove one
    $collection->remove( 'age' );

    expect( $collection->count() )->toBe( 2 )
        ->and( $collection->has( 'age' ) )->toBeFalse()
        ->and( $collection->has( 'name' ) )->toBeTrue()
        ->and( $collection->has( 'email' ) )->toBeTrue()
    ;

    // Clear all
    $collection->clear();

    expect( $collection->count() )->toBe( 0 )
        ->and( $collection->all() )->toBeEmpty()
    ;
} );

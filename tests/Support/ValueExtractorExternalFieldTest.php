<?php

use Filtron\Contracts\ExternalDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\Exceptions\QueryException;
use Filtron\Support\LoaderRegistry;
use Filtron\Support\ValueExtractionContext;
use Filtron\Support\ValueExtractor;

// Mock loader for testing
class TestExternalLoader implements ExternalDataLoaderInterface {

    public function load( mixed $identifier ): mixed {
        return "loaded:{$identifier}";
    }

    public function loadBatch( array $identifiers ): array {
        return array_map( static fn ( $id ) => "batch:{$id}", $identifiers );
    }
}

// Mock failing loader
class FailingExternalLoader implements ExternalDataLoaderInterface {

    public function load( mixed $identifier ): mixed {
        throw new Exception( 'Loader failed' );
    }

    public function loadBatch( array $identifiers ): array {
        throw new Exception( 'Batch loader failed' );
    }
}

it( 'detects external fields when context provided', function (): void {
    $fieldConfigs = [
        'external_field' => [
            'external' => true,
            'loader' => 'test_loader',
            'identifier' => 'id',
        ],
    ];

    $registry = new LoaderRegistry();
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $isExternal = ( new ReflectionClass( ValueExtractor::class ) )->getMethod( 'isExternalField' )
        ->invoke( null, 'external_field', $context )
    ;

    expect( $isExternal )->toBeTrue();
} );

it( 'does not detect regular fields as external', function (): void {
    $fieldConfigs = [
        'regular_field' => [
            'field' => 'name',
        ],
    ];

    $registry = new LoaderRegistry();
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $isExternal = ( new ReflectionClass( ValueExtractor::class ) )->getMethod( 'isExternalField' )
        ->invoke( null, 'regular_field', $context )
    ;

    expect( $isExternal )->toBeFalse();
} );

it( 'resolves external field using registered loader', function (): void {
    $item = ['id' => 123];
    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'pricing_loader',
            'identifier' => 'id',
            'type' => 'float',
        ],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'pricing_loader', new TestExternalLoader() );
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $result = ValueExtractor::get( $item, 'price', null, '.', $context );

    expect( $result )->toBe( 'loaded:123' );
} );

it( 'resolves external field using direct callable', function (): void {
    $item = ['id' => 456];
    $fieldConfigs = [
        'custom_field' => [
            'external' => true,
            'loader' => static fn ( $identifier ) => "callable:{$identifier}",
            'identifier' => 'id',
        ],
    ];

    $registry = new LoaderRegistry();
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $result = ValueExtractor::get( $item, 'custom_field', null, '.', $context );

    expect( $result )->toBe( 'callable:456' );
} );

it( 'applies default value when external loader fails', function (): void {
    $item = ['id' => 123];
    $fieldConfigs = [
        'failing_field' => [
            'external' => true,
            'loader' => 'failing_loader',
            'identifier' => 'id',
            'default' => 'default_value',
        ],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'failing_loader', new FailingExternalLoader() );
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $result = ValueExtractor::get( $item, 'failing_field', null, '.', $context );

    expect( $result )->toBe( 'default_value' );
} );

it( 'throws QueryException when external loader fails with Throw error strategy', function (): void {
    $item = ['id' => 123];
    $fieldConfigs = [
        'failing_field' => [
            'external' => true,
            'loader' => 'failing_loader',
            'identifier' => 'id',
            'onError' => ErrorStrategy::Throw,
        ],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'failing_loader', new FailingExternalLoader() );
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    expect( static fn () => ValueExtractor::get( $item, 'failing_field', null, '.', $context ) )
        ->toThrow( QueryException::class )
    ;
} );

it( 'falls back to regular field extraction when no context provided', function (): void {
    $item = ['name' => 'John', 'address' => ['city' => 'NYC']];

    $result = ValueExtractor::get( $item, 'name' );
    expect( $result )->toBe( 'John' );

    $result = ValueExtractor::get( $item, 'address.city' );
    expect( $result )->toBe( 'NYC' );
} );

it( 'falls back to regular field extraction when field not in configuration', function (): void {
    $item = ['name' => 'John'];
    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'pricing_loader',
            'identifier' => 'id',
        ],
    ];

    $registry = new LoaderRegistry();
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $result = ValueExtractor::get( $item, 'name', null, '.', $context );
    expect( $result )->toBe( 'John' );
} );

it( 'handles required external field with null value', function (): void {
    $item = ['id' => 123];
    $fieldConfigs = [
        'required_field' => [
            'external' => true,
            'loader' => 'null_loader',
            'identifier' => 'id',
            'required' => true,
            'default' => 'default_value',
            'onError' => ErrorStrategy::UseDefault,
        ],
    ];

    // Create a loader that returns null
    $nullLoader = new class implements ExternalDataLoaderInterface {

        public function load( mixed $identifier ): mixed {
            return null;
        }

        public function loadBatch( array $identifiers ): array {
            return array_fill_keys( $identifiers, null );
        }
    };

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'null_loader', $nullLoader );
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $result = ValueExtractor::get( $item, 'required_field', null, '.', $context );
    expect( $result )->toBe( 'default_value' );
} );

it( 'applies type validation to external field values', function (): void {
    $item = ['id' => 123];
    $fieldConfigs = [
        'typed_field' => [
            'external' => true,
            'loader' => 'string_loader',
            'identifier' => 'id',
            'type' => 'int',
        ],
    ];

    // Create a loader that returns a string that can be cast to int
    $stringLoader = new class implements ExternalDataLoaderInterface {

        public function load( mixed $identifier ): mixed {
            return '456'; // String that can be cast to int
        }

        public function loadBatch( array $identifiers ): array {
            return array_map( static fn ( $id ) => '456', $identifiers );
        }
    };

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'string_loader', $stringLoader );
    $context = new ValueExtractionContext( $fieldConfigs, $registry );

    $result = ValueExtractor::get( $item, 'typed_field', null, '.', $context );
    expect( $result )
        ->toBe( 456 )
        ->and( gettype( $result ) )
        ->toBe( 'integer' )
    ; // Should be cast to int
} );

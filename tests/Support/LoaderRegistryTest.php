<?php

use Filtron\Contracts\ExternalDataLoaderInterface;
use Filtron\Support\LoaderRegistry;
use Filtron\Exceptions\QueryException;

// Mock loader for testing
class MockLoader implements ExternalDataLoaderInterface
{
    public function load(mixed $identifier): mixed
    {
        return "loaded:$identifier";
    }

    public function loadBatch(array $identifiers): array
    {
        return array_map(fn($id) => "batch:$id", $identifiers);
    }
}

// Mock callable loader
class CallableMockLoader
{
    public function __invoke(mixed $identifier): mixed
    {
        return "callable:$identifier";
    }
}

it('registers and retrieves loaders by name', function () {
    $registry = new LoaderRegistry();
    $loader = new MockLoader();
    
    $registry->registerLoader('test', $loader);
    
    $retrievedLoader = $registry->getLoader('test');
    expect($retrievedLoader)->toBe($loader);
});

it('supports callable loaders', function () {
    $registry = new LoaderRegistry();
    $callable = new CallableMockLoader();
    
    $registry->registerLoader('callable', $callable);
    
    $retrievedLoader = $registry->getLoader('callable');
    expect($retrievedLoader)->toBe($callable);
});

it('throws QueryException for non-existent loader', function () {
    $registry = new LoaderRegistry();
    
    expect(fn() => $registry->getLoader('nonexistent'))
        ->toThrow(QueryException::class);
});

it('checks if loader exists', function () {
    $registry = new LoaderRegistry();
    $loader = new MockLoader();
    
    expect($registry->hasLoader('test'))->toBeFalse();
    
    $registry->registerLoader('test', $loader);
    
    expect($registry->hasLoader('test'))->toBeTrue();
});

it('gets batch size for loaders', function () {
    $registry = new LoaderRegistry();
    $loader = new MockLoader();
    
    $registry->registerLoader('test', $loader, 50);
    
    expect($registry->getBatchSize('test'))->toBe(50);
});

it('returns default batch size when not specified', function () {
    $registry = new LoaderRegistry();
    $loader = new MockLoader();
    
    $registry->registerLoader('test', $loader);
    
    expect($registry->getBatchSize('test'))->toBe(20);
});

it('loads data using registered loader', function () {
    $registry = new LoaderRegistry();
    $loader = new MockLoader();
    
    $registry->registerLoader('test', $loader);
    
    $retrievedLoader = $registry->getLoader('test');
    $result = $retrievedLoader->load('123');
    
    expect($result)->toBe('loaded:123');
});

it('loads data using registered callable', function () {
    $registry = new LoaderRegistry();
    $callable = new CallableMockLoader();
    
    $registry->registerLoader('callable', $callable);
    
    $retrievedLoader = $registry->getLoader('callable');
    $result = $retrievedLoader('456');
    
    expect($result)->toBe('callable:456');
});
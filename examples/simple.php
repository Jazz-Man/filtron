<?php

declare( strict_types=1 );

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\SimpleFiltron\FieldConfig;
use Filtron\SimpleFiltron\SimpleFiltron;
use Filtron\SimpleFiltron\SimpleLoader;

$loader = new SimpleLoader();

try {
    $loader->addField( new FieldConfig( 'name', true ), static fn ( $data, FieldConfig $fieldConfig ) => $data->name );

    $loader->addField( new FieldConfig( 'id', false ), static fn ( $data, FieldConfig $fieldConfig ) => $data->id );
    $loader->addData( (object) [ 'name' => 'John', 'id' => 1 ] );
    $loader->addData( (object) [ 'name' => 'John 1', 'id' => 11 ] );
    $loader->addData( (object) [ 'name' => 'John 2', 'id' => 5 ] );
    $loader->addData( (object) [ 'name' => 'John 3', 'id' => 30 ] );
    $filtered = $loader->getData();

    dump( $filtered );

    $filtron = new SimpleFiltron( $filtered );

    $result = $filtron->whereGreaterThan( 'id', 10 )->getFilteredData( 1 );
    dump( $result );

} catch ( Exception $e ) {

}

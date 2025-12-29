<?php

declare( strict_types=1 );

require __DIR__.'/../vendor/autoload.php';

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;

$dispatcher = FastRoute\simpleDispatcher( static function ( RouteCollector $r ): void {
    $r->addRoute( 'GET', '/api/users', 'getUsers' );
    $r->addRoute( 'POST', '/api/users/filter', 'filterUsers' );
} );

$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$uri = rawurldecode( parse_url( $uri, PHP_URL_PATH ) );

$routeInfo = $dispatcher->dispatch( $httpMethod, $uri );

header( 'Content-Type: application/json' );

switch ( $routeInfo[0] ) {
    case Dispatcher::FOUND:
        $handler = $routeInfo[1];

        if ( 'getUsers' === $handler ) {
            // Ваша логіка з Filtron
            $result = ['users' => [/* ... */]];
            echo json_encode( $result );
        } elseif ( 'filterUsers' === $handler ) {
            $input = json_decode( file_get_contents( 'php://input' ), true );
            // Фільтрація через Filtron
            echo json_encode( ['filtered' => []] );
        }

        break;

    case Dispatcher::NOT_FOUND:
        http_response_code( 404 );
        echo json_encode( ['error' => 'Not found'] );

        break;
}

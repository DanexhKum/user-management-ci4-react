<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// The CORS filter only runs on a matched route, so the browser's OPTIONS
// preflight needs routes of its own; the filter answers it before the
// (empty) handler is ever called.
$routes->group('', ['filter' => 'cors'], static function (RouteCollection $routes): void {
    // (:segment), not (:num): a non-numeric id must still reach the controller
    // so it gets our JSON 404 instead of CI4's HTML "no route" page.
    $routes->get('users', 'Api\UsersController::index');
    $routes->post('users', 'Api\UsersController::create');
    $routes->get('users/(:segment)', 'Api\UsersController::show/$1');
    $routes->put('users/(:segment)', 'Api\UsersController::update/$1');
    $routes->delete('users/(:segment)', 'Api\UsersController::delete/$1');

    $routes->options('users', static function (): void {
    });
    $routes->options('users/(:segment)', static function (): void {
    });
});

// Unknown routes (and unsupported methods such as PATCH) get JSON, not CI4's
// HTML page or a development stack trace. CI4 has already set the 404 status
// and echoes whatever a closure override returns, so it must be a string.
$routes->set404Override(static function (): string {
    service('response')->setContentType('application/json');

    return json_encode(['error' => 'Not found'], JSON_THROW_ON_ERROR);
});

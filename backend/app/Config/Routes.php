<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// (:segment), not (:num): a non-numeric id must still reach the controller so
// it gets our JSON 404 instead of CI4's HTML "no route" page.
$routes->get('users', 'Api\UsersController::index');
$routes->post('users', 'Api\UsersController::create');
$routes->get('users/(:segment)', 'Api\UsersController::show/$1');
$routes->put('users/(:segment)', 'Api\UsersController::update/$1');
$routes->delete('users/(:segment)', 'Api\UsersController::delete/$1');

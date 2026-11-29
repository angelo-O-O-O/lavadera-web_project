<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::login');
$routes->get('signup', 'Auth::signup');
$routes->post('signup', 'Auth::signup');
$routes->get('logout', 'Auth::logout');
$routes->group('api', ['filter' => 'cors'], static function (RouteCollection $routes): void {
    $routes->get('services', 'Catalog::services');
    $routes->get('addons', 'Catalog::addons');
    $routes->get('machines', 'Catalog::machines');
    $routes->post('book', 'Catalog::book');
    $routes->options('(:any)', static function () {});
});
$routes->get('account', 'Account::home');
$routes->get('account/orders', 'Account::orders');

<?php

/**
 * This file has been auto-generated
 * by the Symfony Routing Component.
 */

return [
    false, // $matchHost
    [ // $staticRoutes
        '/api/v1/auth/register' => [[['_route' => 'api_auth_register', '_controller' => 'App\\Controller\\AuthController::register'], null, ['POST' => 0], null, false, false, null]],
        '/api/v1/auth/login' => [[['_route' => 'api_auth_login', '_controller' => 'App\\Controller\\AuthController::login'], null, ['POST' => 0], null, false, false, null]],
        '/api/v1/auth/me' => [[['_route' => 'api_auth_me', '_controller' => 'App\\Controller\\AuthController::me'], null, ['GET' => 0], null, false, false, null]],
        '/api/v1/orders' => [
            [['_route' => 'api_orders_list', '_controller' => 'App\\Controller\\OrderController::list'], null, ['GET' => 0], null, false, false, null],
            [['_route' => 'api_orders_create', '_controller' => 'App\\Controller\\OrderController::create'], null, ['POST' => 0], null, false, false, null],
        ],
        '/api/v1/products' => [
            [['_route' => 'api_products_list', '_controller' => 'App\\Controller\\ProductController::list'], null, ['GET' => 0], null, false, false, null],
            [['_route' => 'api_products_create', '_controller' => 'App\\Controller\\ProductController::create'], null, ['POST' => 0], null, false, false, null],
        ],
    ],
    [ // $regexpList
        0 => '{^(?'
                .'|/api/v1/(?'
                    .'|orders/([^/]++)(?'
                        .'|(*:36)'
                        .'|/(?'
                            .'|status(*:53)'
                            .'|cancel(*:66)'
                        .')'
                    .')'
                    .'|products/([^/]++)(?'
                        .'|(*:95)'
                    .')'
                .')'
            .')/?$}sDu',
    ],
    [ // $dynamicRoutes
        36 => [[['_route' => 'api_orders_show', '_controller' => 'App\\Controller\\OrderController::show'], ['id'], ['GET' => 0], null, false, true, null]],
        53 => [[['_route' => 'api_orders_update_status', '_controller' => 'App\\Controller\\OrderController::updateStatus'], ['id'], ['PATCH' => 0], null, false, false, null]],
        66 => [[['_route' => 'api_orders_cancel', '_controller' => 'App\\Controller\\OrderController::cancel'], ['id'], ['POST' => 0], null, false, false, null]],
        95 => [
            [['_route' => 'api_products_show', '_controller' => 'App\\Controller\\ProductController::show'], ['id'], ['GET' => 0], null, false, true, null],
            [['_route' => 'api_products_update', '_controller' => 'App\\Controller\\ProductController::update'], ['id'], ['PUT' => 0, 'PATCH' => 1], null, false, true, null],
            [['_route' => 'api_products_delete', '_controller' => 'App\\Controller\\ProductController::delete'], ['id'], ['DELETE' => 0], null, false, true, null],
            [null, null, null, null, false, false, 0],
        ],
    ],
    null, // $checkCondition
];

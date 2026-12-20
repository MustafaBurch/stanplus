<?php
// City routes: read the input, call one service method, answer with JSON.
// No rules and no try/catch here: a broken rule is an exception that the error handler in index.php answers.
// Documentation: public/v1/docs/paths/CityPaths.php

// ===== Anyone, also guests (the city filter and the forms need the list) =====

Flight::route('GET /cities', function () {
    Flight::json(Flight::city_service()->get_all());
});

Flight::route('GET /cities/@id:[0-9]+', function ($id) {
    Flight::json(Flight::city_service()->get_by_id($id));          // 200, or 404
});

// ===== Admins only: AuthMiddleware (401) and then RoleMiddleware (403) run before each route =====

Flight::group('', function () {
    Flight::route('POST /cities', function () {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::city_service()->add($data), 201);         // 201, or 400
    });

    Flight::route('PUT /cities/@id:[0-9]+', function ($id) {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::city_service()->update($id, $data));      // 200, 400 or 404
    });

    Flight::route('DELETE /cities/@id:[0-9]+', function ($id) {
        Flight::city_service()->delete($id);                           // 400 if it still has apartments, 404
        Flight::json(['message' => 'City deleted.']);
    });
}, [Flight::auth_middleware(), Flight::admin_middleware()]);

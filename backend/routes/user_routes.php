<?php
// User routes (admin user management). The answers never contain password_hash.
// Documentation: public/v1/docs/paths/UserPaths.php

Flight::route('GET /users', function () {
    Flight::json(Flight::user_service()->get_all());
});

Flight::route('GET /users/@id:[0-9]+', function ($id) {
    Flight::json(Flight::user_service()->get_by_id($id));          // 200, or 404
});

Flight::route('POST /users', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::user_service()->add($data), 201);         // 201, or 400
});

Flight::route('PUT /users/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::user_service()->update($id, $data));      // 200, 400 or 404
});

Flight::route('DELETE /users/@id:[0-9]+', function ($id) {
    Flight::user_service()->delete($id);                           // 400 for the last admin, 404
    Flight::json(['message' => 'User deleted.']);
});

<?php
// Registration, login and "my profile". Documentation: public/v1/docs/paths/AuthPaths.php

// ===== Anyone (no token needed) =====

// A new customer account; answers with a token, so the user is logged in right away
Flight::route('POST /auth/register', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::auth_service()->register($data), 201);              // 201, or 400
});

Flight::route('POST /auth/login', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::auth_service()->login($data));                      // 200, 400 or 401
});

// ===== Logged-in users: the routes work on the user from the token, never on an id from the URL =====

Flight::group('', function () {
    Flight::route('GET /auth/me', function () {
        Flight::json(Flight::user_service()->get_by_id(Flight::get('user')['id']));
    });

    // Name, email and phone; answers with a new token, because the old one holds the old name
    Flight::route('PUT /auth/me', function () {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::auth_service()->update_profile(Flight::get('user')['id'], $data));   // 200, or 400
    });

    Flight::route('PUT /auth/me/password', function () {
        $data = Flight::request()->data->getData();
        Flight::user_service()->change_password(Flight::get('user')['id'], $data);               // 400 if wrong
        Flight::json(['message' => 'Password changed.']);
    });
}, [Flight::auth_middleware()]);

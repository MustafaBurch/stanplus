<?php
// Favorite routes. There is no PUT: a favorite has nothing to edit (add or delete it instead).
// Every route needs a login; a user only sees and changes their own favorites.
// Documentation: public/v1/docs/paths/FavoritePaths.php

// ===== Logged-in users (admins too): AuthMiddleware (401) runs before each route =====

Flight::group('', function () {
    // A user: their own saved apartments. An admin: all favorites, or one user's with /favorites?user_id=3
    Flight::route('GET /favorites', function () {
        Flight::json(Flight::favorite_service()->get_all_for_user(Flight::get('user'), Flight::request()->query['user_id']));   // 200, or 400
    });

    Flight::route('GET /favorites/@id:[0-9]+', function ($id) {
        Flight::json(Flight::favorite_service()->get_by_id_for_user($id, Flight::get('user')));      // 200, 403 or 404
    });

    // Saved for the user from the token
    Flight::route('POST /favorites', function () {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::favorite_service()->add_for_user($data, Flight::get('user')), 201);     // 201, or 400
    });

    Flight::route('DELETE /favorites/@id:[0-9]+', function ($id) {
        Flight::favorite_service()->delete_for_user($id, Flight::get('user'));                       // 403 or 404
        Flight::json(['message' => 'Favorite deleted.']);
    });
}, [Flight::auth_middleware()]);

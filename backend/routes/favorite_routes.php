<?php
// Favorite routes. There is no PUT: a favorite has nothing to edit (add or delete it instead).
// Documentation: public/v1/docs/paths/FavoritePaths.php

// All favorites, or one user's saved apartments: /favorites?user_id=3
Flight::route('GET /favorites', function () {
    Flight::json(Flight::favorite_service()->get_all(Flight::request()->query['user_id']));   // 200, or 400
});

Flight::route('GET /favorites/@id:[0-9]+', function ($id) {
    Flight::json(Flight::favorite_service()->get_by_id($id));          // 200, or 404
});

Flight::route('POST /favorites', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::favorite_service()->add($data), 201);         // 201, or 400
});

Flight::route('DELETE /favorites/@id:[0-9]+', function ($id) {
    Flight::favorite_service()->delete($id);                           // 404
    Flight::json(['message' => 'Favorite deleted.']);
});

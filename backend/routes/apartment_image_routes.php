<?php
// Apartment image routes. Documentation: public/v1/docs/paths/ApartmentImagePaths.php

// ===== Anyone, also guests: the gallery on the apartment page =====

// All images, or one apartment's gallery: /apartment-images?apartment_id=1
Flight::route('GET /apartment-images', function () {
    Flight::json(Flight::apartment_image_service()->get_all(Flight::request()->query['apartment_id']));   // 200, or 400
});

Flight::route('GET /apartment-images/@id:[0-9]+', function ($id) {
    Flight::json(Flight::apartment_image_service()->get_by_id($id));          // 200, or 404
});

// ===== Admins only: AuthMiddleware (401) and then RoleMiddleware (403) run before each route =====

Flight::group('', function () {
    Flight::route('POST /apartment-images', function () {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::apartment_image_service()->add($data), 201);         // 201, or 400
    });

    // Changes only the URL; the main image is changed with /primary below
    Flight::route('PUT /apartment-images/@id:[0-9]+', function ($id) {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::apartment_image_service()->update($id, $data));      // 200, 400 or 404
    });

    // An action on an image gets its own sub-path: make it the main image of its apartment
    Flight::route('PUT /apartment-images/@id:[0-9]+/primary', function ($id) {
        Flight::json(Flight::apartment_image_service()->set_primary($id));        // 200, or 404
    });

    Flight::route('DELETE /apartment-images/@id:[0-9]+', function ($id) {
        Flight::apartment_image_service()->delete($id);                           // 404
        Flight::json(['message' => 'Apartment image deleted.']);
    });
}, [Flight::auth_middleware(), Flight::admin_middleware()]);

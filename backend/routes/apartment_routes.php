<?php
// Apartment routes. Documentation: public/v1/docs/paths/ApartmentPaths.php

// ===== Anyone, also guests: browsing the apartments =====

// Filters come from the query string, e.g. /apartments?city_id=1&max_price=200000&sort=price_asc
Flight::route('GET /apartments', function () {
    Flight::json(Flight::apartment_service()->search(Flight::request()->query->getData()));   // 200, or 400
});

// Home page: /apartments/featured?limit=3
Flight::route('GET /apartments/featured', function () {
    $limit = Flight::request()->query['limit'] ?? 3;
    Flight::json(Flight::apartment_service()->get_featured($limit));     // 200, or 400
});

Flight::route('GET /apartments/@id:[0-9]+', function ($id) {
    Flight::json(Flight::apartment_service()->get_by_id($id));          // 200, or 404
});

// ===== Admins only: AuthMiddleware (401) and then RoleMiddleware (403) run before each route =====

Flight::group('', function () {
    // created_by is the admin from the token
    Flight::route('POST /apartments', function () {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::apartment_service()->add_for_user($data, Flight::get('user')), 201);   // 201, or 400
    });

    Flight::route('PUT /apartments/@id:[0-9]+', function ($id) {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::apartment_service()->update($id, $data));      // 200, 400 or 404
    });

    // Also deletes its images, inquiries and favorites (ON DELETE CASCADE)
    Flight::route('DELETE /apartments/@id:[0-9]+', function ($id) {
        Flight::apartment_service()->delete($id);                           // 404
        Flight::json(['message' => 'Apartment deleted.']);
    });
}, [Flight::auth_middleware(), Flight::admin_middleware()]);

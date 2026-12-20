<?php
// Inquiry routes. Every route needs a login; the service gets the user from the token
// (Flight::get('user')), so a user only sees and changes their own inquiries.
// Documentation: public/v1/docs/paths/InquiryPaths.php

// ===== Logged-in users (admins too): AuthMiddleware (401) runs before each route =====

Flight::group('', function () {
    // A user: their own inquiries. An admin: all, or one user's with /inquiries?user_id=3
    Flight::route('GET /inquiries', function () {
        Flight::json(Flight::inquiry_service()->get_all_for_user(Flight::get('user'), Flight::request()->query['user_id']));   // 200, or 400
    });

    Flight::route('GET /inquiries/@id:[0-9]+', function ($id) {
        Flight::json(Flight::inquiry_service()->get_by_id_for_user($id, Flight::get('user')));      // 200, 403 or 404
    });

    // The sender is the user from the token
    Flight::route('POST /inquiries', function () {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::inquiry_service()->add_for_user($data, Flight::get('user')), 201);     // 201, or 400
    });

    // The user changes the question (only while it is 'new')
    Flight::route('PUT /inquiries/@id:[0-9]+', function ($id) {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::inquiry_service()->update_for_user($id, $data, Flight::get('user')));  // 200, 400, 403 or 404
    });

    Flight::route('DELETE /inquiries/@id:[0-9]+', function ($id) {
        Flight::inquiry_service()->delete_for_user($id, Flight::get('user'));                       // 400 (already answered), 403 or 404
        Flight::json(['message' => 'Inquiry deleted.']);
    });
}, [Flight::auth_middleware()]);

// ===== Admins only: the company answers (an action on an inquiry gets its own sub-path) =====

Flight::group('', function () {
    Flight::route('PUT /inquiries/@id:[0-9]+/reply', function ($id) {
        $data = Flight::request()->data->getData();
        Flight::json(Flight::inquiry_service()->reply($id, $data));       // 200, 400 or 404
    });
}, [Flight::auth_middleware(), Flight::admin_middleware()]);

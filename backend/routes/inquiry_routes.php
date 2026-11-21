<?php
// Inquiry routes. Documentation: public/v1/docs/paths/InquiryPaths.php

// All inquiries (admin), or one user's: /inquiries?user_id=3
Flight::route('GET /inquiries', function () {
    Flight::json(Flight::inquiry_service()->get_all(Flight::request()->query['user_id']));   // 200, or 400
});

Flight::route('GET /inquiries/@id:[0-9]+', function ($id) {
    Flight::json(Flight::inquiry_service()->get_by_id($id));          // 200, or 404
});

Flight::route('POST /inquiries', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::inquiry_service()->add($data), 201);         // 201, or 400
});

// The user changes the question (only while it is 'new')
Flight::route('PUT /inquiries/@id:[0-9]+', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::inquiry_service()->update($id, $data));      // 200, 400 or 404
});

// The company answers: an action on an inquiry gets its own sub-path
Flight::route('PUT /inquiries/@id:[0-9]+/reply', function ($id) {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::inquiry_service()->reply($id, $data));       // 200, 400 or 404
});

Flight::route('DELETE /inquiries/@id:[0-9]+', function ($id) {
    Flight::inquiry_service()->delete($id);                           // 404
    Flight::json(['message' => 'Inquiry deleted.']);
});

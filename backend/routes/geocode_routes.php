<?php
// External API: the location of an address, found by OpenStreetMap Nominatim.
// /geocode?address=Zagrebačka 12&city_id=1  -> {"latitude": ..., "longitude": ..., "display_name": "..."}
// Only for admins: the apartment form uses it ("Find on map"); it also keeps us far below Nominatim's limit.
// Documentation: public/v1/docs/paths/GeocodePaths.php

Flight::group('', function () {
    Flight::route('GET /geocode', function () {
        $query = Flight::request()->query;
        // 200, 400 (missing address or city), 404 (address not found) or 503 (Nominatim unavailable)
        Flight::json(Flight::apartment_service()->find_location($query['address'], $query['city_id']));
    });
}, [Flight::auth_middleware(), Flight::admin_middleware()]);

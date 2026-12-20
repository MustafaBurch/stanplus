<?php
require_once __DIR__ . '/../utils/exceptions.php';

// Authentication: runs before every protected route (the route files attach it to their groups).
// The request must carry "Authorization: Bearer <token>" with a valid, not expired token.
// Otherwise it throws a 401, and the route itself never runs.
// On success the user from the token is stored for the route: Flight::get('user')
//   ["id" => 3, "email" => "amra.hodzic@example.com", "first_name" => "Amra", "last_name" => "Hodžić", "role" => "user"]
class AuthMiddleware
{
    public function before($params)
    {
        $header = Flight::request()->getHeader('Authorization');
        if (!str_starts_with($header, 'Bearer ')) {
            throw new UnauthorizedException("Please log in first.");
        }
        $token = substr($header, strlen('Bearer '));
        Flight::set('user', Flight::auth_service()->verify_token($token));   // 401 if broken or expired
    }
}

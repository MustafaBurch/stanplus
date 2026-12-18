<?php
require_once __DIR__ . '/../utils/exceptions.php';

// Authorization: a reusable role check. It runs after AuthMiddleware, which has already put the
// logged-in user into Flight::get('user'). index.php creates one for admins:
//   Flight::register('admin_middleware', 'RoleMiddleware', ['admin']);
// A user with another role gets a 403, and the route itself never runs.
class RoleMiddleware
{
    private $role;

    public function __construct($role)
    {
        $this->role = $role;
    }

    public function before($params)
    {
        $user = Flight::get('user');
        if (($user['role'] ?? null) !== $this->role) {
            throw new ForbiddenException("You don't have permission to do this.");
        }
    }
}

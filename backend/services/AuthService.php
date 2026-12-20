<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/exceptions.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/Logger.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/../dao/UserDao.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

// Registration, login and the JWT token. It has no table of its own, so it does not extend
// BaseService: new users are saved by UserService (validation, password hash), and the login
// reads the password hash with UserDao::get_by_email().
class AuthService
{
    private const TOKEN_LIFETIME = 86400;   // seconds a token is valid (24 h); not a secret, so not in config
    private $user_service;
    private $user_dao;

    public function __construct($user_service = new UserService(), $user_dao = new UserDao())
    {
        $this->user_service = $user_service;
        $this->user_dao = $user_dao;
    }

    // A new customer account: always the role "user" (a "role" in the request is dropped),
    // logged in right away. Returns ["token" => "...", "user" => [...]]
    public function register($data)
    {
        unset($data["role"]);
        $user = $this->user_service->add($data);
        Logger::info("Registration: user={$user['id']} email={$user['email']}");
        return ["token" => $this->create_token($user), "user" => $user];
    }

    // The same answer for an unknown email and a wrong password, so nobody can find out which emails exist
    public function login($data)
    {
        $email = is_array($data) && is_string($data["email"] ?? null) ? strtolower(trim($data["email"])) : null;
        $password = is_array($data) ? ($data["password"] ?? null) : null;
        Validator::required(["email" => $email ?: null, "password" => $password ?: null], ["email", "password"]);

        $user = $this->user_dao->get_by_email($email);
        if ($user === null || !is_string($password) || !password_verify($password, $user["password_hash"])) {
            Logger::error("Failed login: email=$email");
            throw new UnauthorizedException("Invalid email or password.");
        }
        unset($user["password_hash"]);   // never leaves the backend
        Logger::info("Login: user={$user['id']} role={$user['role']} email=$email");
        return ["token" => $this->create_token($user), "user" => $user];
    }

    // "My profile" changes the name or email, which the old token still holds, so a new token comes back
    public function update_profile($id, $data)
    {
        $user = $this->user_service->update_profile($id, $data);
        return ["token" => $this->create_token($user), "user" => $user];
    }

    // Checks the signature (made with our secret) and the expiry time; returns the user from the token.
    // AuthMiddleware calls it for every protected request.
    public function verify_token($token)
    {
        try {
            $payload = JWT::decode($token, new Key(Config::JWT_SECRET(), "HS256"));
        } catch (ExpiredException $e) {
            throw new UnauthorizedException("Your session has expired. Please log in again.");
        } catch (Exception $e) {   // wrong signature, not a JWT at all, ...
            throw new UnauthorizedException("Invalid token. Please log in again.");
        }
        return (array) $payload->user;
    }

    // The token: header.payload.signature. Anyone can read the payload (it is only base64),
    // but only the backend can make a valid signature, because only it knows JWT_SECRET.
    private function create_token($user)
    {
        $payload = [
            "iat" => time(),                          // issued at
            "exp" => time() + self::TOKEN_LIFETIME,   // expires at
            "user" => [
                "id" => $user["id"],
                "email" => $user["email"],
                "first_name" => $user["first_name"],
                "last_name" => $user["last_name"],
                "role" => $user["role"],
            ],
        ];
        return JWT::encode($payload, Config::JWT_SECRET(), "HS256");
    }
}

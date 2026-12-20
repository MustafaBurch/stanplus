<?php
// Documentation of routes/auth_routes.php

use OpenApi\Attributes as OA;

#[OA\Tag(name: 'auth', description: 'Registration, login and the logged-in user\'s own profile. '
    . 'Log in, copy the token and press "Authorize" to call the protected endpoints.')]
class AuthPaths
{
    #[OA\Post(path: '/auth/register', tags: ['auth'], summary: 'Create a customer account (role user) and log in',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RegisterInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new user and a token', content: new OA\JsonContent(ref: '#/components/schemas/AuthResult')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function register() {}

    #[OA\Post(path: '/auth/login', tags: ['auth'], summary: 'Log in with email and password',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LoginInput')),
        responses: [
            new OA\Response(response: 200, description: 'The user and a token (valid 24 h)', content: new OA\JsonContent(ref: '#/components/schemas/AuthResult')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, description: 'Invalid email or password', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ])]
    public function login() {}

    #[OA\Get(path: '/auth/me', tags: ['auth'], summary: 'The logged-in user', security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'The user from the token, read fresh from the database', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function getMe() {}

    #[OA\Put(path: '/auth/me', tags: ['auth'], summary: 'Change the own name, email or phone', security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProfileInput')),
        responses: [
            new OA\Response(response: 200, description: 'The updated user and a new token (the old one holds the old name)',
                content: new OA\JsonContent(ref: '#/components/schemas/AuthResult')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function putMe() {}

    #[OA\Put(path: '/auth/me/password', tags: ['auth'], summary: 'Change the own password', security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PasswordInput')),
        responses: [
            new OA\Response(response: 200, description: 'Changed', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 400, description: 'The current password is wrong, or the new one is too short or too long',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function putPassword() {}
}

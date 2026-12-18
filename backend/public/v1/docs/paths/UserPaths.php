<?php
// Documentation of routes/user_routes.php: one empty method per endpoint.

use OpenApi\Attributes as OA;

class UserPaths
{
    #[OA\Get(path: '/users', tags: ['users'], security: [['bearerAuth' => []]], summary: 'List all users',
        responses: [
            new OA\Response(response: 200, description: 'The users, without password hashes',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/User'))),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function getUsers() {}

    #[OA\Get(path: '/users/{id}', tags: ['users'], security: [['bearerAuth' => []]], summary: 'Get one user',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The user', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function getUser() {}

    #[OA\Post(path: '/users', tags: ['users'], security: [['bearerAuth' => []]], summary: 'Add a user (the password is stored as a hash)',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UserInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new user', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function postUser() {}

    #[OA\Put(path: '/users/{id}', tags: ['users'], security: [['bearerAuth' => []]], summary: 'Change a user (send only the fields to change; a new password is hashed)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UserInput')),
        responses: [
            new OA\Response(response: 200, description: 'The changed user', content: new OA\JsonContent(ref: '#/components/schemas/User')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putUser() {}

    #[OA\Delete(path: '/users/{id}', tags: ['users'], security: [['bearerAuth' => []]], summary: 'Delete a user (not the last admin)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function deleteUser() {}
}

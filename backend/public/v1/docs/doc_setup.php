<?php
// The parts of the OpenAPI document that every route file shares:
// the cover page (Info), the server, a reusable id parameter and error answers, and the schemas.
// Input schemas describe what the client sends; output schemas add what the server sets (allOf).

use OpenApi\Attributes as OA;

// The setup and the schemas sit on two separate empty classes: swagger-php 6 drops the
// #[OA\Schema] attributes of a class that also carries #[OA\Response] or #[OA\Parameter].

#[OA\Info(
    title: 'StanPlus API',
    version: '1.0',
    description: 'REST API of StanPlus d.o.o.: the company\'s apartments, cities, users, inquiries and favorites. '
        . 'Every answer is JSON; errors look like {"error": "message"}.'
)]
#[OA\Server(url: API_BASE_URL, description: 'This backend')]
#[OA\Parameter(parameter: 'id', name: 'id', in: 'path', required: true, description: 'The id', schema: new OA\Schema(type: 'integer', example: 1))]
#[OA\Response(response: 'BadRequest', description: 'Invalid input or a broken rule', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'NotFound', description: 'No entity with this id', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
class OpenApiSetup
{
}

// ===== Answers =====

#[OA\Schema(schema: 'Error', properties: [new OA\Property(property: 'error', type: 'string', example: 'City not found.')])]
#[OA\Schema(schema: 'Message', properties: [new OA\Property(property: 'message', type: 'string', example: 'City deleted.')])]

// ===== Cities =====

#[OA\Schema(schema: 'CityInput', required: ['name'], properties: [
    new OA\Property(property: 'name', type: 'string', maxLength: 100, example: 'Bihać'),
    new OA\Property(property: 'postal_code', type: 'string', pattern: '^[0-9]{5}$', nullable: true, example: '77000'),
    new OA\Property(property: 'region', type: 'string', maxLength: 100, nullable: true, example: 'Una-Sana Canton'),
])]
#[OA\Schema(schema: 'City', allOf: [new OA\Schema(ref: '#/components/schemas/CityInput')], properties: [
    new OA\Property(property: 'id', type: 'integer', example: 6),
    new OA\Property(property: 'apartment_count', type: 'integer', description: 'Only in the list of all cities', example: 0),
])]

// ===== Users =====

#[OA\Schema(schema: 'UserInput', required: ['first_name', 'last_name', 'email', 'password'], properties: [
    new OA\Property(property: 'first_name', type: 'string', maxLength: 50, example: 'Amar'),
    new OA\Property(property: 'last_name', type: 'string', maxLength: 50, example: 'Delić'),
    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 100, example: 'amar.delic@example.com'),
    new OA\Property(property: 'password', type: 'string', format: 'password', writeOnly: true, minLength: 8, maxLength: 72,
        description: 'Required for a new user, optional on update', example: 'Secret123'),
    new OA\Property(property: 'phone', type: 'string', maxLength: 30, nullable: true, example: '+387 61 222 333'),
    new OA\Property(property: 'role', type: 'string', enum: ['admin', 'user'], default: 'user'),
])]
#[OA\Schema(schema: 'User', properties: [
    new OA\Property(property: 'id', type: 'integer', example: 3),
    new OA\Property(property: 'first_name', type: 'string', example: 'Amra'),
    new OA\Property(property: 'last_name', type: 'string', example: 'Hodžić'),
    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'amra.hodzic@example.com'),
    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+387 61 234 567'),
    new OA\Property(property: 'role', type: 'string', enum: ['admin', 'user'], example: 'user'),
    new OA\Property(property: 'created_at', type: 'string', example: '2026-03-12 18:20:00'),
])]

class OpenApiSchemas
{
}

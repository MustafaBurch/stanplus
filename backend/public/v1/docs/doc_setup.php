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
#[OA\Response(response: 'Unauthorized', description: 'No token, or the token is broken or expired (log in again)', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'Forbidden', description: 'Logged in, but not allowed: an admin-only endpoint, or another user\'s data', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
// The login token: "Authorize" in Swagger UI, then paste the token from POST /auth/login
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', bearerFormat: 'JWT')]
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

// ===== Apartments =====

#[OA\Schema(schema: 'ApartmentInput', required: ['title', 'price', 'area_m2', 'rooms', 'address', 'city_id'], properties: [
    new OA\Property(property: 'title', type: 'string', maxLength: 150, example: '2-room apartment, Grbavica'),
    new OA\Property(property: 'description', type: 'string', maxLength: 5000, nullable: true, example: 'Bright two-room apartment with a balcony.'),
    new OA\Property(property: 'price', type: 'number', description: 'KM', minimum: 0.01, example: 189000),
    new OA\Property(property: 'area_m2', type: 'number', minimum: 0.01, example: 62),
    new OA\Property(property: 'rooms', type: 'integer', minimum: 1, maximum: 20, example: 2),
    new OA\Property(property: 'floor', type: 'integer', minimum: -2, maximum: 100, nullable: true, example: 3),
    new OA\Property(property: 'year_built', type: 'integer', minimum: 1900, nullable: true, example: 2021),
    new OA\Property(property: 'address', type: 'string', maxLength: 255, description: 'Used to find the location on the map', example: 'Zagrebačka 12'),
    new OA\Property(property: 'status', type: 'string', enum: ['available', 'reserved', 'sold'], default: 'available'),
    new OA\Property(property: 'city_id', type: 'integer', example: 1),
])]
#[OA\Schema(schema: 'Apartment', description: 'Decimal values (price, area_m2, latitude, longitude) are returned as strings, e.g. "189000.00".',
    allOf: [new OA\Schema(ref: '#/components/schemas/ApartmentInput')], properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'latitude', type: 'string', nullable: true, description: 'Set by the server (Nominatim); null if the address was not found', example: '43.8532000'),
    new OA\Property(property: 'longitude', type: 'string', nullable: true, example: '18.3985000'),
    new OA\Property(property: 'created_by', type: 'integer', nullable: true, example: 1),
    new OA\Property(property: 'created_at', type: 'string', example: '2026-02-10 10:00:00'),
    new OA\Property(property: 'city_name', type: 'string', example: 'Sarajevo'),
    new OA\Property(property: 'primary_image', type: 'string', nullable: true, example: 'assets/img/apartment-1.jpg'),
])]

// ===== Apartment images =====

#[OA\Schema(schema: 'ApartmentImageInput', required: ['apartment_id', 'image_url'], properties: [
    new OA\Property(property: 'apartment_id', type: 'integer', example: 1),
    new OA\Property(property: 'image_url', type: 'string', maxLength: 255,
        description: 'A web address or a frontend path ending in .jpg, .jpeg, .png or .webp', example: 'assets/img/apartment-1.jpg'),
])]
#[OA\Schema(schema: 'ApartmentImage', allOf: [new OA\Schema(ref: '#/components/schemas/ApartmentImageInput')], properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'is_primary', type: 'integer', enum: [0, 1], description: '1 = the main image of the apartment', example: 1),
])]

// ===== Inquiries =====

#[OA\Schema(schema: 'InquiryInput', description: 'The sender (user_id) is not sent: it comes from the token.', required: ['apartment_id', 'message'], properties: [
    new OA\Property(property: 'apartment_id', type: 'integer', example: 2),
    new OA\Property(property: 'message', type: 'string', minLength: 10, maxLength: 2000, example: 'Is a parking space included in the price?'),
])]
#[OA\Schema(schema: 'Inquiry', allOf: [new OA\Schema(ref: '#/components/schemas/InquiryInput')], properties: [
    new OA\Property(property: 'id', type: 'integer', example: 4),
    new OA\Property(property: 'user_id', type: 'integer', example: 3),
    new OA\Property(property: 'admin_reply', type: 'string', nullable: true, example: 'Yes, one parking space per apartment.'),
    new OA\Property(property: 'status', type: 'string', enum: ['new', 'answered', 'closed'], example: 'answered'),
    new OA\Property(property: 'created_at', type: 'string', example: '2026-10-05 17:40:00'),
    new OA\Property(property: 'user_name', type: 'string', example: 'Amra Hodžić'),
    new OA\Property(property: 'user_email', type: 'string', example: 'amra.hodzic@example.com'),
    new OA\Property(property: 'apartment_title', type: 'string', example: '3-room apartment with river view'),
    new OA\Property(property: 'city_name', type: 'string', example: 'Mostar'),
])]
#[OA\Schema(schema: 'InquiryReply', required: ['admin_reply'], properties: [
    new OA\Property(property: 'admin_reply', type: 'string', maxLength: 2000, example: 'Yes, one parking space per apartment.'),
    new OA\Property(property: 'status', type: 'string', enum: ['answered', 'closed'], default: 'answered'),
])]

// ===== Favorites =====

#[OA\Schema(schema: 'FavoriteInput', description: 'The user (user_id) is not sent: it comes from the token.', required: ['apartment_id'], properties: [
    new OA\Property(property: 'apartment_id', type: 'integer', example: 2),
])]
#[OA\Schema(schema: 'Favorite', allOf: [new OA\Schema(ref: '#/components/schemas/FavoriteInput')], properties: [
    new OA\Property(property: 'id', type: 'integer', example: 1),
    new OA\Property(property: 'user_id', type: 'integer', example: 3),
    new OA\Property(property: 'created_at', type: 'string', example: '2026-10-01 10:00:00'),
])]
#[OA\Schema(schema: 'FavoriteApartment', description: 'A saved apartment: "id" is the apartment id, "favorite_id" the favorite\'s own id.',
    allOf: [new OA\Schema(ref: '#/components/schemas/Apartment')], properties: [
    new OA\Property(property: 'favorite_id', type: 'integer', example: 1),
    new OA\Property(property: 'saved_at', type: 'string', example: '2026-10-01 10:00:00'),
])]

// ===== Auth =====

#[OA\Schema(schema: 'LoginInput', required: ['email', 'password'], properties: [
    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'amra.hodzic@example.com'),
    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'User123!'),
])]
#[OA\Schema(schema: 'RegisterInput', required: ['first_name', 'last_name', 'email', 'password'], properties: [
    new OA\Property(property: 'first_name', type: 'string', maxLength: 50, example: 'Amar'),
    new OA\Property(property: 'last_name', type: 'string', maxLength: 50, example: 'Delić'),
    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 100, example: 'amar.delic@example.com'),
    new OA\Property(property: 'phone', type: 'string', maxLength: 30, nullable: true, example: '+387 61 222 333'),
    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, maxLength: 72, example: 'Secret123'),
])]
#[OA\Schema(schema: 'AuthResult', description: 'The token to send as "Authorization: Bearer <token>", and the user (without the password hash)', properties: [
    new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
    new OA\Property(property: 'user', ref: '#/components/schemas/User'),
])]
#[OA\Schema(schema: 'ProfileInput', description: 'Only the fields to change. Role and password can\'t be changed here.', properties: [
    new OA\Property(property: 'first_name', type: 'string', maxLength: 50, example: 'Amra'),
    new OA\Property(property: 'last_name', type: 'string', maxLength: 50, example: 'Hodžić'),
    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 100, example: 'amra.hodzic@example.com'),
    new OA\Property(property: 'phone', type: 'string', maxLength: 30, nullable: true, example: '+387 61 234 567'),
])]
#[OA\Schema(schema: 'PasswordInput', required: ['current_password', 'new_password'], properties: [
    new OA\Property(property: 'current_password', type: 'string', format: 'password', example: 'User123!'),
    new OA\Property(property: 'new_password', type: 'string', format: 'password', minLength: 8, maxLength: 72, example: 'NewSecret1'),
])]

// ===== Geocoding (external API) =====

#[OA\Schema(schema: 'Location', properties: [
    new OA\Property(property: 'latitude', type: 'number', example: 43.8532),
    new OA\Property(property: 'longitude', type: 'number', example: 18.3985),
    new OA\Property(property: 'display_name', type: 'string', example: 'Zagrebačka 12, Grbavica, Sarajevo, Bosnia and Herzegovina'),
])]

class OpenApiSchemas
{
}

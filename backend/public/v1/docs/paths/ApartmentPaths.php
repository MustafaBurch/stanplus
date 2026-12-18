<?php
// Documentation of routes/apartment_routes.php: one empty method per endpoint.

use OpenApi\Attributes as OA;

class ApartmentPaths
{
    #[OA\Get(path: '/apartments', tags: ['apartments'], summary: 'List apartments; every filter is optional (an empty one is ignored)',
        parameters: [
            new OA\Parameter(name: 'city_id', in: 'query', schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'min_price', in: 'query', description: 'KM', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'max_price', in: 'query', description: 'KM', schema: new OA\Schema(type: 'number'), example: 200000),
            new OA\Parameter(name: 'rooms', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 20)),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['available', 'reserved', 'sold'])),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['newest', 'price_asc', 'price_desc', 'area_desc'], default: 'newest')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The matching apartments',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Apartment'))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function getApartments() {}

    #[OA\Get(path: '/apartments/featured', tags: ['apartments'], summary: 'The newest available apartments (home page)',
        parameters: [new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 12, default: 3))],
        responses: [
            new OA\Response(response: 200, description: 'The featured apartments',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Apartment'))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function getFeaturedApartments() {}

    #[OA\Get(path: '/apartments/{id}', tags: ['apartments'], summary: 'Get one apartment with its city and main image',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The apartment', content: new OA\JsonContent(ref: '#/components/schemas/Apartment')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function getApartment() {}

    #[OA\Post(path: '/apartments', tags: ['apartments'], security: [['bearerAuth' => []]], summary: 'Add an apartment',
        description: 'The server looks up the coordinates of the address with Nominatim; if that fails, the apartment is saved without them.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ApartmentInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new apartment', content: new OA\JsonContent(ref: '#/components/schemas/Apartment')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function postApartment() {}

    #[OA\Put(path: '/apartments/{id}', tags: ['apartments'], security: [['bearerAuth' => []]], summary: 'Change an apartment (send only the fields to change)',
        description: 'A new address or city means new coordinates from Nominatim (or none, if that fails).',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ApartmentInput')),
        responses: [
            new OA\Response(response: 200, description: 'The changed apartment', content: new OA\JsonContent(ref: '#/components/schemas/Apartment')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putApartment() {}

    #[OA\Delete(path: '/apartments/{id}', tags: ['apartments'], security: [['bearerAuth' => []]], summary: 'Delete an apartment with its images, inquiries and favorites',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function deleteApartment() {}
}

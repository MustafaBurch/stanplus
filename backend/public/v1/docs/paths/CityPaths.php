<?php
// Documentation of routes/city_routes.php: one empty method per endpoint.
// OpenAPI writes the id as {id}; the Flight route uses @id:[0-9]+ for the same URL.

use OpenApi\Attributes as OA;

class CityPaths
{
    #[OA\Get(path: '/cities', tags: ['cities'], summary: 'List all cities with the number of their apartments',
        responses: [
            new OA\Response(response: 200, description: 'The cities, ordered by name',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/City'))),
        ])]
    public function getCities() {}

    #[OA\Get(path: '/cities/{id}', tags: ['cities'], summary: 'Get one city',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The city', content: new OA\JsonContent(ref: '#/components/schemas/City')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function getCity() {}

    #[OA\Post(path: '/cities', tags: ['cities'], security: [['bearerAuth' => []]], summary: 'Add a city',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CityInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new city', content: new OA\JsonContent(ref: '#/components/schemas/City')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function postCity() {}

    #[OA\Put(path: '/cities/{id}', tags: ['cities'], security: [['bearerAuth' => []]], summary: 'Change a city (send only the fields to change)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CityInput')),
        responses: [
            new OA\Response(response: 200, description: 'The changed city', content: new OA\JsonContent(ref: '#/components/schemas/City')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putCity() {}

    #[OA\Delete(path: '/cities/{id}', tags: ['cities'], security: [['bearerAuth' => []]], summary: 'Delete a city (only one without apartments)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function deleteCity() {}
}

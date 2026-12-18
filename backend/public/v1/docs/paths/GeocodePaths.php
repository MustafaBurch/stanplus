<?php
// Documentation of routes/geocode_routes.php (the external API endpoint).

use OpenApi\Attributes as OA;

class GeocodePaths
{
    #[OA\Get(path: '/geocode', tags: ['geocoding'], security: [['bearerAuth' => []]],
        summary: 'Find the location of an address with OpenStreetMap Nominatim',
        description: 'The backend calls Nominatim (5 s timeout) and returns only the coordinates and the full address. '
            . 'If Nominatim is slow or down, the answer is 503 and the rest of the API keeps working.',
        parameters: [
            new OA\Parameter(name: 'address', in: 'query', required: true, schema: new OA\Schema(type: 'string'), example: 'Zagrebačka 12'),
            new OA\Parameter(name: 'city_id', in: 'query', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The location', content: new OA\JsonContent(ref: '#/components/schemas/Location')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, description: 'Nominatim found no location for this address',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 503, description: 'Nominatim is not available (timeout or error)',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function getGeocode() {}
}

<?php
// Documentation of routes/favorite_routes.php. No PUT: a favorite has nothing to edit.

use OpenApi\Attributes as OA;

#[OA\Tag(name: 'favorites', description: 'Apartments that users saved. A favorite only links a user and an apartment, '
    . 'so it has nothing to edit: it is added or deleted, and there is no PUT.')]
class FavoritePaths
{
    #[OA\Get(path: '/favorites', tags: ['favorites'], summary: 'List all favorites, or the saved apartments of one user',
        parameters: [new OA\Parameter(name: 'user_id', in: 'query', description: 'Only this user\'s saved apartments', schema: new OA\Schema(type: 'integer'), example: 3)],
        responses: [
            new OA\Response(response: 200, description: 'Without user_id: favorite rows (Favorite). With user_id: the saved apartments (FavoriteApartment).',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(oneOf: [
                    new OA\Schema(ref: '#/components/schemas/Favorite'),
                    new OA\Schema(ref: '#/components/schemas/FavoriteApartment'),
                ]))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function getFavorites() {}

    #[OA\Get(path: '/favorites/{id}', tags: ['favorites'], summary: 'Get one favorite',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The favorite', content: new OA\JsonContent(ref: '#/components/schemas/Favorite')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function getFavorite() {}

    #[OA\Post(path: '/favorites', tags: ['favorites'], summary: 'Save an apartment to a user\'s favorites',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/FavoriteInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new favorite', content: new OA\JsonContent(ref: '#/components/schemas/Favorite')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function postFavorite() {}

    #[OA\Delete(path: '/favorites/{id}', tags: ['favorites'], summary: 'Remove a favorite',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function deleteFavorite() {}
}

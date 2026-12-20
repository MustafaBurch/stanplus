<?php
// Documentation of routes/favorite_routes.php. No PUT: a favorite has nothing to edit.

use OpenApi\Attributes as OA;

#[OA\Tag(name: 'favorites', description: 'Apartments that users saved. A favorite only links a user and an apartment, '
    . 'so it has nothing to edit: it is added or deleted, and there is no PUT.')]
class FavoritePaths
{
    #[OA\Get(path: '/favorites', tags: ['favorites'], security: [['bearerAuth' => []]], summary: 'List favorites: a user gets their own saved apartments, an admin all favorites',
        description: 'A user always gets only their own saved apartments, whatever user_id says. An admin gets all favorite rows, or one user\'s apartments with user_id.',
        parameters: [new OA\Parameter(name: 'user_id', in: 'query', description: 'Admin only: just this user\'s saved apartments', schema: new OA\Schema(type: 'integer'), example: 3)],
        responses: [
            new OA\Response(response: 200, description: 'Without user_id: favorite rows (Favorite). With user_id: the saved apartments (FavoriteApartment).',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(oneOf: [
                    new OA\Schema(ref: '#/components/schemas/Favorite'),
                    new OA\Schema(ref: '#/components/schemas/FavoriteApartment'),
                ]))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function getFavorites() {}

    #[OA\Get(path: '/favorites/{id}', tags: ['favorites'], security: [['bearerAuth' => []]], summary: 'Get one favorite (a user only their own)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The favorite', content: new OA\JsonContent(ref: '#/components/schemas/Favorite')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function getFavorite() {}

    #[OA\Post(path: '/favorites', tags: ['favorites'], security: [['bearerAuth' => []]], summary: 'Save an apartment to the logged-in user\'s favorites',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/FavoriteInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new favorite', content: new OA\JsonContent(ref: '#/components/schemas/Favorite')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function postFavorite() {}

    #[OA\Delete(path: '/favorites/{id}', tags: ['favorites'], security: [['bearerAuth' => []]], summary: 'Remove a favorite (a user only their own)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function deleteFavorite() {}
}

<?php
// Documentation of routes/apartment_image_routes.php: one empty method per endpoint.

use OpenApi\Attributes as OA;

class ApartmentImagePaths
{
    #[OA\Get(path: '/apartment-images', tags: ['apartment-images'], summary: 'List all images, or the gallery of one apartment',
        parameters: [new OA\Parameter(name: 'apartment_id', in: 'query', description: 'Only the images of this apartment, main image first',
            schema: new OA\Schema(type: 'integer'), example: 1)],
        responses: [
            new OA\Response(response: 200, description: 'The images',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/ApartmentImage'))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function getApartmentImages() {}

    #[OA\Get(path: '/apartment-images/{id}', tags: ['apartment-images'], summary: 'Get one image',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The image', content: new OA\JsonContent(ref: '#/components/schemas/ApartmentImage')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function getApartmentImage() {}

    #[OA\Post(path: '/apartment-images', tags: ['apartment-images'], security: [['bearerAuth' => []]], summary: 'Add an image to an apartment',
        description: 'The first image of an apartment becomes its main image automatically.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ApartmentImageInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new image', content: new OA\JsonContent(ref: '#/components/schemas/ApartmentImage')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function postApartmentImage() {}

    #[OA\Put(path: '/apartment-images/{id}', tags: ['apartment-images'], security: [['bearerAuth' => []]], summary: 'Change the URL of an image',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['image_url'], properties: [
            new OA\Property(property: 'image_url', type: 'string', example: 'assets/img/apartment-2.jpg'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'The changed image', content: new OA\JsonContent(ref: '#/components/schemas/ApartmentImage')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putApartmentImage() {}

    #[OA\Put(path: '/apartment-images/{id}/primary', tags: ['apartment-images'], security: [['bearerAuth' => []]], summary: 'Make this image the main image of its apartment',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The image, now the main image', content: new OA\JsonContent(ref: '#/components/schemas/ApartmentImage')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putApartmentImagePrimary() {}

    #[OA\Delete(path: '/apartment-images/{id}', tags: ['apartment-images'], security: [['bearerAuth' => []]], summary: 'Delete an image',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function deleteApartmentImage() {}
}

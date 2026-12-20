<?php
// Documentation of routes/inquiry_routes.php: one empty method per endpoint.

use OpenApi\Attributes as OA;

class InquiryPaths
{
    #[OA\Get(path: '/inquiries', tags: ['inquiries'], security: [['bearerAuth' => []]], summary: 'List inquiries (newest first): a user gets their own, an admin all of them',
        description: 'A user always gets only their own inquiries, whatever user_id says. An admin gets all, or one user\'s with user_id.',
        parameters: [new OA\Parameter(name: 'user_id', in: 'query', description: 'Admin only: just this user\'s inquiries', schema: new OA\Schema(type: 'integer'), example: 3)],
        responses: [
            new OA\Response(response: 200, description: 'The inquiries',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Inquiry'))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function getInquiries() {}

    #[OA\Get(path: '/inquiries/{id}', tags: ['inquiries'], security: [['bearerAuth' => []]], summary: 'Get one inquiry (a user only their own: 403 for another user\'s)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function getInquiry() {}

    #[OA\Post(path: '/inquiries', tags: ['inquiries'], security: [['bearerAuth' => []]], summary: 'Send an inquiry about an apartment',
        description: 'The sender is the logged-in user (from the token). A new inquiry is always "new" and has no reply. '
            . 'Inquiries about a sold apartment are refused.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/InquiryInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ])]
    public function postInquiry() {}

    #[OA\Put(path: '/inquiries/{id}', tags: ['inquiries'], security: [['bearerAuth' => []]], summary: 'Change the message of an own inquiry (only while it is new)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['message'], properties: [
            new OA\Property(property: 'message', type: 'string', minLength: 10, maxLength: 2000, example: 'Is a parking space included in the price?'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'The changed inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putInquiry() {}

    #[OA\Put(path: '/inquiries/{id}/reply', tags: ['inquiries'], security: [['bearerAuth' => []]], summary: 'Answer an inquiry (admin)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/InquiryReply')),
        responses: [
            new OA\Response(response: 200, description: 'The answered inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function putInquiryReply() {}

    #[OA\Delete(path: '/inquiries/{id}', tags: ['inquiries'], security: [['bearerAuth' => []]], summary: 'Delete an inquiry (a user only their own, while it is new)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ])]
    public function deleteInquiry() {}
}

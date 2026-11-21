<?php
// Documentation of routes/inquiry_routes.php: one empty method per endpoint.

use OpenApi\Attributes as OA;

class InquiryPaths
{
    #[OA\Get(path: '/inquiries', tags: ['inquiries'], summary: 'List all inquiries, or the inquiries of one user (newest first)',
        parameters: [new OA\Parameter(name: 'user_id', in: 'query', description: 'Only this user\'s inquiries', schema: new OA\Schema(type: 'integer'), example: 3)],
        responses: [
            new OA\Response(response: 200, description: 'The inquiries',
                content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Inquiry'))),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function getInquiries() {}

    #[OA\Get(path: '/inquiries/{id}', tags: ['inquiries'], summary: 'Get one inquiry',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'The inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function getInquiry() {}

    #[OA\Post(path: '/inquiries', tags: ['inquiries'], summary: 'Send an inquiry about an apartment',
        description: 'A new inquiry is always "new" and has no reply. Inquiries about a sold apartment are refused.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/InquiryInput')),
        responses: [
            new OA\Response(response: 201, description: 'The new inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
        ])]
    public function postInquiry() {}

    #[OA\Put(path: '/inquiries/{id}', tags: ['inquiries'], summary: 'Change the message (only while the inquiry is new)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['message'], properties: [
            new OA\Property(property: 'message', type: 'string', minLength: 10, maxLength: 2000, example: 'Is a parking space included in the price?'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'The changed inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function putInquiry() {}

    #[OA\Put(path: '/inquiries/{id}/reply', tags: ['inquiries'], summary: 'Answer an inquiry (company staff)',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/InquiryReply')),
        responses: [
            new OA\Response(response: 200, description: 'The answered inquiry', content: new OA\JsonContent(ref: '#/components/schemas/Inquiry')),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequest'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function putInquiryReply() {}

    #[OA\Delete(path: '/inquiries/{id}', tags: ['inquiries'], summary: 'Delete an inquiry',
        parameters: [new OA\Parameter(ref: '#/components/parameters/id')],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ])]
    public function deleteInquiry() {}
}

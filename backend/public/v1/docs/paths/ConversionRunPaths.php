<?php
use OpenApi\Attributes as OA;

// Documentation of rest/routes/ConversionRunRoutes.php. ConversionRunRoutesTest checks every status.
class ConversionRunPaths
{
    #[OA\Get(
        path: '/conversion-runs',
        tags: ['conversion runs'],
        summary: 'List conversions page by page, newest first (without parameter values)',
        description: 'All filters must match; a filter that is left out or empty does not count. An id that does not exist finds nothing.',
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/From'),
            new OA\Parameter(ref: '#/components/parameters/To'),
            new OA\Parameter(ref: '#/components/parameters/MachineId'),
            new OA\Parameter(ref: '#/components/parameters/UserId'),
            new OA\Parameter(name: 'output_product_id', in: 'query', description: 'The bags that came out', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['started_at', 'machine_name', 'input_product_name', 'output_product_name', 'bag_count', 'scrap_kg', 'user_name'], default: 'started_at')),
            new OA\Parameter(ref: '#/components/parameters/Direction'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage')
        ],
        responses: [
            new OA\Response(response: 200, description: 'One page of conversions with names and calculated scrap', content: new OA\JsonContent(ref: '#/components/schemas/ConversionRunPage')),
            new OA\Response(response: 400, description: 'A filter, sort or page value that makes no sense', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized')
        ]
    )]
    public function getConversionRuns() {}

    #[OA\Get(
        path: '/conversion-runs/{id}',
        tags: ['conversion runs'],
        summary: 'Get one conversion with its parameter values',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, example: 1, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'The conversion', content: new OA\JsonContent(ref: '#/components/schemas/ConversionRunWithDetails')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Conversion run not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ]
    )]
    public function getConversionRunsById() {}

    #[OA\Post(
        path: '/conversion-runs',
        tags: ['conversion runs'],
        summary: 'Log a finished bag-making job with its parameter values',
        description: 'Saved in one transaction: if a parameter value breaks a rule, the conversion is not saved either. No stock moves. ' .
            'The conversion is logged for the user in the token; a user_id in the body is ignored.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ConversionRunInput')),
        responses: [
            new OA\Response(response: 201, description: 'The created conversion', content: new OA\JsonContent(ref: '#/components/schemas/ConversionRunWithDetails')),
            new OA\Response(
                response: 400,
                description: 'Invalid data, output above input, wrong time order, a machine/product that does not fit or is deactivated, or missing parameter values',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized')
        ]
    )]
    public function postConversionRuns() {}

    #[OA\Put(
        path: '/conversion-runs/{id}',
        tags: ['conversion runs'],
        summary: "Correct a conversion's times, amounts or notes",
        description: 'machine_id, user_id, input_product_id and output_product_id are ignored (locked after create). Values have their own routes.',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, example: 1, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ConversionRunUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'The updated conversion', content: new OA\JsonContent(ref: '#/components/schemas/ConversionRunWithDetails')),
            new OA\Response(response: 400, description: 'Invalid data, output above input or wrong time order', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/NotYours'),
            new OA\Response(response: 404, description: 'Conversion run not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ]
    )]
    public function putConversionRunsById() {}

    #[OA\Delete(
        path: '/conversion-runs/{id}',
        tags: ['conversion runs'],
        summary: 'Delete a conversion and its parameter values',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, example: 3, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/NotYours'),
            new OA\Response(response: 404, description: 'Conversion run not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ]
    )]
    public function deleteConversionRunsById() {}
}

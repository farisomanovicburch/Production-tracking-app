<?php
use OpenApi\Attributes as OA;

// Documentation of rest/routes/ProductionRunRoutes.php. ProductionRunRoutesTest checks every status.
class ProductionRunPaths
{
    #[OA\Get(
        path: '/production-runs',
        tags: ['production runs'],
        summary: 'List runs page by page, newest first (without values and usages)',
        description: 'All filters must match; a filter that is left out or empty does not count. An id that does not exist finds nothing.',
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/From'),
            new OA\Parameter(ref: '#/components/parameters/To'),
            new OA\Parameter(ref: '#/components/parameters/MachineId'),
            new OA\Parameter(ref: '#/components/parameters/UserId'),
            new OA\Parameter(name: 'product_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'search', in: 'query', description: 'Text in the notes, up to 100 characters', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['started_at', 'machine_name', 'product_name', 'recipe_name', 'quantity_produced', 'scrap_kg', 'user_name'], default: 'started_at')),
            new OA\Parameter(ref: '#/components/parameters/Direction'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage')
        ],
        responses: [
            new OA\Response(response: 200, description: 'One page of runs with machine, product, recipe and user names', content: new OA\JsonContent(ref: '#/components/schemas/ProductionRunPage')),
            new OA\Response(response: 400, description: 'A filter, sort or page value that makes no sense', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized')
        ]
    )]
    public function getProductionRuns() {}

    #[OA\Get(
        path: '/production-runs/{id}',
        tags: ['production runs'],
        summary: 'Get one run with its parameter values and material usages',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, example: 2, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'The run', content: new OA\JsonContent(ref: '#/components/schemas/ProductionRunWithDetails')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Production run not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ]
    )]
    public function getProductionRunsById() {}

    #[OA\Post(
        path: '/production-runs',
        tags: ['production runs'],
        summary: 'Log a finished run with its parameter values and material usages',
        description: 'Saved in one transaction together with the stock decrease: if any rule fails (e.g. not enough stock), nothing is saved. ' .
            'The run is logged for the user in the token; a user_id in the body is ignored.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductionRunInput')),
        responses: [
            new OA\Response(response: 201, description: 'The created run', content: new OA\JsonContent(ref: '#/components/schemas/ProductionRunWithDetails')),
            new OA\Response(
                response: 400,
                description: 'Invalid data, wrong time order, a machine/product/recipe that does not fit or is deactivated, missing parameter values, a material outside the recipe, or not enough stock',
                content: new OA\JsonContent(ref: '#/components/schemas/Error')
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized')
        ]
    )]
    public function postProductionRuns() {}

    #[OA\Put(
        path: '/production-runs/{id}',
        tags: ['production runs'],
        summary: "Correct a run's times, amounts or notes",
        description: 'machine_id, product_id, recipe_id and user_id are ignored (locked after create). Values and usages have their own routes.',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, example: 2, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductionRunUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'The updated run', content: new OA\JsonContent(ref: '#/components/schemas/ProductionRunWithDetails')),
            new OA\Response(response: 400, description: 'Invalid data or wrong time order', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/NotYours'),
            new OA\Response(response: 404, description: 'Production run not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ]
    )]
    public function putProductionRunsById() {}

    #[OA\Delete(
        path: '/production-runs/{id}',
        tags: ['production runs'],
        summary: 'Delete a run; its material goes back into stock',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, example: 5, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/NotYours'),
            new OA\Response(response: 404, description: 'Production run not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))
        ]
    )]
    public function deleteProductionRunsById() {}
}

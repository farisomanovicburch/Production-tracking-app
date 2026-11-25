<?php

/*
 * The permission matrix of the API, route by route: the whole policy in one place, written as data so that tests can
 * sweep it. docs/permission-matrix.md is the same policy for people.
 *
 * Every route read out of rest/routes/*.php has to be in exactly one of the five lists (RoleMatrixTest). A route added
 * tomorrow therefore forces a decision about who may call it, instead of being allowed just because nobody wrote it
 * down. "Deny by default" cannot be enforced by the server alone: the matrix is what notices that a decision is missing.
 *
 * This is only the question "may this ROLE call this ENDPOINT?". "Is this ROW yours?" needs the row from the database,
 * so it is asked in the services.
 *
 * The keys are the route patterns exactly as the route files spell them.
 */
final class RoleMatrix
{
    // Operators get 403: master data and accounts are managed by admins.
    public const ADMIN_ONLY = [
        'GET /users',
        'GET /users/@id:[0-9]+',
        'POST /users',
        'PUT /users/@id:[0-9]+',
        'DELETE /users/@id:[0-9]+',

        'POST /machines',
        'PUT /machines/@id:[0-9]+',
        'DELETE /machines/@id:[0-9]+',
        'POST /machines/@id:[0-9]+/parameters',
        'PUT /machine-parameters/@id:[0-9]+',
        'DELETE /machine-parameters/@id:[0-9]+',
        'POST /machines/@id:[0-9]+/products',
        'DELETE /machine-products/@id:[0-9]+',

        'POST /products',
        'PUT /products/@id:[0-9]+',
        'DELETE /products/@id:[0-9]+',

        // A delivery changes the stock of a material, so it counts as a write to the material.
        'POST /materials',
        'PUT /materials/@id:[0-9]+',
        'PUT /materials/@id:[0-9]+/delivery',
        'DELETE /materials/@id:[0-9]+',

        'POST /recipes',
        'PUT /recipes/@id:[0-9]+',
        'DELETE /recipes/@id:[0-9]+',
        'POST /recipes/@id:[0-9]+/items',
        'PUT /recipe-items/@id:[0-9]+',
        'DELETE /recipe-items/@id:[0-9]+',
        'POST /recipes/@id:[0-9]+/products',
        'PUT /recipe-products/@id:[0-9]+',
        'DELETE /recipe-products/@id:[0-9]+',
    ];

    // Everyone who is logged in may look: operators need the machines, products and recipes of a run, and the runs of
    // their colleagues as a reference. The list of users is the exception and is in ADMIN_ONLY; /operators is only names.
    public const EVERY_USER_READ = [
        'GET /operators',
        'GET /machines',
        'GET /machines/@id:[0-9]+',
        'GET /machines/@id:[0-9]+/parameters',
        'GET /machine-parameters/@id:[0-9]+',
        'GET /machines/@id:[0-9]+/products',
        'GET /products',
        'GET /products/@id:[0-9]+',
        'GET /materials',
        'GET /materials/@id:[0-9]+',
        'GET /materials/low-stock',
        'GET /recipes',
        'GET /recipes/@id:[0-9]+',
        'GET /recipes/@id:[0-9]+/items',
        'GET /recipes/@id:[0-9]+/products',
        'GET /production-runs',
        'GET /production-runs/@id:[0-9]+',
        'GET /production-runs/@id:[0-9]+/parameter-values',
        'GET /production-runs/@id:[0-9]+/material-usages',
        'GET /conversion-runs',
        'GET /conversion-runs/@id:[0-9]+',
        'GET /conversion-runs/@id:[0-9]+/parameter-values',
        'GET /maintenance-records',
        'GET /maintenance-records/@id:[0-9]+',
        'GET /weather',
    ];

    // Logging new work: every logged-in user may create a run, a conversion or a maintenance record. It is logged for the
    // user in the token; a user_id in the body is ignored. Nobody owns it yet, so there is nothing to check.
    public const EVERY_USER_CREATE = [
        'POST /production-runs',
        'POST /conversion-runs',
        'POST /maintenance-records',
    ];

    // Changing work that exists: every logged-in user may call these routes, but an operator only for rows that are
    // theirs (the service answers 403 otherwise, see OwnershipRoutesTest); an admin may change any row. The rows under a
    // run or a conversion (values, usages) belong to the user of that run or conversion.
    public const OWNER_OR_ADMIN = [
        'PUT /production-runs/@id:[0-9]+',
        'DELETE /production-runs/@id:[0-9]+',
        'POST /production-runs/@id:[0-9]+/parameter-values',
        'PUT /run-parameter-values/@id:[0-9]+',
        'DELETE /run-parameter-values/@id:[0-9]+',
        'POST /production-runs/@id:[0-9]+/material-usages',
        'PUT /material-usages/@id:[0-9]+',
        'DELETE /material-usages/@id:[0-9]+',

        'PUT /conversion-runs/@id:[0-9]+',
        'DELETE /conversion-runs/@id:[0-9]+',
        'POST /conversion-runs/@id:[0-9]+/parameter-values',
        'PUT /conversion-run-parameter-values/@id:[0-9]+',
        'DELETE /conversion-run-parameter-values/@id:[0-9]+',

        'PUT /maintenance-records/@id:[0-9]+',
        'DELETE /maintenance-records/@id:[0-9]+',
    ];

    // One's own account. There is no id in the address: the account is the one in the token, so nobody can reach another
    // user's, whatever their role, and there is nothing to refuse with a 403.
    public const OWN_ACCOUNT = [
        'GET /auth/me',
        'PUT /auth/me',
        'PUT /auth/me/password',
    ];
}

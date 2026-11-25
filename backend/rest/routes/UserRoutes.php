<?php
/*
 * A route reads the request, calls one service method and answers with JSON. No rules and no try/catch here:
 * the service throws, and the error handler in index.php turns the exception into the answer.
 */
Flight::route('GET /users', function () {
    Flight::json(Flight::userService()->getAll());
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));

// For every logged-in user, not only admins: names for the operator filter of the lists, no emails and no roles.
Flight::route('GET /operators', function () {
    Flight::json(Flight::userService()->getOperators());
});

Flight::route('GET /users/@id:[0-9]+', function ($id) {
    Flight::json(Flight::userService()->getById($id));
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));

Flight::route('POST /users', function () {
    Flight::json(Flight::userService()->add(Flight::request()->data->getData()), 201);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));

// An admin cannot delete, deactivate or demote their own account (400): the service needs to know who is asking.
Flight::route('PUT /users/@id:[0-9]+', function ($id) {
    Flight::json(Flight::userService()->updateAs(Flight::request()->data->getData(), $id, Flight::get('user')));
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));

Flight::route('DELETE /users/@id:[0-9]+', function ($id) {
    Flight::userService()->deleteAs($id, Flight::get('user'));
    Flight::json(['message' => 'User deleted.']);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));

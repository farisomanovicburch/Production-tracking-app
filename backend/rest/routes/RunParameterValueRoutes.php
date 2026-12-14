<?php
// Listed and added through the run (its id is in the URL), corrected and deleted through the value's own id.
// Every write needs the user who logged the run, or an admin: a value belongs to its run's user (403 otherwise).
Flight::route('GET /production-runs/@id:[0-9]+/parameter-values', function ($id) {
    Flight::json(Flight::runParameterValueService()->getByRun($id));
});

Flight::route('POST /production-runs/@id:[0-9]+/parameter-values', function ($id) {
    Flight::json(Flight::runParameterValueService()->addToRunIfOwner($id, Flight::request()->data->getData(), Flight::get('user')), 201);
});

Flight::route('PUT /run-parameter-values/@id:[0-9]+', function ($id) {
    Flight::json(Flight::runParameterValueService()->updateIfOwner(Flight::request()->data->getData(), $id, Flight::get('user')));
});

Flight::route('DELETE /run-parameter-values/@id:[0-9]+', function ($id) {
    Flight::runParameterValueService()->deleteIfOwner($id, Flight::get('user'));
    Flight::json(['message' => 'Run parameter value deleted.']);
});

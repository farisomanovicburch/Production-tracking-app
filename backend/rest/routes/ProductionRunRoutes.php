<?php
// The list is one row per run; one run comes with its parameter values and material usages.
Flight::route('GET /production-runs', function () {
    Flight::json(Flight::productionRunService()->getPage(Flight::request()->query->getData()));
});

Flight::route('GET /production-runs/@id:[0-9]+', function ($id) {
    Flight::json(Flight::productionRunService()->getById($id));
});

// One request for the whole run (values and usages nested), saved in one transaction with the stock decrease.
// The run is logged for the user in the token; a user_id in the body is ignored.
Flight::route('POST /production-runs', function () {
    Flight::json(Flight::productionRunService()->addForUser(Flight::request()->data->getData(), Flight::get('user')['id']), 201);
});

// The run's own fields only; machine, product, recipe and user are locked, children have their own routes.
// Only the user who logged the run, or an admin (403 for another operator); this holds for the delete as well.
Flight::route('PUT /production-runs/@id:[0-9]+', function ($id) {
    Flight::json(Flight::productionRunService()->updateIfOwner(Flight::request()->data->getData(), $id, Flight::get('user')));
});

Flight::route('DELETE /production-runs/@id:[0-9]+', function ($id) {
    Flight::productionRunService()->deleteIfOwner($id, Flight::get('user'));
    Flight::json(['message' => 'Production run deleted.']);
});

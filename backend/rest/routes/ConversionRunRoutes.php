<?php
// The list is one row per conversion; one conversion comes with its parameter values. Scrap is calculated.
Flight::route('GET /conversion-runs', function () {
    Flight::json(Flight::conversionRunService()->getPage(Flight::request()->query->getData()));
});

Flight::route('GET /conversion-runs/@id:[0-9]+', function ($id) {
    Flight::json(Flight::conversionRunService()->getById($id));
});

// One request for the whole job (values nested), saved in one transaction.
Flight::route('POST /conversion-runs', function () {
    Flight::json(Flight::conversionRunService()->addForUser(Flight::request()->data->getData(), Flight::get('user')['id']), 201);
});

// The conversion's own fields only; machine, products and user are locked, values have their own routes.
// Only the user who logged the conversion, or an admin (403 for another operator); this holds for the delete as well.
Flight::route('PUT /conversion-runs/@id:[0-9]+', function ($id) {
    Flight::json(Flight::conversionRunService()->updateIfOwner(Flight::request()->data->getData(), $id, Flight::get('user')));
});

Flight::route('DELETE /conversion-runs/@id:[0-9]+', function ($id) {
    Flight::conversionRunService()->deleteIfOwner($id, Flight::get('user'));
    Flight::json(['message' => 'Conversion run deleted.']);
});

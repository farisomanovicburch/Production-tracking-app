<?php
// Every write moves the material's stock too: adding takes, deleting gives back, changing moves the difference.
Flight::route('GET /production-runs/@id:[0-9]+/material-usages', function ($id) {
    Flight::json(Flight::materialUsageService()->getByRun($id));
});

// Because of the stock, only the user who logged the run, or an admin, may write (403 for another operator).
Flight::route('POST /production-runs/@id:[0-9]+/material-usages', function ($id) {
    Flight::json(Flight::materialUsageService()->addToRunIfOwner($id, Flight::request()->data->getData(), Flight::get('user')), 201);
});

Flight::route('PUT /material-usages/@id:[0-9]+', function ($id) {
    Flight::json(Flight::materialUsageService()->updateIfOwner(Flight::request()->data->getData(), $id, Flight::get('user')));
});

Flight::route('DELETE /material-usages/@id:[0-9]+', function ($id) {
    Flight::materialUsageService()->deleteIfOwner($id, Flight::get('user'));
    Flight::json(['message' => 'Material usage deleted.']);
});

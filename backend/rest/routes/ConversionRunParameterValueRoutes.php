<?php
// Listed and added through the conversion (its id is in the URL), corrected and deleted through the value's own id.
// Every write needs the user who logged the conversion, or an admin: a value belongs to its conversion's user.
Flight::route('GET /conversion-runs/@id:[0-9]+/parameter-values', function ($id) {
    Flight::json(Flight::conversionRunParameterValueService()->getByConversion($id));
});

Flight::route('POST /conversion-runs/@id:[0-9]+/parameter-values', function ($id) {
    Flight::json(Flight::conversionRunParameterValueService()->addToConversionIfOwner($id, Flight::request()->data->getData(), Flight::get('user')), 201);
});

Flight::route('PUT /conversion-run-parameter-values/@id:[0-9]+', function ($id) {
    Flight::json(Flight::conversionRunParameterValueService()->updateIfOwner(Flight::request()->data->getData(), $id, Flight::get('user')));
});

Flight::route('DELETE /conversion-run-parameter-values/@id:[0-9]+', function ($id) {
    Flight::conversionRunParameterValueService()->deleteIfOwner($id, Flight::get('user'));
    Flight::json(['message' => 'Conversion parameter value deleted.']);
});

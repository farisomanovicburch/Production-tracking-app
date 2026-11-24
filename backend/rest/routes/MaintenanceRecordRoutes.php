<?php
Flight::route('GET /maintenance-records', function () {
    Flight::json(Flight::maintenanceRecordService()->getAll());
});

Flight::route('GET /maintenance-records/@id:[0-9]+', function ($id) {
    Flight::json(Flight::maintenanceRecordService()->getById($id));
});

Flight::route('POST /maintenance-records', function () {
    Flight::json(Flight::maintenanceRecordService()->addForUser(Flight::request()->data->getData(), Flight::get('user')['id']), 201);
});

// Every field can be corrected except the user: it stays whoever logged the record.
Flight::route('PUT /maintenance-records/@id:[0-9]+', function ($id) {
    Flight::json(Flight::maintenanceRecordService()->update(Flight::request()->data->getData(), $id));
});

Flight::route('DELETE /maintenance-records/@id:[0-9]+', function ($id) {
    Flight::maintenanceRecordService()->delete($id);
    Flight::json(['message' => 'Maintenance record deleted.']);
});

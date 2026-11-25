<?php
Flight::route('GET /maintenance-records', function () {
    Flight::json(Flight::maintenanceRecordService()->getPage(Flight::request()->query->getData()));
});

Flight::route('GET /maintenance-records/@id:[0-9]+', function ($id) {
    Flight::json(Flight::maintenanceRecordService()->getById($id));
});

Flight::route('POST /maintenance-records', function () {
    Flight::json(Flight::maintenanceRecordService()->addForUser(Flight::request()->data->getData(), Flight::get('user')['id']), 201);
});

// Every field can be corrected except the user: it stays whoever logged the record.
// Only that user, or an admin (403 for another operator); this holds for the delete as well.
Flight::route('PUT /maintenance-records/@id:[0-9]+', function ($id) {
    Flight::json(Flight::maintenanceRecordService()->updateIfOwner(Flight::request()->data->getData(), $id, Flight::get('user')));
});

Flight::route('DELETE /maintenance-records/@id:[0-9]+', function ($id) {
    Flight::maintenanceRecordService()->deleteIfOwner($id, Flight::get('user'));
    Flight::json(['message' => 'Maintenance record deleted.']);
});

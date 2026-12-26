// Maintenance records. Nothing hangs off a record, so these five requests are all there is. Like every service
// it knows URLs and bodies, not the page.
const MaintenanceService = {
    // query: from, to, machine_id, maintenance_type, user_id, page, per_page, sort, direction. The answer is
    // {data, total, page, per_page}.
    getPage: function (query, onSuccess, onError) {
        RestClient.get('maintenance-records?' + $.param(query), onSuccess, onError);
    },

    getById: function (id, onSuccess, onError) {
        RestClient.get('maintenance-records/' + id, onSuccess, onError);
    },

    create: function (record, onSuccess, onError) {
        RestClient.post('maintenance-records', record, onSuccess, onError);
    },

    update: function (id, record, onSuccess, onError) {
        RestClient.put('maintenance-records/' + id, record, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('maintenance-records/' + id, onSuccess, onError);
    }
};

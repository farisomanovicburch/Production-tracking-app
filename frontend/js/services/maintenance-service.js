// Maintenance records. Only the list so far: PagedList needs it. The rest of the maintenance requests move here
// with the maintenance pages.
const MaintenanceService = {
    // query: the filters, sort and page of the list; the answer is {data, total, page, per_page}.
    getPage: function (query, onSuccess, onError) {
        RestClient.get('maintenance-records?' + $.param(query), onSuccess, onError);
    }
};

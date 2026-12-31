// Production runs on the extruders, and the values that belong to one run. The long list is filtered, sorted and
// paged by the backend, so getPage takes the whole query as an object. Like every service it knows URLs and
// bodies, not the page.
const ProductionRunService = {
    // query: from, to, machine_id, product_id, user_id, search, page, per_page, sort, direction. The answer is
    // {data, total, page, per_page}.
    getPage: function (query, onSuccess, onError) {
        RestClient.get('production-runs?' + $.param(query), onSuccess, onError);
    },

    getById: function (id, onSuccess, onError) {
        RestClient.get('production-runs/' + id, onSuccess, onError);
    },

    // The run, its parameter values and its material usages travel in one body: the backend saves them together.
    create: function (run, onSuccess, onError) {
        RestClient.post('production-runs', run, onSuccess, onError);
    },

    update: function (id, run, onSuccess, onError) {
        RestClient.put('production-runs/' + id, run, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('production-runs/' + id, onSuccess, onError);
    },

    // ---------- Rows under a run: changed through their own id ----------

    // A material amount also moves the stock, so the backend can refuse it.
    updateMaterialUsage: function (usageId, usage, onSuccess, onError) {
        RestClient.put('material-usages/' + usageId, usage, onSuccess, onError);
    },

    updateParameterValue: function (valueId, parameterValue, onSuccess, onError) {
        RestClient.put('run-parameter-values/' + valueId, parameterValue, onSuccess, onError);
    }
};

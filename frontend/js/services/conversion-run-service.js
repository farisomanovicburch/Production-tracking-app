// Conversions (film made into bags on a bag machine), and the parameter values that belong to one conversion.
// Like every service it knows URLs and bodies, not the page.
const ConversionRunService = {
    // query: from, to, machine_id, output_product_id, user_id, page, per_page, sort, direction. The answer is
    // {data, total, page, per_page}.
    getPage: function (query, onSuccess, onError) {
        RestClient.get('conversion-runs?' + $.param(query), onSuccess, onError);
    },

    getById: function (id, onSuccess, onError) {
        RestClient.get('conversion-runs/' + id, onSuccess, onError);
    },

    // The conversion and its parameter values travel in one body: the backend saves them together.
    create: function (conversion, onSuccess, onError) {
        RestClient.post('conversion-runs', conversion, onSuccess, onError);
    },

    update: function (id, conversion, onSuccess, onError) {
        RestClient.put('conversion-runs/' + id, conversion, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('conversion-runs/' + id, onSuccess, onError);
    },

    // ---------- Rows under a conversion: changed through their own id ----------

    updateParameterValue: function (valueId, parameterValue, onSuccess, onError) {
        RestClient.put('conversion-run-parameter-values/' + valueId, parameterValue, onSuccess, onError);
    }
};

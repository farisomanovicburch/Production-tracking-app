// Machines and what hangs on them: the products a machine may make or take in, and its parameters. A child is
// listed and added through its machine's URL and changed or deleted through its own id, like in the backend.
// Like every service it knows URLs and bodies, not the page.
const MachineService = {
    getAll: function (onSuccess, onError) {
        RestClient.get('machines', onSuccess, onError);
    },

    getById: function (id, onSuccess, onError) {
        RestClient.get('machines/' + id, onSuccess, onError);
    },

    create: function (machine, onSuccess, onError) {
        RestClient.post('machines', machine, onSuccess, onError);
    },

    update: function (id, machine, onSuccess, onError) {
        RestClient.put('machines/' + id, machine, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('machines/' + id, onSuccess, onError);
    },

    // ---------- Linked products ----------

    getProducts: function (machineId, onSuccess, onError) {
        RestClient.get('machines/' + machineId + '/products', onSuccess, onError);
    },

    addProduct: function (machineId, link, onSuccess, onError) {
        RestClient.post('machines/' + machineId + '/products', link, onSuccess, onError);
    },

    removeProduct: function (linkId, onSuccess, onError) {
        RestClient.delete('machine-products/' + linkId, onSuccess, onError);
    },

    // ---------- Parameters ----------

    getParameters: function (machineId, onSuccess, onError) {
        RestClient.get('machines/' + machineId + '/parameters', onSuccess, onError);
    },

    addParameter: function (machineId, parameter, onSuccess, onError) {
        RestClient.post('machines/' + machineId + '/parameters', parameter, onSuccess, onError);
    },

    updateParameter: function (parameterId, parameter, onSuccess, onError) {
        RestClient.put('machine-parameters/' + parameterId, parameter, onSuccess, onError);
    },

    removeParameter: function (parameterId, onSuccess, onError) {
        RestClient.delete('machine-parameters/' + parameterId, onSuccess, onError);
    }
};

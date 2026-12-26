// Materials and their stock. Like every service it knows URLs and bodies, not the page.
const MaterialService = {
    getAll: function (onSuccess, onError) {
        RestClient.get('materials', onSuccess, onError);
    },

    // Only the active materials at or below their minimum; the backend decides which ones those are.
    getLowStock: function (onSuccess, onError) {
        RestClient.get('materials/low-stock', onSuccess, onError);
    },

    create: function (material, onSuccess, onError) {
        RestClient.post('materials', material, onSuccess, onError);
    },

    update: function (id, material, onSuccess, onError) {
        RestClient.put('materials/' + id, material, onSuccess, onError);
    },

    // A delivery is its own URL, not an update: the backend adds to the stock instead of replacing it.
    addDelivery: function (id, quantityKg, onSuccess, onError) {
        RestClient.put('materials/' + id + '/delivery', { quantity_kg: quantityKg }, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('materials/' + id, onSuccess, onError);
    }
};

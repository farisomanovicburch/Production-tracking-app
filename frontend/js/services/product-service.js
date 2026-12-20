// Products. Like every service it knows URLs and bodies, not the page.
const ProductService = {
    getAll: function (onSuccess, onError) {
        RestClient.get('products', onSuccess, onError);
    },

    create: function (product, onSuccess, onError) {
        RestClient.post('products', product, onSuccess, onError);
    },

    update: function (id, product, onSuccess, onError) {
        RestClient.put('products/' + id, product, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('products/' + id, onSuccess, onError);
    }
};

// Products. Only the list so far: the machine setup page offers it when a product is linked to a machine.
// The rest of the product requests move here with the Products page.
const ProductService = {
    getAll: function (onSuccess, onError) {
        RestClient.get('products', onSuccess, onError);
    }
};

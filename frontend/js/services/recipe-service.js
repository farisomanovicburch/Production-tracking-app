// Recipes and what hangs on them: the materials with their shares (items) and the products a recipe is used for.
// A child is listed and added through its recipe's URL and changed or deleted through its own id, like in the
// backend. Like every service it knows URLs and bodies, not the page.
const RecipeService = {
    getAll: function (onSuccess, onError) {
        RestClient.get('recipes', onSuccess, onError);
    },

    getById: function (id, onSuccess, onError) {
        RestClient.get('recipes/' + id, onSuccess, onError);
    },

    create: function (recipe, onSuccess, onError) {
        RestClient.post('recipes', recipe, onSuccess, onError);
    },

    update: function (id, recipe, onSuccess, onError) {
        RestClient.put('recipes/' + id, recipe, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('recipes/' + id, onSuccess, onError);
    },

    // ---------- Materials with their share ----------

    getItems: function (recipeId, onSuccess, onError) {
        RestClient.get('recipes/' + recipeId + '/items', onSuccess, onError);
    },

    addItem: function (recipeId, item, onSuccess, onError) {
        RestClient.post('recipes/' + recipeId + '/items', item, onSuccess, onError);
    },

    updateItem: function (itemId, item, onSuccess, onError) {
        RestClient.put('recipe-items/' + itemId, item, onSuccess, onError);
    },

    removeItem: function (itemId, onSuccess, onError) {
        RestClient.delete('recipe-items/' + itemId, onSuccess, onError);
    },

    // ---------- Products ----------

    getProducts: function (recipeId, onSuccess, onError) {
        RestClient.get('recipes/' + recipeId + '/products', onSuccess, onError);
    },

    addProduct: function (recipeId, link, onSuccess, onError) {
        RestClient.post('recipes/' + recipeId + '/products', link, onSuccess, onError);
    },

    // The only change a link allows: the backend unsets the product's old default in the same transaction.
    makeDefault: function (linkId, onSuccess, onError) {
        RestClient.put('recipe-products/' + linkId, { is_default: true }, onSuccess, onError);
    },

    removeProduct: function (linkId, onSuccess, onError) {
        RestClient.delete('recipe-products/' + linkId, onSuccess, onError);
    }
};

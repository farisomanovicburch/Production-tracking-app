// Users, as an admin manages them, plus the operators list that every role may read. A person's own account
// (login, profile, password) is AuthService.
// Like every service it knows URLs and bodies, not the page.
const UserService = {
    getAll: function (onSuccess, onError) {
        RestClient.get('users', onSuccess, onError);
    },

    // Only people who logged something, and only their names: all an operator may see (GET /operators).
    getOperators: function (onSuccess, onError) {
        RestClient.get('operators', onSuccess, onError);
    },

    create: function (user, onSuccess, onError) {
        RestClient.post('users', user, onSuccess, onError);
    },

    update: function (id, user, onSuccess, onError) {
        RestClient.put('users/' + id, user, onSuccess, onError);
    },

    remove: function (id, onSuccess, onError) {
        RestClient.delete('users/' + id, onSuccess, onError);
    }
};

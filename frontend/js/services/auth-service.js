// Login, registration and the logged-in user's own account. A service knows the URL, the HTTP method and the
// shape of the body, nothing about the page: the controller that calls it decides what to show with the answer.
// So when the backend renames a route, this is the only file that changes.
const AuthService = {
    login: function (credentials, onSuccess, onError) {
        RestClient.post('auth/login', credentials, onSuccess, onError);
    },

    register: function (user, onSuccess, onError) {
        RestClient.post('auth/register', user, onSuccess, onError);
    },

    // The user behind the token. The id never travels in the URL: the backend takes it from the token.
    me: function (onSuccess, onError) {
        RestClient.get('auth/me', onSuccess, onError);
    },

    updateProfile: function (details, onSuccess, onError) {
        RestClient.put('auth/me', details, onSuccess, onError);
    },

    changePassword: function (passwords, onSuccess, onError) {
        RestClient.put('auth/me/password', passwords, onSuccess, onError);
    }
};

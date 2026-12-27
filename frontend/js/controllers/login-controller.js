// The login page: the first Ajax call of the application.
const LoginController = {
    // Runs once, when the view is created (see app.js), so the handler is added once.
    init: function () {
        Validation.attach('#loginForm', Validation.RULES.login, LoginController.login);
    },

    login: function (credentials) {
        Utils.block();
        AuthService.login(credentials, function (response) {
            Utils.unblock();
            Auth.saveSession(response.token, response.user);
            window.location.hash = '#dashboard';
        }, function (message) {
            Utils.unblock();
            // "Invalid email or password." arrives here: RestClient does not redirect a 401 from auth/login.
            Utils.toast(message, 'danger');
        });
    }
};

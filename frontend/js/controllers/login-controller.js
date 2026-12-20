// The login page: the first Ajax call of the application.
const LoginController = {
    // Runs once, when the view is created (see app.js), so the handler is added once.
    init: function () {
        // bindValidatedForm (app.js) stops the page from reloading and only calls
        // login() when the browser's own rules (required, email format) are met.
        bindValidatedForm($('#loginForm'), LoginController.login);
    },

    login: function () {
        const button = $('#loginForm button[type="submit"]');
        // A double click would otherwise send two login requests.
        button.prop('disabled', true);

        RestClient.post('auth/login', {
            email: $('#loginEmail').val(),
            password: $('#loginPassword').val()
        }, function (response) {
            button.prop('disabled', false);
            Auth.saveSession(response.token, response.user);
            window.location.hash = '#dashboard';
        }, function (message) {
            button.prop('disabled', false);
            // "Invalid email or password." arrives here: RestClient does not redirect a 401 from auth/login.
            Utils.toast(message, 'danger');
        });
    }
};

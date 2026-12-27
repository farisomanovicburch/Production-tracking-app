// The register page. A new account is an operator: the backend forces the role, so the form has no role field.
const RegisterController = {
    // Runs once, when the view is created (see app.js).
    init: function () {
        Validation.attach('#registerForm', Validation.RULES.register, RegisterController.register);
    },

    register: function (form) {
        Utils.block();
        // The confirmation field is only checked in the browser; the backend does not need it.
        AuthService.register({
            full_name: form.full_name,
            email: form.email,
            password: form.password
        }, function (response) {
            Utils.unblock();
            // The backend answers like a login, so the new user is logged in at once.
            Auth.saveSession(response.token, response.user);
            Utils.toast('Welcome, ' + response.user.full_name + '! Your account has been created.');
            window.location.hash = '#dashboard';
        }, function (message) {
            Utils.unblock();
            // e.g. "this email is already registered" or a password that is too weak.
            Utils.toast(message, 'danger');
        });
    }
};

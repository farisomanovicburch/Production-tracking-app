// The register page. A new account is an operator: the backend forces the role, so the form has no role field.
const RegisterController = {
    // Runs once, when the view is created (see app.js).
    init: function () {
        // HTML cannot say "must equal the other field", so this marks the confirmation invalid by hand.
        requireMatchingPasswords($('#registerPassword'), $('#registerPasswordConfirm'));
        bindValidatedForm($('#registerForm'), RegisterController.register);
    },

    register: function () {
        const button = $('#registerForm button[type="submit"]');
        button.prop('disabled', true);

        // The confirmation field is only checked in the browser; the backend does not need it.
        RestClient.post('auth/register', {
            full_name: $('#registerName').val(),
            email: $('#registerEmail').val(),
            password: $('#registerPassword').val()
        }, function (response) {
            button.prop('disabled', false);
            // The backend answers like a login, so the new user is logged in at once.
            Auth.saveSession(response.token, response.user);
            Utils.toast('Welcome, ' + response.user.full_name + '! Your account has been created.');
            window.location.hash = '#dashboard';
        }, function (message) {
            button.prop('disabled', false);
            // e.g. "this email is already registered" or a password that is too weak.
            Utils.toast(message, 'danger');
        });
    }
};

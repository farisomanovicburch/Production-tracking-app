// The profile of the logged-in user: the name and the password. The id never travels from here: the backend
// takes it from the token, so nobody can change another account by editing the request.
const ProfileController = {
    // Runs once, when the view is created (see app.js).
    init: function () {
        requireMatchingPasswords($('#profileNewPassword'), $('#profileNewPasswordConfirm'));
        bindValidatedForm($('#profileDetailsForm'), ProfileController.saveDetails);
        bindValidatedForm($('#profilePasswordForm'), ProfileController.changePassword);
    },

    // Runs on every visit.
    load: function () {
        // The password fields are emptied on every visit: after Logout and a new login, the next user
        // must not find what the previous one typed.
        resetForm($('#profilePasswordForm'));
        $('#profileDetailsError, #profilePasswordError').addClass('d-none');

        // The stored user is shown at once; the fresh one from the API replaces it (an admin may have
        // renamed this account since the login).
        const stored = Auth.getUser();
        if (stored) {
            ProfileController.show(stored);
        }
        RestClient.get('auth/me', function (user) {
            Auth.saveUser(user);
            showUser();
            ProfileController.show(user);
        });
    },

    // The values become the fields' defaults, so reset() brings back what is saved, not what the HTML said.
    show: function (user) {
        Utils.setSaved('#profileName', user.full_name);
        Utils.setSaved('#profileEmail', user.email);

        const admin = user.role === Constants.ADMIN_ROLE;
        $('#profileRole')
            .text(admin ? 'Admin' : 'Operator')
            .toggleClass('text-bg-primary', admin)
            .toggleClass('text-bg-secondary', !admin);
    },

    saveDetails: function () {
        const button = $('#profileDetailsForm button[type="submit"]');
        button.prop('disabled', true);
        $('#profileDetailsError').addClass('d-none');

        // Only the name: the email and the role are changed by an admin, on the Users page.
        RestClient.put('auth/me', { full_name: $('#profileName').val() }, function (user) {
            button.prop('disabled', false);
            // The top bar shows the name from the stored user, so it is replaced and the bar redrawn.
            Auth.saveUser(user);
            showUser();
            ProfileController.show(user);
            Utils.toast('Your details were saved.');
        }, function (message) {
            button.prop('disabled', false);
            $('#profileDetailsError').text(message).removeClass('d-none');
        });
    },

    changePassword: function () {
        const button = $('#profilePasswordForm button[type="submit"]');
        button.prop('disabled', true);
        $('#profilePasswordError').addClass('d-none');

        // The confirmation field is only checked in the browser; the backend does not need it.
        RestClient.put('auth/me/password', {
            current_password: $('#profileCurrentPassword').val(),
            new_password: $('#profileNewPassword').val()
        }, function () {
            button.prop('disabled', false);
            // The three fields are emptied: a password does not stay on the screen after it was used.
            resetForm($('#profilePasswordForm'));
            Utils.toast('Your password was changed.');
        }, function (message) {
            button.prop('disabled', false);
            // A wrong current password is a 400 here, not a 401, so the user is not thrown out to the login page.
            $('#profilePasswordError').text(message).removeClass('d-none');
        });
    }
};

// The profile of the logged-in user: the name and the password. The id never travels from here: the backend
// takes it from the token, so nobody can change another account by editing the request.
const ProfileController = {
    // Runs once, when the view is created (see app.js).
    init: function () {
        Validation.attach('#profileDetailsForm', Validation.RULES.profileDetails, ProfileController.saveDetails);
        Validation.attach('#profilePasswordForm', Validation.RULES.profilePassword, ProfileController.changePassword);
    },

    // Runs on every visit.
    load: function () {
        // The password fields are emptied on every visit: after Logout and a new login, the next user
        // must not find what the previous one typed.
        Validation.reset('#profileDetailsForm');
        Validation.reset('#profilePasswordForm');
        $('#profileDetailsError, #profilePasswordError').addClass('d-none');

        // The stored user is shown at once; the fresh one from the API replaces it (an admin may have
        // renamed this account since the login).
        const stored = Auth.getUser();
        if (stored) {
            ProfileController.show(stored);
        }
        AuthService.me(function (user) {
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

    saveDetails: function (form) {
        Utils.block();
        $('#profileDetailsError').addClass('d-none');

        // Only the name: the email and the role are changed by an admin, on the Users page.
        AuthService.updateProfile({ full_name: form.full_name }, function (user) {
            Utils.unblock();
            // The top bar shows the name from the stored user, so it is replaced and the bar redrawn.
            Auth.saveUser(user);
            showUser();
            ProfileController.show(user);
            Utils.toast('Your details were saved.');
        }, function (message) {
            Utils.unblock();
            $('#profileDetailsError').text(message).removeClass('d-none');
        });
    },

    changePassword: function (form) {
        Utils.block();
        $('#profilePasswordError').addClass('d-none');

        // The confirmation field is only checked in the browser; the backend does not need it.
        AuthService.changePassword({
            current_password: form.current_password,
            new_password: form.new_password
        }, function () {
            Utils.unblock();
            // The three fields are emptied: a password does not stay on the screen after it was used.
            Validation.reset('#profilePasswordForm');
            Utils.toast('Your password was changed.');
        }, function (message) {
            Utils.unblock();
            // A wrong current password is a 400 here, not a 401, so the user is not thrown out to the login page.
            $('#profilePasswordError').text(message).removeClass('d-none');
        });
    }
};

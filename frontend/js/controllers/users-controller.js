// The users list (admin only), with the Add / Edit dialog and Delete.
const UsersController = {
    users: [],
    // The id of the user the dialog edits; null while it adds a new one.
    editingId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#userModal form'), UsersController.save);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#userModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            UsersController.editingId = id || null;
            $('#userError').addClass('d-none');
            if (id) {
                UsersController.fillForm(UsersController.find(id));
            }
            // Set on every opening, so a dialog that locked the fields for your own row does not
            // leave them locked for the next user (or for Add).
            const own = UsersController.isOwn(id);
            $('#userRole, #userActive').prop('disabled', own);
            $('#userSelfHelp').toggleClass('d-none', !own);
        });

        $('#usersBody').on('click', '.btn-delete', function () {
            UsersController.remove($(this).data('id'));
        });
    },

    // Runs on every visit.
    load: function () {
        RestClient.get('users', function (users) {
            UsersController.users = users;
            UsersController.render();
        }, function (message) {
            $('#usersBody').html('<tr><td colspan="5" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
        });
    },

    find: function (id) {
        return UsersController.users.find(function (user) {
            return Number(user.id) === Number(id);
        });
    },

    // The backend refuses these changes to your own account anyway (400); the page just does not offer them.
    isOwn: function (id) {
        const me = Auth.getUser();
        return me !== null && Number(me.id) === Number(id);
    },

    render: function () {
        if (UsersController.users.length === 0) {
            $('#usersBody').html('<tr><td colspan="5" class="ps-3 text-muted">No users yet.</td></tr>');
            return;
        }

        $('#usersBody').html(UsersController.users.map(UsersController.row).join(''));
    },

    row: function (user) {
        const own = UsersController.isOwn(user.id);
        const roleBadge = user.role === 'admin'
            ? '<span class="badge text-bg-primary">Admin</span>'
            : '<span class="badge text-bg-secondary">Operator</span>';
        const status = Number(user.is_active) === 1
            ? '<span class="badge text-bg-success">Active</span>'
            : '<span class="badge text-bg-secondary">Inactive</span>';
        const youBadge = own ? ' <span class="badge text-bg-info">You</span>' : '';
        const deleteButton = own
            ? ''
            : ' <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="' + Number(user.id) + '" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>';

        return '<tr>'
            + '<td class="ps-3">' + Utils.escape(user.full_name) + youBadge + '</td>'
            + '<td class="d-none d-md-table-cell">' + Utils.escape(user.email) + '</td>'
            + '<td>' + roleBadge + '</td>'
            + '<td class="d-none d-sm-table-cell">' + status + '</td>'
            + '<td class="text-end pe-3 text-nowrap">'
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#userModal" data-modal-title="Edit user" data-modal-mode="edit" data-id="' + Number(user.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button>'
            + deleteButton
            + '</td>'
            + '</tr>';
    },

    // The password is never sent back by the API, so that field stays empty.
    fillForm: function (user) {
        $('#userName').val(user.full_name);
        $('#userEmail').val(user.email);
        $('#userRole').val(user.role);
        $('#userActive').prop('checked', Number(user.is_active) === 1);
    },

    save: function () {
        const button = $('#userModal button[type="submit"]');
        button.prop('disabled', true);

        const editing = UsersController.editingId !== null;
        const own = editing && UsersController.isOwn(UsersController.editingId);
        const user = {
            full_name: $('#userName').val(),
            email: $('#userEmail').val()
        };
        // An empty password on an edit means "keep the current one": it is left out of the request.
        const password = $('#userPassword').val();
        if (password !== '') {
            user.password = password;
        }
        // Your own role and status are locked in the dialog, so they are not sent either.
        if (!own) {
            user.role = $('#userRole').val();
            user.is_active = $('#userActive').is(':checked');
        }

        const saved = function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#userModal')[0]).hide();
            Utils.toast('User saved.');
            UsersController.load();
            if (own) {
                // The name in the top bar comes from the stored user, which is now out of date.
                RestClient.get('auth/me', function (me) {
                    Auth.saveUser(me);
                    showUser();
                });
            }
        };
        const failed = function (message) {
            button.prop('disabled', false);
            $('#userError').text(message).removeClass('d-none');
        };

        if (editing) {
            RestClient.put('users/' + UsersController.editingId, user, saved, failed);
        } else {
            RestClient.post('users', user, saved, failed);
        }
    },

    remove: function (id) {
        const user = UsersController.find(id);

        Utils.confirm('Delete the user "' + user.full_name + '"? This cannot be undone.', function () {
            // A user with runs, conversions or maintenance answers 400 ("Deactivate the account instead").
            RestClient.delete('users/' + id, function () {
                Utils.toast('User deleted.');
                UsersController.load();
            });
        });
    }
};

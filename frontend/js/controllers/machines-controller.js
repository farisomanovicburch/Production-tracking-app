// The machines list, with the Add / Edit dialog and Delete.
const MachinesController = {
    machines: [],
    // The id of the machine the dialog edits; null while it adds a new one.
    editingId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#machineModal form'), MachinesController.save);

        // The generic handler in app.js empties the form every time a dialog opens.
        // This one is registered later, so it runs after it and can fill the form.
        $(document).on('show.bs.modal', '#machineModal', function (event) {
            // Only the Edit buttons carry a data-id; the Add button does not.
            const id = $(event.relatedTarget).data('id');
            MachinesController.editingId = id || null;
            $('#machineError').addClass('d-none');
            if (id) {
                MachinesController.fillForm(MachinesController.find(id));
            }
        });

        // The rows are created later, so the click is caught on the table body.
        $('#machinesBody').on('click', '.btn-delete', function () {
            MachinesController.remove($(this).data('id'));
        });
    },

    // Runs on every visit, so the list is as fresh as the visit.
    load: function () {
        RestClient.get('machines', function (machines) {
            // The data is used only inside the callback: it does not exist before the answer arrives.
            MachinesController.machines = machines;
            MachinesController.render();
        }, function (message) {
            $('#machinesBody').html('<tr><td colspan="5" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
        });
    },

    find: function (id) {
        return MachinesController.machines.find(function (machine) {
            return Number(machine.id) === Number(id);
        });
    },

    render: function () {
        if (MachinesController.machines.length === 0) {
            $('#machinesBody').html('<tr><td colspan="5" class="ps-3 text-muted">No machines yet.</td></tr>');
            return;
        }

        $('#machinesBody').html(MachinesController.machines.map(MachinesController.row).join(''));
    },

    // Every value from the API goes through Utils.escape: the backend keeps names as typed.
    row: function (machine) {
        const isExtrusion = machine.machine_type === 'extrusion';
        const typeBadge = isExtrusion
            ? '<span class="badge text-bg-primary">Extrusion</span>'
            : '<span class="badge text-bg-info">Conversion</span>';
        const statusBadge = Number(machine.is_active) === 1
            ? '<span class="badge text-bg-success">Active</span>'
            : '<span class="badge text-bg-secondary">Inactive</span>';

        return '<tr>'
            + '<td class="ps-3">' + Utils.escape(machine.name) + '</td>'
            + '<td class="d-none d-sm-table-cell">' + Utils.escape(machine.code) + '</td>'
            + '<td>' + typeBadge + '</td>'
            + '<td class="d-none d-md-table-cell">' + statusBadge + '</td>'
            + '<td class="text-end pe-3 text-nowrap">'
            + '<a class="btn btn-sm btn-outline-primary" href="#machine-setup?id=' + Number(machine.id) + '"><i class="fa-solid fa-sliders"></i><span class="d-none d-lg-inline ms-1">Setup</span></a> '
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#machineModal" data-modal-title="Edit machine" data-modal-mode="edit" data-id="' + Number(machine.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button> '
            + '<button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="' + Number(machine.id) + '" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>'
            + '</td>'
            + '</tr>';
    },

    fillForm: function (machine) {
        $('#machineName').val(machine.name);
        $('#machineCode').val(machine.code);
        $('#machineType').val(machine.machine_type);
        $('#machineActive').prop('checked', Number(machine.is_active) === 1);
    },

    save: function () {
        const button = $('#machineModal button[type="submit"]');
        button.prop('disabled', true);

        const editing = MachinesController.editingId !== null;
        const machine = {
            name: $('#machineName').val(),
            code: $('#machineCode').val(),
            is_active: $('#machineActive').is(':checked')
        };
        // The type is locked while editing (a disabled field is not sent by the browser either),
        // because runs and parameters were checked against the type the machine has now.
        if (!editing) {
            machine.machine_type = $('#machineType').val();
        }

        const saved = function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#machineModal')[0]).hide();
            Utils.toast('Machine saved.');
            MachinesController.load();
        };
        // The message stays inside the dialog, next to the fields the user is still fixing.
        const failed = function (message) {
            button.prop('disabled', false);
            $('#machineError').text(message).removeClass('d-none');
        };

        if (editing) {
            RestClient.put('machines/' + MachinesController.editingId, machine, saved, failed);
        } else {
            RestClient.post('machines', machine, saved, failed);
        }
    },

    remove: function (id) {
        const machine = MachinesController.find(id);

        Utils.confirm('Delete the machine "' + machine.name + '"? This cannot be undone.', function () {
            // A machine with runs answers 400 and the message is shown as a toast by RestClient.
            RestClient.delete('machines/' + id, function () {
                Utils.toast('Machine deleted.');
                MachinesController.load();
            });
        });
    }
};

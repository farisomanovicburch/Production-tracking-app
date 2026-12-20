// One maintenance record. The record comes from the address: #maintenance-detail?id=2. Unlike a run, nothing
// hangs off a record, so every field (also the machine) can be corrected with Edit by the user who logged it,
// or by an admin. Only "logged by" stays.
const MaintenanceDetailController = {
    record: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#maintenanceDetailForm'), MaintenanceDetailController.update);

        $('#maintenanceDetailDelete').on('click', MaintenanceDetailController.remove);
    },

    // Runs on every visit.
    load: function () {
        // Shows the record or the "does not exist" box, depending on the id in the address, and locks the form.
        showRecordOrMissing('maintenance-detail');
        lockEditForms($('#maintenance-detail'));
        $('#maintenanceDetailError').addClass('d-none');

        const id = getRecordId();
        if (id === null) {
            return;
        }
        // The previous record must not be visible while this one is on its way.
        $('#maintenance-detail [data-record-content]').addClass('d-none');

        // The machines first: the record's machine is chosen among them.
        RestClient.get('machines', function (machines) {
            RestClient.get('maintenance-records/' + id, function (record) {
                MaintenanceDetailController.record = record;
                MaintenanceDetailController.render(machines);
                $('#maintenance-detail [data-record-content]').removeClass('d-none');
            }, function (message, xhr) {
                if (xhr.status === 404) {
                    $('#maintenance-detail [data-record-missing]').removeClass('d-none');
                } else {
                    Utils.toast(message, 'danger');
                }
            });
        });
    },

    render: function (machines) {
        const record = MaintenanceDetailController.record;

        $('#maintenanceDetailUser').text(record.user_name);

        // Every machine, also a switched-off one (it may be off because of this very repair).
        $('#maintenanceDetailMachine').html(machines.map(function (machine) {
            const inactive = Number(machine.is_active) === 1 ? '' : ' (inactive)';
            return '<option value="' + Number(machine.id) + '">' + Utils.escape(machine.name + inactive) + '</option>';
        }).join(''));

        // Every field is saved as its default as well, because Cancel resets the form to the defaults.
        Utils.setSavedSelect('#maintenanceDetailMachine', record.machine_id);
        Utils.setSavedSelect('#maintenanceDetailType', record.maintenance_type);
        Utils.setSaved('#maintenanceDetailStart', Utils.toInputValue(record.started_at));
        Utils.setSaved('#maintenanceDetailEnd', Utils.toInputValue(record.ended_at));
        Utils.setSaved('#maintenanceDetailDescription', record.description);
        Utils.setSaved('#maintenanceDetailNotes', record.notes === null ? '' : record.notes);

        // The backend answers 403 to anybody else; the buttons are just not offered to them.
        const me = Auth.getUser();
        const mayChange = Auth.isAdmin() || (me !== null && Number(me.id) === Number(record.user_id));
        $('#maintenance-detail [data-owner-actions]').toggleClass('d-none', !mayChange);
    },

    // One request: a record has no children. A refusal is shown above the fields and the form stays open,
    // so what was typed is not lost.
    update: function () {
        const record = MaintenanceDetailController.record;
        const button = $('#maintenanceDetailForm [data-edit-actions] button[type="submit"]');
        button.prop('disabled', true);
        $('#maintenanceDetailError').addClass('d-none');

        RestClient.put('maintenance-records/' + record.id, {
            machine_id: Number($('#maintenanceDetailMachine').val()),
            maintenance_type: $('#maintenanceDetailType').val(),
            started_at: $('#maintenanceDetailStart').val(),
            ended_at: $('#maintenanceDetailEnd').val(),
            description: $('#maintenanceDetailDescription').val(),
            notes: $('#maintenanceDetailNotes').val() || null
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Maintenance record updated.');
            MaintenanceDetailController.load();
        }, function (message) {
            button.prop('disabled', false);
            $('#maintenanceDetailError').text(message).removeClass('d-none');
        });
    },

    remove: function () {
        const record = MaintenanceDetailController.record;

        Utils.confirm('Delete maintenance record #' + record.id + '? This cannot be undone.', function () {
            RestClient.delete('maintenance-records/' + record.id, function () {
                Utils.toast('Maintenance record deleted.');
                location.hash = '#maintenance';
            });
        });
    }
};

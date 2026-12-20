// Log maintenance: work done on a machine, always written after the work is finished.
const MaintenanceNewController = {
    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#maintenanceNewForm'), MaintenanceNewController.save);
    },

    // Runs on every visit: an empty form with fresh choices.
    load: function () {
        resetForm($('#maintenanceNewForm'));
        // "Logged by <name>": showUser() ran when the address changed, but this view was loaded later.
        showUser();
        $('#maintenanceNewErrorBox').addClass('d-none');
        $('#maintenanceNewForm button[type="submit"]').prop('disabled', false);

        RestClient.get('machines', function (machines) {
            // Every machine, also a switched-off one: the backend only needs it to exist, because a
            // machine is often switched off exactly while it is being repaired.
            $('#maintenanceNewMachine').html('<option value="">Choose…</option>' + machines.map(function (machine) {
                const inactive = Number(machine.is_active) === 1 ? '' : ' (inactive)';
                return '<option value="' + Number(machine.id) + '">' + Utils.escape(machine.name + inactive) + '</option>';
            }).join(''));
        });
    },

    save: function () {
        const button = $('#maintenanceNewForm button[type="submit"]');
        button.prop('disabled', true);
        $('#maintenanceNewErrorBox').addClass('d-none');

        const record = {
            machine_id: Number($('#maintenanceNewMachine').val()),
            maintenance_type: $('#maintenanceNewType').val(),
            started_at: $('#maintenanceNewStart').val(),
            ended_at: $('#maintenanceNewEnd').val(),
            description: $('#maintenanceNewDescription').val(),
            notes: $('#maintenanceNewNotes').val() || null
        };

        RestClient.post('maintenance-records', record, function () {
            button.prop('disabled', false);
            Utils.toast('Maintenance saved.');
            location.hash = '#maintenance';
        }, function (message) {
            button.prop('disabled', false);
            $('#maintenanceNewError').text(message);
            $('#maintenanceNewErrorBox').removeClass('d-none');
        });
    }
};

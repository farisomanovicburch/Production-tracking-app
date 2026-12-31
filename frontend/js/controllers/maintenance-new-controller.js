// Log maintenance: work done on a machine, always written after the work is finished.
const MaintenanceNewController = {
    // Runs once, when the view is created (see app.js).
    init: function () {
        Validation.attach('#maintenanceNewForm', Validation.RULES.maintenanceNew, MaintenanceNewController.save);
    },

    // Runs on every visit: an empty form with fresh choices.
    load: function () {
        Validation.reset('#maintenanceNewForm');
        showCalculated($('#maintenanceNewForm'));
        // "Logged by <name>": showUser() ran when the address changed, but this view was loaded later.
        showUser();
        $('#maintenanceNewErrorBox').addClass('d-none');

        MachineService.getAll(function (machines) {
            // Every machine, also a switched-off one: the backend only needs it to exist, because a
            // machine is often switched off exactly while it is being repaired.
            $('#maintenanceNewMachine').html('<option value="">Choose…</option>' + machines.map(function (machine) {
                const inactive = Number(machine.is_active) === 1 ? '' : ' (inactive)';
                return '<option value="' + Number(machine.id) + '">' + Utils.escape(machine.name + inactive) + '</option>';
            }).join(''));
        });
    },

    save: function (form) {
        Utils.block();
        $('#maintenanceNewErrorBox').addClass('d-none');

        const record = {
            machine_id: Number(form.machine_id),
            maintenance_type: form.maintenance_type,
            started_at: form.started_at,
            ended_at: form.ended_at,
            description: form.description,
            notes: form.notes || null
        };

        MaintenanceService.create(record, function () {
            Utils.unblock();
            Utils.toast('Maintenance saved.');
            location.hash = '#maintenance';
        }, function (message) {
            Utils.unblock();
            $('#maintenanceNewError').text(message);
            $('#maintenanceNewErrorBox').removeClass('d-none');
        });
    }
};

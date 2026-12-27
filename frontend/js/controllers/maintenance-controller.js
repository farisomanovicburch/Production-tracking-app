// The maintenance log: the last 30 days by default, filtered, sorted and paged by the backend.
const MaintenanceController = {
    list: PagedList.create({
        fetch: MaintenanceService.getPage,
        body: '#maintenanceBody',
        columns: 6,
        filterForm: '#maintenanceFilterForm',
        sortHeader: '#maintenanceSortHeader',
        summary: '#maintenanceSummary',
        pager: '#maintenancePager',
        sort: 'started_at',
        direction: 'desc',
        empty: 'No maintenance records match these filters.',
        readFilters: function () {
            return {
                from: $('#maintenanceFilterFrom').val(),
                to: $('#maintenanceFilterTo').val(),
                machine_id: $('#maintenanceFilterMachine').val(),
                maintenance_type: $('#maintenanceFilterType').val(),
                user_id: $('#maintenanceFilterOperator').val()
            };
        },
        renderRow: function (record) {
            return '<tr>'
                + '<td class="ps-3 text-nowrap">' + Utils.escape(Utils.formatDate(record.started_at)) + ' <span class="text-muted small">' + Utils.escape(record.started_at.slice(11, 16)) + '</span></td>'
                + '<td>' + Utils.escape(record.machine_name) + '</td>'
                + '<td class="d-none d-sm-table-cell">' + MaintenanceController.typeBadge(record.maintenance_type) + '</td>'
                + '<td class="d-none d-lg-table-cell"><div class="pt-truncate">' + Utils.escape(record.description) + '</div></td>'
                + '<td class="d-none d-xl-table-cell">' + Utils.escape(record.user_name) + '</td>'
                + '<td class="text-end pe-3"><a class="btn btn-sm btn-outline-primary" href="#maintenance-detail?id=' + Number(record.id) + '">Open</a></td>'
                + '</tr>';
        }
    }),

    // A fault (corrective) stands out; planned work (preventive) is calm.
    typeBadge: function (type) {
        return type === 'corrective'
            ? '<span class="badge text-bg-danger">Corrective</span>'
            : '<span class="badge text-bg-info">Preventive</span>';
    },

    // Runs once, when the view is created (see app.js).
    init: function () {
        // The same starting range as the other lists; written as the default so "Clear filters" restores it.
        const from = Utils.daysAgo(30);
        $('#maintenanceFilterFrom').prop('defaultValue', from).val(from);

        MaintenanceController.list.init();
    },

    // Runs on every visit.
    load: function () {
        // Every machine, also a switched-off one: it is often off because it is being repaired.
        Utils.fillFilterSelect(MachineService.getAll, '#maintenanceFilterMachine', 'name');
        Utils.fillFilterSelect(UserService.getOperators, '#maintenanceFilterOperator', 'full_name');
        MaintenanceController.list.load();
    }
};

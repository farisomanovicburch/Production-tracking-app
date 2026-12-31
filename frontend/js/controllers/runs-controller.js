// The runs list: the last 30 days by default, filtered, sorted and paged by the backend.
const RunsController = {
    list: PagedList.create({
        fetch: ProductionRunService.getPage,
        body: '#runsBody',
        columns: 8,
        filterForm: '#runsFilterForm',
        filterRules: Validation.RULES.runsFilter,
        sortHeader: '#runsSortHeader',
        summary: '#runsSummary',
        pager: '#runsPager',
        sort: 'started_at',
        direction: 'desc',
        empty: 'No runs match these filters.',
        readFilters: function () {
            return {
                from: $('#runsFilterFrom').val(),
                to: $('#runsFilterTo').val(),
                machine_id: $('#runsFilterMachine').val(),
                product_id: $('#runsFilterProduct').val(),
                user_id: $('#runsFilterOperator').val(),
                search: $('#runsFilterSearch').val()
            };
        },
        renderRow: function (run) {
            return '<tr>'
                + '<td class="ps-3 text-nowrap">' + Utils.escape(Utils.formatDate(run.started_at)) + ' <span class="text-muted small">' + Utils.escape(run.started_at.slice(11, 16)) + '</span></td>'
                + '<td>' + Utils.escape(run.machine_name) + '</td>'
                + '<td class="d-none d-md-table-cell">' + Utils.escape(run.product_name) + '</td>'
                + '<td class="d-none d-lg-table-cell">' + Utils.escape(run.recipe_name) + '</td>'
                + '<td class="d-none d-sm-table-cell text-end text-nowrap">' + Number(run.quantity_produced) + ' ' + Utils.escape(run.product_unit) + '</td>'
                + '<td class="d-none d-lg-table-cell text-end text-nowrap">' + Number(run.scrap_kg) + ' kg</td>'
                + '<td class="d-none d-xl-table-cell">' + Utils.escape(run.user_name) + '</td>'
                + '<td class="text-end pe-3"><a class="btn btn-sm btn-outline-primary" href="#run-detail?id=' + Number(run.id) + '">Open</a></td>'
                + '</tr>';
        }
    }),

    // Runs once, when the view is created (see app.js).
    init: function () {
        // The list starts at the last 30 days. Written as the field's default too, so "Clear filters"
        // (a form reset) brings this range back instead of showing every run ever logged.
        const from = Utils.daysAgo(30);
        $('#runsFilterFrom').prop('defaultValue', from).val(from);

        RunsController.list.init();
    },

    // Runs on every visit.
    load: function () {
        RunsController.loadChoices();
        RunsController.list.load();
    },

    // The three drop-downs. The selection survives the refresh, so coming back to the page does not lose a filter.
    loadChoices: function () {
        // Runs happen on extruders only; a conversion machine in the list would always answer "no runs".
        Utils.fillFilterSelect(MachineService.getAll, '#runsFilterMachine', 'name', function (machine) {
            return machine.machine_type === 'extrusion';
        });
        Utils.fillFilterSelect(ProductService.getAll, '#runsFilterProduct', 'name');
        // Only people who logged something, and only their names: all an operator may see (GET /operators).
        Utils.fillFilterSelect(UserService.getOperators, '#runsFilterOperator', 'full_name');
    }
};

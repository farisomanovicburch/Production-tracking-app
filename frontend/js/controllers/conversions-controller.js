// The conversions list (film made into bags): the last 30 days by default, filtered, sorted and
// paged by the backend. The scrap column is calculated by the backend (input minus output).
const ConversionsController = {
    list: PagedList.create({
        fetch: ConversionRunService.getPage,
        body: '#conversionsBody',
        columns: 7,
        filterForm: '#conversionsFilterForm',
        sortHeader: '#conversionsSortHeader',
        summary: '#conversionsSummary',
        pager: '#conversionsPager',
        sort: 'started_at',
        direction: 'desc',
        empty: 'No conversions match these filters.',
        readFilters: function () {
            return {
                from: $('#conversionsFilterFrom').val(),
                to: $('#conversionsFilterTo').val(),
                machine_id: $('#conversionsFilterMachine').val(),
                output_product_id: $('#conversionsFilterProduct').val(),
                user_id: $('#conversionsFilterOperator').val()
            };
        },
        renderRow: function (conversion) {
            return '<tr>'
                + '<td class="ps-3 text-nowrap">' + Utils.escape(Utils.formatDate(conversion.started_at)) + ' <span class="text-muted small">' + Utils.escape(conversion.started_at.slice(11, 16)) + '</span></td>'
                + '<td class="d-none d-lg-table-cell">' + Utils.escape(conversion.machine_name) + '</td>'
                + '<td class="d-none d-md-table-cell">' + Utils.escape(conversion.input_product_name) + '</td>'
                + '<td>' + Utils.escape(conversion.output_product_name) + '</td>'
                + '<td class="d-none d-sm-table-cell text-end">' + Number(conversion.bag_count) + '</td>'
                + '<td class="d-none d-lg-table-cell text-end text-nowrap">' + Number(conversion.scrap_kg) + ' kg</td>'
                + '<td class="text-end pe-3"><a class="btn btn-sm btn-outline-primary" href="#conversion-detail?id=' + Number(conversion.id) + '">Open</a></td>'
                + '</tr>';
        }
    }),

    // Runs once, when the view is created (see app.js).
    init: function () {
        // The same starting range as the runs list; written as the default so "Clear filters" restores it.
        const from = Utils.daysAgo(30);
        $('#conversionsFilterFrom').prop('defaultValue', from).val(from);

        ConversionsController.list.init();
    },

    // Runs on every visit.
    load: function () {
        ConversionsController.loadChoices();
        ConversionsController.list.load();
    },

    loadChoices: function () {
        // Only the bag machine can have conversions.
        Utils.fillFilterSelect(MachineService.getAll, '#conversionsFilterMachine', 'name', function (machine) {
            return machine.machine_type === 'conversion';
        });
        Utils.fillFilterSelect(ProductService.getAll, '#conversionsFilterProduct', 'name');
        Utils.fillFilterSelect(UserService.getOperators, '#conversionsFilterOperator', 'full_name');
    }
};

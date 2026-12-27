// The list behaviour that runs, conversions and maintenance share: one page at a time, filtered,
// sorted. Each page makes its own list with PagedList.create({...}) and keeps the options it needs:
//   fetch         a service function (query, onSuccess, onError) that asks the API for one page,
//                 e.g. ProductionRunService.getPage; the list itself never builds a URL
//   body          selector of the <tbody>
//   columns       how many columns the table has (for the "Loading…" and "No results" rows)
//   renderRow     (item) => '<tr>…</tr>'
//   filterForm    selector of the filter <form>
//   filterRules   (optional) its rules, when they are not Validation.RULES.filter
//   readFilters   () => { name: value } for the query string; empty values are left out
//   summary, pager, sortHeader   selectors inside the same card
//   sort, direction              the starting order
//   empty         the text shown when nothing matches
const PagedList = {
    create: function (options) {
        const list = {
            page: 1,
            sort: options.sort,
            direction: options.direction,

            // Runs when the page is created: binds the filter form, the sort buttons and the pager once.
            init: function () {
                Validation.attach(options.filterForm, options.filterRules || Validation.RULES.filter, function () {
                    list.page = 1;
                    list.load();
                });
                // "Clear filters" is a reset button: the browser puts the fields back to their defaults,
                // then the list reloads with them (the event fires before the values change, hence the timer).
                $(options.filterForm).on('reset', function () {
                    setTimeout(function () {
                        list.page = 1;
                        list.load();
                    }, 0);
                });

                $(options.sortHeader).on('click', '[data-sort]', function () {
                    const column = $(this).data('sort');
                    if (list.sort === column) {
                        list.direction = list.direction === 'asc' ? 'desc' : 'asc';
                    } else {
                        list.sort = column;
                        list.direction = 'asc';
                    }
                    list.page = 1;
                    list.load();
                });

                $(options.pager).on('click', '[data-page]', function () {
                    list.page = Number($(this).data('page'));
                    list.load();
                });
            },

            // Asks the API for the current page. The filters, the sort and the page number go to the service as one
            // object and end up in the query string; the backend checks every one of them.
            load: function () {
                const query = Object.assign({}, options.readFilters(), {
                    page: list.page,
                    sort: list.sort,
                    direction: list.direction,
                    per_page: options.perPage || 20
                });
                Object.keys(query).forEach(function (name) {
                    if (query[name] === '' || query[name] === null || query[name] === undefined) {
                        delete query[name];
                    }
                });

                options.fetch(query, function (answer) {
                    // A page past the end (rows were deleted meanwhile) goes back to the last page that exists.
                    const lastPage = Math.max(1, Math.ceil(answer.total / answer.per_page));
                    if (answer.page > lastPage) {
                        list.page = lastPage;
                        list.load();
                        return;
                    }
                    list.render(answer);
                }, function (message) {
                    $(options.body).html('<tr><td colspan="' + options.columns + '" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
                });
            },

            render: function (answer) {
                if (answer.data.length === 0) {
                    $(options.body).html('<tr><td colspan="' + options.columns + '" class="ps-3 text-muted">' + Utils.escape(options.empty) + '</td></tr>');
                } else {
                    $(options.body).html(answer.data.map(options.renderRow).join(''));
                }
                list.renderSortHeader();
                list.renderSummary(answer);
                list.renderPager(answer);
            },

            // aria-sort tells screen readers the order; the arrow shows it to everybody else.
            renderSortHeader: function () {
                $(options.sortHeader).find('[data-sort]').each(function () {
                    const active = $(this).data('sort') === list.sort;
                    const icon = active ? (list.direction === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort';

                    $(this).closest('th').attr('aria-sort', active ? (list.direction === 'asc' ? 'ascending' : 'descending') : null);
                    $(this).find('i').attr('class', 'fa-solid ' + icon + ' fa-xs text-muted');
                });
            },

            renderSummary: function (answer) {
                const from = answer.total === 0 ? 0 : (answer.page - 1) * answer.per_page + 1;
                const to = Math.min(answer.page * answer.per_page, answer.total);
                $(options.summary).text(from + '–' + to + ' of ' + answer.total);
            },

            // Previous, up to five page numbers around the current one, Next. The buttons carry the page
            // number in data-page; one delegated handler (see init) reads it.
            renderPager: function (answer) {
                const lastPage = Math.max(1, Math.ceil(answer.total / answer.per_page));
                const first = Math.max(1, Math.min(answer.page - 2, lastPage - 4));
                const last = Math.min(lastPage, first + 4);

                const item = function (label, page, disabled, active) {
                    const state = (disabled ? ' disabled' : '') + (active ? ' active' : '');
                    const inner = active
                        ? '<span class="page-link">' + label + '</span>'
                        : '<button type="button" class="page-link" data-page="' + page + '"' + (disabled ? ' disabled' : '') + '>' + label + '</button>';
                    return '<li class="page-item' + state + '"' + (active ? ' aria-current="page"' : '') + '>' + inner + '</li>';
                };

                let html = item('Previous', answer.page - 1, answer.page === 1, false);
                for (let page = first; page <= last; page++) {
                    html += item(page, page, false, page === answer.page);
                }
                html += item('Next', answer.page + 1, answer.page === lastPage, false);
                $(options.pager).html(html);
            }
        };

        return list;
    }
};

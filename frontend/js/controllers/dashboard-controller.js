// The dashboard: a greeting, the materials that are running out, the user's own last run and the weather.
// Every card has its own request, so a slow or failing one (the weather calls another company's server and
// takes seconds) never holds back the others.
const DashboardController = {
    // The weather is not worth asking for on every visit: it changes slowly, and each answer is a call to
    // Open-Meteo. The last answer is kept for a few minutes.
    weather: null,
    weatherFetchedAt: 0,
    // A visit can load the page twice in a row (spapp's first-visit double call); one weather request is enough.
    weatherLoading: false,
    WEATHER_KEEP_MS: 10 * 60 * 1000,

    // The Open-Meteo weather groups (see WeatherService) and the icon that shows each.
    weatherIcons: {
        'clear': 'fa-sun text-warning',
        'partly-cloudy': 'fa-cloud-sun text-primary',
        'cloudy': 'fa-cloud text-secondary',
        'fog': 'fa-smog text-secondary',
        'drizzle': 'fa-cloud-rain text-primary',
        'rain': 'fa-cloud-showers-heavy text-primary',
        'snow': 'fa-snowflake text-info',
        'thunderstorm': 'fa-cloud-bolt text-danger',
        'unknown': 'fa-circle-question text-secondary'
    },

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#dashboardDeliveryModal form'), DashboardController.addDelivery);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        // A row's "Delivery" button names its material, so that one is already chosen.
        $(document).on('show.bs.modal', '#dashboardDeliveryModal', function (event) {
            $('#dashboardDeliveryError').addClass('d-none');
            DashboardController.fillDeliveryMaterials($(event.relatedTarget).data('material-id'));
        });
    },

    // Runs on every visit.
    load: function () {
        DashboardController.showGreeting();
        DashboardController.loadLowStock();
        DashboardController.loadLastRun();
        DashboardController.loadWeather();
    },

    // ---------- greeting ----------

    showGreeting: function () {
        const user = Auth.getUser();
        if (user === null) {
            return;
        }
        const hour = new Date().getHours();
        const dayPart = hour < 12 ? 'Good morning' : (hour < 18 ? 'Good afternoon' : 'Good evening');
        // What the dashboard offers differs by role: an admin also looks after the master data and the users.
        const hint = Auth.isAdmin()
            ? 'You are an administrator: master data and users are in the sidebar.'
            : 'Log your work with the quick actions below.';

        // .text(), not .html(): the name is whatever the user typed when registering.
        $('#dashboardGreeting').text(dayPart + ', ' + user.full_name + '. ' + hint);
    },

    // ---------- low stock ----------

    loadLowStock: function () {
        RestClient.get('materials/low-stock', function (materials) {
            DashboardController.renderLowStock(materials);
        }, function (message) {
            $('#lowStockCount').addClass('d-none');
            $('#lowStockBody').html('<tr><td colspan="5" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
        });
    },

    // The status (out of stock, low) comes from the backend: the same rule as on the Materials page.
    renderLowStock: function (materials) {
        $('#lowStockCount').text(materials.length).toggleClass('d-none', materials.length === 0);

        if (materials.length === 0) {
            $('#lowStockBody').html('<tr><td colspan="5" class="ps-3 text-success"><i class="fa-solid fa-circle-check me-1"></i>Every material is above its minimum.</td></tr>');
            return;
        }

        $('#lowStockBody').html(materials.map(function (material) {
            const unit = Utils.escape(material.unit);
            const badge = material.stock_status === 'out'
                ? '<span class="badge text-bg-danger">Out of stock</span>'
                : '<span class="badge text-bg-warning">Low</span>';

            return '<tr>'
                + '<td class="ps-3">' + Utils.escape(material.name) + '</td>'
                + '<td class="text-end text-nowrap">' + Number(material.stock_qty) + ' ' + unit + '</td>'
                + '<td class="text-end text-nowrap d-none d-sm-table-cell">' + Number(material.min_stock_qty) + ' ' + unit + '</td>'
                + '<td class="text-end">' + badge + '</td>'
                + '<td class="text-end pe-3 admin-only"><button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#dashboardDeliveryModal" data-modal-title="Add delivery" data-material-id="' + Number(material.id) + '"><i class="fa-solid fa-truck-ramp-box"></i><span class="d-none d-md-inline ms-1">Delivery</span></button></td>'
                + '</tr>';
        }).join(''));
    },

    // ---------- delivery (admin) ----------

    // The materials that can receive a delivery: the active ones, as they are right now.
    fillDeliveryMaterials: function (chosenId) {
        RestClient.get('materials', function (materials) {
            const options = materials
                .filter(function (material) {
                    return Number(material.is_active) === 1;
                })
                .map(function (material) {
                    return '<option value="' + Number(material.id) + '">' + Utils.escape(material.name) + '</option>';
                });
            $('#dashboardDeliveryMaterial').html('<option value="">Choose…</option>' + options.join(''));
            if (chosenId) {
                $('#dashboardDeliveryMaterial').val(chosenId);
            }
        });
    },

    addDelivery: function () {
        const button = $('#dashboardDeliveryModal button[type="submit"]');
        button.prop('disabled', true);

        const id = $('#dashboardDeliveryMaterial').val();
        const name = $('#dashboardDeliveryMaterial option:selected').text();
        const quantity = Number($('#dashboardDeliveryQuantity').val());

        RestClient.put('materials/' + id + '/delivery', { quantity_kg: quantity }, function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#dashboardDeliveryModal')[0]).hide();
            Utils.toast(quantity + ' kg of ' + name + ' added to the stock.');
            // The card shows what the delivery just changed.
            DashboardController.loadLowStock();
        }, function (message) {
            button.prop('disabled', false);
            $('#dashboardDeliveryError').text(message).removeClass('d-none');
        });
    },

    // ---------- the user's last run ----------

    // The list is sorted by start time, newest first, so the first row of a one-row page is the last run.
    loadLastRun: function () {
        const me = Auth.getUser();
        if (me === null) {
            return;
        }

        RestClient.get('production-runs?user_id=' + Number(me.id) + '&per_page=1', function (answer) {
            if (answer.data.length === 0) {
                $('#lastRunBody').html('<span class="text-muted">You have not logged a run yet.</span> <a href="#run-new">Log your first run</a>');
                return;
            }

            const run = answer.data[0];
            $('#lastRunBody').html(
                '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">'
                + '<div><div class="fw-semibold">' + Utils.escape(run.product_name) + ' on ' + Utils.escape(run.machine_name) + '</div>'
                + '<div class="small text-muted">' + Utils.formatDateTime(run.started_at) + ' · ' + Number(run.quantity_produced) + ' ' + Utils.escape(run.product_unit) + ' produced · scrap ' + Number(run.scrap_kg) + ' kg</div></div>'
                + '<a class="btn btn-sm btn-outline-primary" href="#run-detail?id=' + Number(run.id) + '">Open</a>'
                + '</div>'
            );
        }, function (message) {
            $('#lastRunBody').html('<span class="text-danger">' + Utils.escape(message) + '</span>');
        });
    },

    // ---------- weather ----------

    loadWeather: function () {
        if (DashboardController.weather !== null && Date.now() - DashboardController.weatherFetchedAt < DashboardController.WEATHER_KEEP_MS) {
            DashboardController.renderWeather(DashboardController.weather);
            return;
        }

        if (DashboardController.weatherLoading) {
            return;
        }
        DashboardController.weatherLoading = true;
        $('#weatherBody').html('<div class="text-muted"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Loading weather…</div>');
        RestClient.get('weather', function (weather) {
            DashboardController.weatherLoading = false;
            DashboardController.weather = weather;
            DashboardController.weatherFetchedAt = Date.now();
            DashboardController.renderWeather(weather);
        }, function (message) {
            DashboardController.weatherLoading = false;
            // The backend answers 503 when Open-Meteo cannot be reached. Nothing else on this page depends
            // on it, so the card says so quietly instead of a red toast on top of a working dashboard.
            $('#weatherBody').html('<div class="text-muted"><i class="fa-solid fa-triangle-exclamation me-1"></i>' + Utils.escape(message) + '</div>');
        });
    },

    icon: function (condition, extraClass) {
        return '<i class="fa-solid ' + (DashboardController.weatherIcons[condition] || DashboardController.weatherIcons.unknown) + ' ' + extraClass + '"></i>';
    },

    renderWeather: function (weather) {
        const current = weather.current;
        $('#weatherLocation').text(weather.location);

        // The point of the card: is it safe to start a run, or is a storm coming?
        const storm = weather.thunderstorm_expected
            ? '<div class="alert alert-warning py-2 small"><i class="fa-solid fa-cloud-bolt me-1"></i>Thunderstorm expected in the next hours.</div>'
            : '';

        $('#weatherBody').html(
            storm
            + '<div class="d-flex align-items-center mb-3">'
            + DashboardController.icon(current.condition, 'fa-3x me-3')
            + '<div><div class="fs-2 fw-semibold lh-1">' + Math.round(current.temperature_c) + '&deg;C</div>'
            + '<div class="text-muted">' + Utils.escape(current.description) + '</div></div></div>'
            + '<ul class="list-inline small text-muted mb-3">'
            + '<li class="list-inline-item me-3"><i class="fa-solid fa-temperature-half me-1"></i>Feels like ' + Math.round(current.feels_like_c) + '&deg;C</li>'
            + '<li class="list-inline-item me-3"><i class="fa-solid fa-wind me-1"></i>' + Number(current.wind_speed_ms) + ' m/s</li>'
            + '<li class="list-inline-item"><i class="fa-solid fa-droplet me-1"></i>' + Number(current.humidity_percent) + '%</li>'
            + '</ul>'
            + '<div class="border-top pt-3"><div class="small text-uppercase text-muted mb-2">Next hours</div>'
            + '<div class="row row-cols-4 g-2 text-center small">'
            + weather.next_hours.map(function (hour) {
                return '<div class="col"><div class="text-muted">' + Utils.escape(hour.time.slice(11, 16)) + '</div>'
                    + '<div class="my-2" title="' + Utils.escape(hour.description) + '">' + DashboardController.icon(hour.condition, 'fa-lg') + '</div>'
                    + '<div class="fw-semibold">' + Math.round(hour.temperature_c) + '&deg;</div></div>';
            }).join('')
            + '</div></div>'
        );
    }
};

// One run: its values, the machine parameters and the materials it used. The run comes from the address:
// #run-detail?id=3. Machine, product, recipe and the user who logged it are locked (see the card's footer);
// everything else can be corrected with Edit by the user who logged the run, or by an admin.
const RunDetailController = {
    run: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        Validation.attach('#runDetailForm', Validation.RULES.runDetail, RunDetailController.update);

        $('#runDetailDelete').on('click', RunDetailController.remove);
    },

    // Runs on every visit.
    load: function () {
        // Shows the record or the "does not exist" box, depending on the id in the address, and locks the form.
        showRecordOrMissing('run-detail');
        lockEditForms($('#run-detail'));
        $('#runDetailError').addClass('d-none');

        const id = getRecordId();
        if (id === null) {
            return;
        }
        // The previous run must not be visible while this one is on its way.
        $('#run-detail [data-record-content]').addClass('d-none');

        ProductionRunService.getById(id, function (run) {
            RunDetailController.run = run;
            RunDetailController.render();
            $('#run-detail [data-record-content]').removeClass('d-none');
        }, function (message, xhr) {
            if (xhr.status === 404) {
                $('#run-detail [data-record-missing]').removeClass('d-none');
            } else {
                Utils.toast(message, 'danger');
            }
        });
    },

    render: function () {
        const run = RunDetailController.run;

        $('#runDetailMachine').text(run.machine_name);
        $('#runDetailProduct').text(run.product_name);
        $('#runDetailRecipe').text(run.recipe_name);
        $('#runDetailUser').text(run.user_name);
        $('#run-detail [data-unit]').text(run.product_unit);

        // Every field is saved as its default as well, because Cancel resets the form to the defaults.
        Utils.setSaved('#runDetailWarmup', Utils.toInputValue(run.warmup_started_at));
        Utils.setSaved('#runDetailStart', Utils.toInputValue(run.started_at));
        Utils.setSaved('#runDetailStable', Utils.toInputValue(run.stable_at));
        Utils.setSaved('#runDetailEnd', Utils.toInputValue(run.ended_at));
        Utils.setSaved('#runDetailOutputKg', Number(run.quantity_produced));
        Utils.setSaved('#runDetailScrapKg', Number(run.scrap_kg));
        Utils.setSaved('#runDetailNetWeight', run.net_weight_per_unit_kg === null ? '' : Number(run.net_weight_per_unit_kg));
        Utils.setSaved('#runDetailGrossWeight', run.gross_weight_per_unit_kg === null ? '' : Number(run.gross_weight_per_unit_kg));
        Utils.setSaved('#runDetailNotes', run.notes === null ? '' : run.notes);

        // The fields below are created, so their saved value is simply written into the HTML (value="").
        $('#runDetailParameters').html(run.parameter_values.map(function (parameter) {
            return '<div class="col-sm-4">'
                + '<label class="form-label" for="runDetailParam' + Number(parameter.id) + '">' + Utils.escape(parameter.parameter_name) + ' (' + Utils.escape(parameter.parameter_unit) + ')</label>'
                + '<input class="form-control" id="runDetailParam' + Number(parameter.id) + '" name="parameter_' + Number(parameter.id) + '" type="number" step="0.001" value="' + Number(parameter.value) + '" data-value-id="' + Number(parameter.id) + '">'
                + '</div>';
        }).join(''));
        Validation.addRules('#runDetailParameters [data-value-id]', Validation.RULES.parameterValue);

        $('#runDetailMaterialsBody').html(run.material_usages.map(function (usage) {
            return '<tr>'
                + '<td class="ps-3"><label for="runDetailMaterial' + Number(usage.id) + '">' + Utils.escape(usage.material_name) + '</label></td>'
                + '<td class="text-end pe-3"><div class="input-group input-group-sm ms-auto pt-amount">'
                + '<input class="form-control text-end" id="runDetailMaterial' + Number(usage.id) + '" name="usage_' + Number(usage.id) + '" type="number" step="0.001" value="' + Number(usage.quantity_kg) + '" data-usage-id="' + Number(usage.id) + '">'
                + '<span class="input-group-text">kg</span></div></td>'
                + '</tr>';
        }).join(''));
        Validation.addRules('#runDetailMaterialsBody [data-usage-id]', Validation.RULES.materialUsage);

        // The backend answers 403 to anybody else; the buttons are just not offered to them.
        const me = Auth.getUser();
        const mayChange = Auth.isAdmin() || (me !== null && Number(me.id) === Number(run.user_id));
        $('#run-detail [data-owner-actions]').toggleClass('d-none', !mayChange);

        showCalculated($('#runDetailForm'));
    },

    /*
     * One Update is several requests: the run itself, and each parameter value and material amount that changed
     * (they have their own routes, and a material amount also moves the stock). The amounts go first because they
     * are the ones that can be refused (not enough stock); if one is, nothing after it is sent. Whatever happened,
     * the page is loaded again at the end, so it shows what is really saved.
     */
    update: function (form) {
        const run = RunDetailController.run;
        Utils.block();
        $('#runDetailError').addClass('d-none');

        const requests = [];
        $('#runDetailMaterialsBody [data-usage-id]').each(function () {
            const usage = run.material_usages.find(function (row) {
                return Number(row.id) === Number($(this).data('usage-id'));
            }, this);
            if (Number($(this).val()) !== Number(usage.quantity_kg)) {
                const body = { quantity_kg: Number($(this).val()) };
                requests.push(function (onSuccess, onError) {
                    ProductionRunService.updateMaterialUsage(usage.id, body, onSuccess, onError);
                });
            }
        });
        $('#runDetailParameters [data-value-id]').each(function () {
            const parameter = run.parameter_values.find(function (row) {
                return Number(row.id) === Number($(this).data('value-id'));
            }, this);
            if (Number($(this).val()) !== Number(parameter.value)) {
                const body = { value: Number($(this).val()) };
                requests.push(function (onSuccess, onError) {
                    ProductionRunService.updateParameterValue(parameter.id, body, onSuccess, onError);
                });
            }
        });
        // Every body is worked out now, from what the form holds at the click, not when its turn comes.
        const runBody = {
            warmup_started_at: form.warmup_started_at || null,
            started_at: form.started_at,
            stable_at: form.stable_at || null,
            ended_at: form.ended_at,
            quantity_produced: Number(form.quantity_produced),
            scrap_kg: Utils.numberOrNull(form.scrap_kg),
            net_weight_per_unit_kg: Utils.numberOrNull(form.net_weight_per_unit_kg),
            gross_weight_per_unit_kg: Utils.numberOrNull(form.gross_weight_per_unit_kg),
            notes: form.notes || null
        };
        requests.push(function (onSuccess, onError) {
            ProductionRunService.update(run.id, runBody, onSuccess, onError);
        });

        const finish = function (failureMessage) {
            Utils.unblock();
            if (failureMessage === null) {
                Utils.toast('Run updated.');
            } else {
                // The page is reloaded below, so it shows what was saved before the refusal.
                Utils.toast(failureMessage + ' Changes before this one may have been saved.', 'danger');
            }
            RunDetailController.load();
        };

        const sendNext = function (index) {
            if (index === requests.length) {
                finish(null);
                return;
            }
            requests[index](function () {
                sendNext(index + 1);
            }, finish);
        };
        sendNext(0);
    },

    remove: function () {
        const run = RunDetailController.run;

        Utils.confirm('Delete run #' + run.id + '? The materials it used go back to the stock. This cannot be undone.', function () {
            ProductionRunService.remove(run.id, function () {
                Utils.toast('Run deleted. Its materials are back in the stock.');
                location.hash = '#runs';
            });
        });
    }
};

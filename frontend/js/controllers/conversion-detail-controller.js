// One conversion: its values and the machine parameters. The conversion comes from the address:
// #conversion-detail?id=2. Machine, products and the user who logged it are locked; everything else can
// be corrected with Edit by the user who logged it, or by an admin.
const ConversionDetailController = {
    conversion: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        Validation.attach('#conversionDetailForm', Validation.RULES.conversionDetail, ConversionDetailController.update);

        $('#conversionDetailDelete').on('click', ConversionDetailController.remove);
    },

    // Runs on every visit.
    load: function () {
        // Shows the record or the "does not exist" box, depending on the id in the address, and locks the form.
        showRecordOrMissing('conversion-detail');
        lockEditForms($('#conversion-detail'));
        $('#conversionDetailError').addClass('d-none');

        const id = getRecordId();
        if (id === null) {
            return;
        }
        // The previous conversion must not be visible while this one is on its way.
        $('#conversion-detail [data-record-content]').addClass('d-none');

        ConversionRunService.getById(id, function (conversion) {
            ConversionDetailController.conversion = conversion;
            ConversionDetailController.render();
            $('#conversion-detail [data-record-content]').removeClass('d-none');
        }, function (message, xhr) {
            if (xhr.status === 404) {
                $('#conversion-detail [data-record-missing]').removeClass('d-none');
            } else {
                Utils.toast(message, 'danger');
            }
        });
    },

    render: function () {
        const conversion = ConversionDetailController.conversion;

        $('#conversionDetailMachine').text(conversion.machine_name);
        $('#conversionDetailInputProduct').text(conversion.input_product_name);
        $('#conversionDetailOutputProduct').text(conversion.output_product_name);
        $('#conversionDetailUser').text(conversion.user_name);

        // Every field is saved as its default as well, because Cancel resets the form to the defaults.
        Utils.setSaved('#conversionDetailStart', Utils.toInputValue(conversion.started_at));
        Utils.setSaved('#conversionDetailEnd', Utils.toInputValue(conversion.ended_at));
        Utils.setSaved('#conversionDetailInputKg', Number(conversion.input_kg));
        Utils.setSaved('#conversionDetailOutputKg', Number(conversion.output_kg));
        Utils.setSaved('#conversionDetailBags', Number(conversion.bag_count));
        Utils.setSaved('#conversionDetailNotes', conversion.notes === null ? '' : conversion.notes);

        // The fields below are created, so their saved value is simply written into the HTML (value="").
        $('#conversionDetailParameters').html(conversion.parameter_values.map(function (parameter) {
            return '<div class="col-sm-4">'
                + '<label class="form-label" for="conversionDetailParam' + Number(parameter.id) + '">' + Utils.escape(parameter.parameter_name) + ' (' + Utils.escape(parameter.parameter_unit) + ')</label>'
                + '<input class="form-control" id="conversionDetailParam' + Number(parameter.id) + '" name="parameter_' + Number(parameter.id) + '" type="number" step="0.001" value="' + Number(parameter.value) + '" data-value-id="' + Number(parameter.id) + '">'
                + '</div>';
        }).join(''));
        Validation.addRules('#conversionDetailParameters [data-value-id]', Validation.RULES.parameterValue);

        // The backend answers 403 to anybody else; the buttons are just not offered to them.
        const me = Auth.getUser();
        const mayChange = Auth.isAdmin() || (me !== null && Number(me.id) === Number(conversion.user_id));
        $('#conversion-detail [data-owner-actions]').toggleClass('d-none', !mayChange);

        showCalculated($('#conversionDetailForm'));
    },

    /*
     * One Update is several requests: the conversion itself, and each parameter value that changed (the values have
     * their own routes). The conversion goes first because its rules can refuse (e.g. more output than input);
     * if it is refused, no value is sent. Whatever happened, the page is loaded again at the end, so it shows
     * what is really saved.
     */
    update: function (form) {
        const conversion = ConversionDetailController.conversion;
        Utils.block();

        // Every body is worked out now, from what the form holds at the click, not when its turn comes.
        const conversionBody = {
            started_at: form.started_at,
            ended_at: form.ended_at,
            input_kg: Number(form.input_kg),
            output_kg: Number(form.output_kg),
            bag_count: Number(form.bag_count),
            notes: form.notes || null
        };
        const requests = [function (onSuccess, onError) {
            ConversionRunService.update(conversion.id, conversionBody, onSuccess, onError);
        }];
        $('#conversionDetailParameters [data-value-id]').each(function () {
            const parameter = conversion.parameter_values.find(function (row) {
                return Number(row.id) === Number($(this).data('value-id'));
            }, this);
            if (Number($(this).val()) !== Number(parameter.value)) {
                const body = { value: Number($(this).val()) };
                requests.push(function (onSuccess, onError) {
                    ConversionRunService.updateParameterValue(parameter.id, body, onSuccess, onError);
                });
            }
        });

        const finish = function (failureMessage) {
            Utils.unblock();
            if (failureMessage === null) {
                Utils.toast('Conversion updated.');
            } else {
                // The page is reloaded below, so it shows what was saved before the refusal.
                Utils.toast(failureMessage + ' Changes before this one may have been saved.', 'danger');
            }
            ConversionDetailController.load();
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
        const conversion = ConversionDetailController.conversion;

        // No stock moves for a conversion (the factory does not track film or bag stock).
        Utils.confirm('Delete conversion #' + conversion.id + '? This cannot be undone.', function () {
            ConversionRunService.remove(conversion.id, function () {
                Utils.toast('Conversion deleted.');
                location.hash = '#conversions';
            });
        });
    }
};

// Log a conversion: film (input product) made into bags (output product) on a bag machine.
// Choosing the machine decides which products and which parameters the form offers.
const ConversionNewController = {
    // All products, for their names: a machine's links carry the product id only for the role.
    products: [],

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#conversionNewForm'), ConversionNewController.save);

        $('#conversionNewMachine').on('change', ConversionNewController.machineChosen);
    },

    // Runs on every visit: an empty form with fresh choices.
    load: function () {
        resetForm($('#conversionNewForm'));
        // "Logged by <name>": showUser() ran when the address changed, but this view was loaded later.
        showUser();
        $('#conversionNewError').addClass('d-none');
        $('#conversionNewForm button[type="submit"]').prop('disabled', false);
        ConversionNewController.clearMachineChoices();

        RestClient.get('products', function (products) {
            ConversionNewController.products = products;

            RestClient.get('machines', function (machines) {
                // Only active bag machines can log a conversion (the backend refuses anything else).
                const options = machines
                    .filter(function (machine) {
                        return machine.machine_type === 'conversion' && Number(machine.is_active) === 1;
                    })
                    .map(function (machine) {
                        return '<option value="' + Number(machine.id) + '">' + Utils.escape(machine.name) + '</option>';
                    });
                $('#conversionNewMachine').html('<option value="">Choose…</option>' + options.join(''));
            });
        });
    },

    clearMachineChoices: function () {
        $('#conversionNewInputProduct, #conversionNewOutputProduct').html('<option value="">Choose a machine first…</option>');
        $('#conversionNewParameters').html('<p class="text-muted mb-0">Choose a machine to see its parameters.</p>');
    },

    machineChosen: function () {
        const id = $('#conversionNewMachine').val();
        ConversionNewController.clearMachineChoices();
        if (id === '') {
            return;
        }

        RestClient.get('machines/' + id + '/products', function (links) {
            // The operator may have chosen another machine while this answer was on its way.
            if ($('#conversionNewMachine').val() !== id) {
                return;
            }
            // Film goes in (role input), bags come out (role output); active products only.
            const optionsFor = function (role) {
                const options = links
                    .filter(function (link) {
                        return link.role === role;
                    })
                    .map(function (link) {
                        return ConversionNewController.products.find(function (product) {
                            return Number(product.id) === Number(link.product_id);
                        });
                    })
                    .filter(function (product) {
                        return product && Number(product.is_active) === 1;
                    })
                    .map(function (product) {
                        return '<option value="' + Number(product.id) + '">' + Utils.escape(product.name) + '</option>';
                    });
                return options.length === 0
                    ? '<option value="">This machine has no active ' + role + ' product</option>'
                    : '<option value="">Choose…</option>' + options.join('');
            };
            $('#conversionNewInputProduct').html(optionsFor('input'));
            $('#conversionNewOutputProduct').html(optionsFor('output'));
        });

        RestClient.get('machines/' + id + '/parameters', function (parameters) {
            if ($('#conversionNewMachine').val() !== id) {
                return;
            }
            // Every active parameter needs a value (the backend insists), so every active one gets a field.
            const active = parameters.filter(function (parameter) {
                return Number(parameter.is_active) === 1;
            });
            if (active.length === 0) {
                $('#conversionNewParameters').html('<p class="text-muted mb-0">This machine has no parameters to fill in.</p>');
                return;
            }
            $('#conversionNewParameters').html(active.map(function (parameter) {
                return '<div class="col-sm-4">'
                    + '<label class="form-label" for="conversionNewParam' + Number(parameter.id) + '">' + Utils.escape(parameter.name) + ' (' + Utils.escape(parameter.unit) + ')</label>'
                    + '<input class="form-control" id="conversionNewParam' + Number(parameter.id) + '" type="number" min="0" step="0.001" required data-parameter-id="' + Number(parameter.id) + '">'
                    + '<div class="invalid-feedback">Enter the value.</div>'
                    + '</div>';
            }).join(''));
        });
    },

    save: function () {
        const button = $('#conversionNewForm button[type="submit"]');
        button.prop('disabled', true);
        $('#conversionNewError').addClass('d-none');

        const conversion = {
            machine_id: Number($('#conversionNewMachine').val()),
            input_product_id: Number($('#conversionNewInputProduct').val()),
            output_product_id: Number($('#conversionNewOutputProduct').val()),
            started_at: $('#conversionNewStart').val(),
            ended_at: $('#conversionNewEnd').val(),
            input_kg: Number($('#conversionNewInputKg').val()),
            output_kg: Number($('#conversionNewOutputKg').val()),
            bag_count: Number($('#conversionNewBags').val()),
            notes: $('#conversionNewNotes').val() || null,
            parameter_values: $('#conversionNewParameters [data-parameter-id]').map(function () {
                return { machine_parameter_id: Number($(this).data('parameter-id')), value: Number($(this).val()) };
            }).get()
        };

        // The conversion and its values are saved together by the backend, or not at all.
        RestClient.post('conversion-runs', conversion, function () {
            button.prop('disabled', false);
            Utils.toast('Conversion saved.');
            location.hash = '#conversions';
        }, function (message) {
            button.prop('disabled', false);
            $('#conversionNewError').text(message).removeClass('d-none');
            $('html, body').scrollTop(0);
        });
    }
};

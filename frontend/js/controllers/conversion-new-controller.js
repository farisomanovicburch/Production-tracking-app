// Log a conversion: film (input product) made into bags (output product) on a bag machine.
// Choosing the machine decides which products and which parameters the form offers.
const ConversionNewController = {
    // All products, for their names: a machine's links carry the product id only for the role.
    products: [],

    // Runs once, when the view is created (see app.js).
    init: function () {
        Validation.attach('#conversionNewForm', Validation.RULES.conversionNew, ConversionNewController.save);

        $('#conversionNewMachine').on('change', ConversionNewController.machineChosen);
    },

    // Runs on every visit: an empty form with fresh choices.
    load: function () {
        Validation.reset('#conversionNewForm');
        showCalculated($('#conversionNewForm'));
        // "Logged by <name>": showUser() ran when the address changed, but this view was loaded later.
        showUser();
        $('#conversionNewError').addClass('d-none');
        ConversionNewController.clearMachineChoices();

        ProductService.getAll(function (products) {
            ConversionNewController.products = products;

            MachineService.getAll(function (machines) {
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

        MachineService.getProducts(id, function (links) {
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

        MachineService.getParameters(id, function (parameters) {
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
                    + '<input class="form-control" id="conversionNewParam' + Number(parameter.id) + '" name="parameter_' + Number(parameter.id) + '" type="number" step="0.001" data-parameter-id="' + Number(parameter.id) + '">'
                    + '</div>';
            }).join(''));
            Validation.addRules('#conversionNewParameters [data-parameter-id]', Validation.RULES.parameterValue);
        });
    },

    save: function (form) {
        Utils.block();
        $('#conversionNewError').addClass('d-none');

        const conversion = {
            machine_id: Number(form.machine_id),
            input_product_id: Number(form.input_product_id),
            output_product_id: Number(form.output_product_id),
            started_at: form.started_at,
            ended_at: form.ended_at,
            input_kg: Number(form.input_kg),
            output_kg: Number(form.output_kg),
            bag_count: Number(form.bag_count),
            notes: form.notes || null,
            parameter_values: $('#conversionNewParameters [data-parameter-id]').map(function () {
                return { machine_parameter_id: Number($(this).data('parameter-id')), value: Number($(this).val()) };
            }).get()
        };

        // The conversion and its values are saved together by the backend, or not at all.
        ConversionRunService.create(conversion, function () {
            Utils.unblock();
            Utils.toast('Conversion saved.');
            location.hash = '#conversions';
        }, function (message) {
            Utils.unblock();
            $('#conversionNewError').text(message).removeClass('d-none');
            $('html, body').scrollTop(0);
        });
    }
};

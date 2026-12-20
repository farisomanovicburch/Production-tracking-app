// The New run wizard. Everything the operator can choose comes from the API, and each choice narrows the
// next one: machine -> its products and parameters; product -> the recipes linked to it; recipe -> its materials.
// The backend checks the same rules again when the run is saved.
const RunNewController = {
    // All products (for their unit) and every usable recipe with the products it is linked to.
    products: [],
    recipes: [],

    // Runs once, when the view is created (see app.js).
    init: function () {
        const form = $('#runNewForm');

        // The Save button only exists on the last step. Enter on an earlier step means "Next", not "save".
        form.on('submit', function (event) {
            event.preventDefault();
            const last = form.find('[data-wizard-step]').length - 1;
            if ((form.data('step') || 0) < last) {
                form.find('[data-wizard-next]').trigger('click');
            } else if (validateForm(form)) {
                RunNewController.save();
            }
        });

        $('#runNewMachine').on('change', RunNewController.machineChosen);
        $('#runNewProduct').on('change', RunNewController.productChosen);
        $('#runNewRecipe').on('change', RunNewController.recipeChosen);
    },

    // Runs on every visit: an empty wizard on its first step, with fresh choices.
    load: function () {
        const form = $('#runNewForm');
        resetForm(form);
        showWizardStep(form, 0);
        // "Logged by <name>": showUser() ran when the address changed, but this view was loaded later.
        showUser();
        $('#runNewError').addClass('d-none');
        form.find('[data-wizard-submit]').prop('disabled', false);
        RunNewController.clearProducts();

        // The products come first: choosing a machine needs them to show a product's name and unit.
        RestClient.get('products', function (products) {
            RunNewController.products = products;

            RestClient.get('machines', function (machines) {
                // Only active extruders can log a run (the backend refuses anything else).
                const options = machines
                    .filter(function (machine) {
                        return machine.machine_type === 'extrusion' && Number(machine.is_active) === 1;
                    })
                    .map(function (machine) {
                        return '<option value="' + Number(machine.id) + '">' + Utils.escape(machine.name) + '</option>';
                    });
                $('#runNewMachine').html('<option value="">Choose…</option>' + options.join(''));
            });
        });
        RunNewController.loadRecipes();
    },

    // A recipe can be used only when it is active and complete (100 %), and only for the products it is linked
    // to. The links come one request per recipe, so they are fetched once per visit, not on every click.
    loadRecipes: function () {
        RunNewController.recipes = [];
        RestClient.get('recipes', function (recipes) {
            const usable = recipes.filter(function (recipe) {
                return Number(recipe.is_active) === 1 && Number(recipe.is_complete) === 1;
            });
            let waiting = usable.length;

            usable.forEach(function (recipe) {
                RestClient.get('recipes/' + recipe.id + '/products', function (links) {
                    RunNewController.recipes.push({ id: recipe.id, name: recipe.name, links: links });
                    waiting--;
                    // The operator may have chosen a product while the links were still on their way.
                    if (waiting === 0 && $('#runNewProduct').val() && $('#runNewRecipe').val() === '') {
                        RunNewController.productChosen();
                    }
                });
            });
        });
    },

    // ---------- machine ----------

    clearProducts: function () {
        $('#runNewProduct').html('<option value="">Choose a machine first…</option>');
        $('#runNewParameters').html('<p class="text-muted mb-0">Choose a machine to see its parameters.</p>');
        RunNewController.clearRecipes();
    },

    machineChosen: function () {
        const id = $('#runNewMachine').val();
        RunNewController.clearProducts();
        if (id === '') {
            return;
        }

        RestClient.get('machines/' + id + '/products', function (links) {
            if ($('#runNewMachine').val() !== id) {
                return;
            }
            // A machine's products with role "output" are what it makes; active ones only.
            const options = links
                .filter(function (link) {
                    return link.role === 'output';
                })
                .map(function (link) {
                    return RunNewController.products.find(function (product) {
                        return Number(product.id) === Number(link.product_id);
                    });
                })
                .filter(function (product) {
                    return product && Number(product.is_active) === 1;
                })
                .map(function (product) {
                    return '<option value="' + Number(product.id) + '" data-unit="' + Utils.escape(product.unit) + '">' + Utils.escape(product.name) + '</option>';
                });

            $('#runNewProduct').html(options.length === 0
                ? '<option value="">This machine makes no active product</option>'
                : '<option value="">Choose…</option>' + options.join(''));
        });

        RestClient.get('machines/' + id + '/parameters', function (parameters) {
            if ($('#runNewMachine').val() !== id) {
                return;
            }
            // Every active parameter needs a value (the backend insists), so every active one gets a field.
            const active = parameters.filter(function (parameter) {
                return Number(parameter.is_active) === 1;
            });
            if (active.length === 0) {
                $('#runNewParameters').html('<p class="text-muted mb-0">This machine has no parameters to fill in.</p>');
                return;
            }
            $('#runNewParameters').html(active.map(function (parameter) {
                return '<div class="col-sm-4">'
                    + '<label class="form-label" for="runNewParam' + Number(parameter.id) + '">' + Utils.escape(parameter.name) + ' (' + Utils.escape(parameter.unit) + ')</label>'
                    + '<input class="form-control" id="runNewParam' + Number(parameter.id) + '" type="number" step="0.001" required data-parameter-id="' + Number(parameter.id) + '">'
                    + '<div class="invalid-feedback">Enter the value.</div>'
                    + '</div>';
            }).join(''));
        });
    },

    // ---------- product and recipe ----------

    clearRecipes: function () {
        $('#runNewRecipe').html('<option value="">Choose a product first…</option>');
        RunNewController.clearMaterials();
    },

    productChosen: function () {
        const productId = $('#runNewProduct').val();
        RunNewController.clearRecipes();
        if (productId === '') {
            return;
        }

        const usable = RunNewController.recipes.filter(function (recipe) {
            return recipe.links.some(function (link) {
                return Number(link.product_id) === Number(productId);
            });
        });
        if (usable.length === 0) {
            $('#runNewRecipe').html('<option value="">No complete recipe for this product</option>');
            return;
        }

        // The product's default recipe is preselected: that is what the default means.
        const isDefault = function (recipe) {
            return recipe.links.some(function (link) {
                return Number(link.product_id) === Number(productId) && Number(link.is_default) === 1;
            });
        };
        $('#runNewRecipe').html('<option value="">Choose…</option>' + usable.map(function (recipe) {
            return '<option value="' + Number(recipe.id) + '"' + (isDefault(recipe) ? ' selected' : '') + '>' + Utils.escape(recipe.name) + '</option>';
        }).join(''));
        if ($('#runNewRecipe').val() !== '') {
            RunNewController.recipeChosen();
        }
    },

    // ---------- recipe -> materials ----------

    clearMaterials: function () {
        $('#runNewMaterialsBody').html('<tr><td colspan="3" class="text-muted">Choose a recipe to see its materials.</td></tr>');
    },

    recipeChosen: function () {
        const id = $('#runNewRecipe').val();
        RunNewController.clearMaterials();
        if (id === '') {
            return;
        }

        RestClient.get('recipes/' + id + '/items', function (items) {
            if ($('#runNewRecipe').val() !== id) {
                return;
            }
            // An amount left empty means "not used": only the materials that were really used are sent.
            $('#runNewMaterialsBody').html(items.map(function (item) {
                return '<tr>'
                    + '<td><label for="runNewMaterial' + Number(item.material_id) + '">' + Utils.escape(item.material_name) + '</label></td>'
                    + '<td class="text-end">' + Number(item.percentage) + ' %</td>'
                    + '<td class="text-end"><input class="form-control form-control-sm text-end ms-auto pt-amount" id="runNewMaterial' + Number(item.material_id) + '" type="number" min="0.001" step="0.001" data-share="' + Number(item.percentage) + '" data-material-id="' + Number(item.material_id) + '"></td>'
                    + '</tr>';
            }).join(''));
            // The batch total may have been typed before the recipe was chosen: calculate the amounts now.
            $('#runNewBatchTotal').trigger('input');
        });
    },

    // ---------- save ----------

    save: function () {
        const button = $('#runNewForm [data-wizard-submit]');
        button.prop('disabled', true);
        $('#runNewError').addClass('d-none');

        const run = {
            machine_id: Number($('#runNewMachine').val()),
            product_id: Number($('#runNewProduct').val()),
            recipe_id: Number($('#runNewRecipe').val()),
            warmup_started_at: $('#runNewWarmup').val() || null,
            started_at: $('#runNewStart').val(),
            stable_at: $('#runNewStable').val() || null,
            ended_at: $('#runNewEnd').val(),
            quantity_produced: Number($('#runNewOutputKg').val()),
            scrap_kg: Utils.numberOrNull($('#runNewScrapKg').val()),
            net_weight_per_unit_kg: Utils.numberOrNull($('#runNewNetWeight').val()),
            gross_weight_per_unit_kg: Utils.numberOrNull($('#runNewGrossWeight').val()),
            notes: $('#runNewNotes').val() || null,
            parameter_values: $('#runNewParameters [data-parameter-id]').map(function () {
                return { machine_parameter_id: Number($(this).data('parameter-id')), value: Number($(this).val()) };
            }).get(),
            material_usages: $('#runNewMaterialsBody [data-material-id]').filter(function () {
                return $(this).val() !== '';
            }).map(function () {
                return { material_id: Number($(this).data('material-id')), quantity_kg: Number($(this).val()) };
            }).get()
        };

        // The run, its values and its usages are saved together by the backend, or not at all.
        RestClient.post('production-runs', run, function () {
            button.prop('disabled', false);
            Utils.toast('Run saved.');
            location.hash = '#runs';
        }, function (message) {
            button.prop('disabled', false);
            $('#runNewError').text(message).removeClass('d-none');
            $('html, body').scrollTop(0);
        });
    }
};

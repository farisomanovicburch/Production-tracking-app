// The New run wizard. Everything the operator can choose comes from the API, and each choice narrows the
// next one: machine -> its products and parameters; product -> the recipes linked to it; recipe -> its materials.
// The backend checks the same rules again when the run is saved.
const RunNewController = {
    // All products (for their unit) and every usable recipe with the products it is linked to.
    products: [],
    recipes: [],

    // Runs once, when the view is created (see app.js).
    init: function () {
        // Runs when the visible step is valid. The Save button only exists on the last step: Enter on an earlier step
        // means "Next", not "save". Save checks every step again, because a machine's parameters can arrive after the
        // operator has already left their step.
        Validation.attach('#runNewForm', Validation.RULES.runNew, function (values) {
            const form = $('#runNewForm');
            if (!isLastWizardStep(form)) {
                form.find('[data-wizard-next]').trigger('click');
            } else if (checkWizard(form)) {
                RunNewController.save(values);
            }
        });

        $('#runNewMachine').on('change', RunNewController.machineChosen);
        $('#runNewProduct').on('change', RunNewController.productChosen);
        $('#runNewRecipe').on('change', RunNewController.recipeChosen);
    },

    // Runs on every visit: an empty wizard on its first step, with fresh choices.
    load: function () {
        const form = $('#runNewForm');
        Validation.reset(form);
        showCalculated(form);
        showWizardStep(form, 0);
        // "Logged by <name>": showUser() ran when the address changed, but this view was loaded later.
        showUser();
        $('#runNewError').addClass('d-none');
        RunNewController.clearProducts();

        // The products come first: choosing a machine needs them to show a product's name and unit.
        ProductService.getAll(function (products) {
            RunNewController.products = products;

            MachineService.getAll(function (machines) {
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
        RecipeService.getAll(function (recipes) {
            const usable = recipes.filter(function (recipe) {
                return Number(recipe.is_active) === 1 && Number(recipe.is_complete) === 1;
            });
            let waiting = usable.length;

            usable.forEach(function (recipe) {
                RecipeService.getProducts(recipe.id, function (links) {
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

        MachineService.getProducts(id, function (links) {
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

        MachineService.getParameters(id, function (parameters) {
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
                    + '<input class="form-control" id="runNewParam' + Number(parameter.id) + '" name="parameter_' + Number(parameter.id) + '" type="number" step="0.001" data-parameter-id="' + Number(parameter.id) + '">'
                    + '</div>';
            }).join(''));
            Validation.addRules('#runNewParameters [data-parameter-id]', Validation.RULES.parameterValue);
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

        RecipeService.getItems(id, function (items) {
            if ($('#runNewRecipe').val() !== id) {
                return;
            }
            // An amount left empty means "not used": only the materials that were really used are sent.
            $('#runNewMaterialsBody').html(items.map(function (item) {
                return '<tr>'
                    + '<td><label for="runNewMaterial' + Number(item.material_id) + '">' + Utils.escape(item.material_name) + '</label></td>'
                    + '<td class="text-end">' + Number(item.percentage) + ' %</td>'
                    + '<td class="text-end"><input class="form-control form-control-sm text-end ms-auto pt-amount" id="runNewMaterial' + Number(item.material_id) + '" name="material_' + Number(item.material_id) + '" type="number" step="0.001" data-share="' + Number(item.percentage) + '" data-material-id="' + Number(item.material_id) + '"></td>'
                    + '</tr>';
            }).join(''));
            Validation.addRules('#runNewMaterialsBody [data-material-id]', Validation.RULES.materialUsed);
            // The batch total may have been typed before the recipe was chosen: calculate the amounts now.
            $('#runNewBatchTotal').trigger('input');
        });
    },

    // ---------- save ----------

    save: function (form) {
        Utils.block();
        $('#runNewError').addClass('d-none');

        const run = {
            machine_id: Number(form.machine_id),
            product_id: Number(form.product_id),
            recipe_id: Number(form.recipe_id),
            warmup_started_at: form.warmup_started_at || null,
            started_at: form.started_at,
            stable_at: form.stable_at || null,
            ended_at: form.ended_at,
            quantity_produced: Number(form.quantity_produced),
            scrap_kg: Utils.numberOrNull(form.scrap_kg),
            net_weight_per_unit_kg: Utils.numberOrNull(form.net_weight_per_unit_kg),
            gross_weight_per_unit_kg: Utils.numberOrNull(form.gross_weight_per_unit_kg),
            notes: form.notes || null,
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
        ProductionRunService.create(run, function () {
            Utils.unblock();
            Utils.toast('Run saved.');
            location.hash = '#runs';
        }, function (message) {
            Utils.unblock();
            $('#runNewError').text(message).removeClass('d-none');
            $('html, body').scrollTop(0);
        });
    }
};

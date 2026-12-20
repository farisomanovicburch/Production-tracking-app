// The setup page of one recipe: its materials with their shares, and the products it is linked to.
// The recipe comes from the address: #recipe-setup?id=2
const RecipeSetupController = {
    recipe: null,
    items: [],
    // Every material, for the dialog that edits a share: it must show the current one even if it was deactivated.
    materials: [],
    // The id of the item the dialog edits.
    editingItemId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#recipeItemAddForm'), RecipeSetupController.addItem);
        bindValidatedForm($('#recipeItemModal form'), RecipeSetupController.saveItem);
        bindValidatedForm($('#recipeProductAddForm'), RecipeSetupController.addProduct);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#recipeItemModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            RecipeSetupController.editingItemId = id;
            $('#recipeItemError').addClass('d-none');
            RecipeSetupController.fillItemForm(RecipeSetupController.findItem(id));
        });

        $('#recipeItemsBody').on('click', '.btn-remove', function () {
            RecipeSetupController.removeItem($(this).data('id'));
        });
        $('#recipeProductsBody').on('click', '.btn-remove', function () {
            RecipeSetupController.removeProduct($(this).data('id'), $(this).data('name'));
        });
        $('#recipeProductsBody').on('click', '.btn-default', function () {
            RecipeSetupController.makeDefault($(this).data('id'), $(this).data('name'));
        });
    },

    // Runs on every visit.
    load: function () {
        // Shows the record or the "does not exist" box, depending on the id in the address.
        showRecordOrMissing('recipe-setup');
        const id = getRecordId();
        if (id === null) {
            return;
        }

        $('#recipeItemsBody').html('<tr><td colspan="3" class="ps-3 text-muted">Loading…</td></tr>');
        $('#recipeProductsBody').html('<tr><td colspan="3" class="ps-3 text-muted">Loading…</td></tr>');

        RestClient.get('recipes/' + id, function (recipe) {
            RecipeSetupController.recipe = recipe;
            RecipeSetupController.renderHeader();
            RecipeSetupController.loadMaterialChoices();
            RecipeSetupController.loadProductChoices();
            RecipeSetupController.loadItems();
            RecipeSetupController.loadProducts();
        }, function (message, xhr) {
            if (xhr.status === 404) {
                $('#recipe-setup [data-record-missing]').removeClass('d-none');
                $('#recipe-setup [data-record-content]').addClass('d-none');
            } else {
                Utils.toast(message, 'danger');
            }
        });
    },

    // The name, and the total of the shares under the table. Called again after every change of a
    // share, because the total is worked out by the backend (total_percentage, is_complete).
    renderHeader: function () {
        const recipe = RecipeSetupController.recipe;

        $('#setupRecipeName').text(recipe.name);
        $('#setupRecipeInactive').toggleClass('d-none', Number(recipe.is_active) === 1);
        $('#recipeTotal').text(Number(recipe.total_percentage) + ' %');

        const complete = Number(recipe.is_complete) === 1;
        $('#recipeComplete')
            .text(complete ? 'Complete' : 'Incomplete')
            .attr('class', 'badge ' + (complete ? 'text-bg-success' : 'text-bg-warning'));
    },

    reloadRecipe: function () {
        RestClient.get('recipes/' + RecipeSetupController.recipe.id, function (recipe) {
            RecipeSetupController.recipe = recipe;
            RecipeSetupController.renderHeader();
        });
    },

    // ---------- Materials ----------

    // New items list only active materials; the edit dialog lists all of them.
    loadMaterialChoices: function () {
        RestClient.get('materials', function (materials) {
            RecipeSetupController.materials = materials;

            const options = materials
                .filter(function (material) {
                    return Number(material.is_active) === 1;
                })
                .map(function (material) {
                    return '<option value="' + Number(material.id) + '">' + Utils.escape(material.name) + '</option>';
                });
            $('#recipeItemMaterial').html('<option value="">Material…</option>' + options.join(''));
        });
    },

    loadItems: function () {
        RestClient.get('recipes/' + RecipeSetupController.recipe.id + '/items', function (items) {
            RecipeSetupController.items = items;
            RecipeSetupController.renderItems();
        });
    },

    findItem: function (id) {
        return RecipeSetupController.items.find(function (item) {
            return Number(item.id) === Number(id);
        });
    },

    renderItems: function () {
        if (RecipeSetupController.items.length === 0) {
            $('#recipeItemsBody').html('<tr><td colspan="3" class="ps-3 text-muted">No materials yet.</td></tr>');
            return;
        }

        $('#recipeItemsBody').html(RecipeSetupController.items.map(function (item) {
            return '<tr>'
                + '<td class="ps-3">' + Utils.escape(item.material_name) + '</td>'
                + '<td class="text-end text-nowrap">' + Number(item.percentage) + ' %</td>'
                + '<td class="text-end pe-3 text-nowrap">'
                + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#recipeItemModal" data-modal-mode="edit" data-modal-title="Edit share" data-id="' + Number(item.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button> '
                + '<button type="button" class="btn btn-sm btn-outline-danger btn-remove" data-id="' + Number(item.id) + '" aria-label="Remove"><i class="fa-solid fa-xmark"></i></button>'
                + '</td>'
                + '</tr>';
        }).join(''));
    },

    // Items and total change together, so every change reloads both.
    reloadItems: function () {
        RecipeSetupController.loadItems();
        RecipeSetupController.reloadRecipe();
    },

    addItem: function () {
        const button = $('#recipeItemAddForm button[type="submit"]');
        button.prop('disabled', true);

        RestClient.post('recipes/' + RecipeSetupController.recipe.id + '/items', {
            material_id: Number($('#recipeItemMaterial').val()),
            percentage: Number($('#recipeItemShare').val())
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Material added.');
            resetForm($('#recipeItemAddForm'));
            RecipeSetupController.reloadItems();
        }, function (message) {
            button.prop('disabled', false);
            // Typically "would add up to more than 100 %" or "already in the recipe".
            Utils.toast(message, 'danger');
        });
    },

    fillItemForm: function (item) {
        const options = RecipeSetupController.materials.map(function (material) {
            const inactive = Number(material.is_active) === 1 ? '' : ' (inactive)';
            return '<option value="' + Number(material.id) + '">' + Utils.escape(material.name + inactive) + '</option>';
        });
        $('#recipeItemEditMaterial').html(options.join('')).val(item.material_id);
        $('#recipeItemEditShare').val(Number(item.percentage));
    },

    saveItem: function () {
        const button = $('#recipeItemModal button[type="submit"]');
        button.prop('disabled', true);

        RestClient.put('recipe-items/' + RecipeSetupController.editingItemId, {
            material_id: Number($('#recipeItemEditMaterial').val()),
            percentage: Number($('#recipeItemEditShare').val())
        }, function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#recipeItemModal')[0]).hide();
            Utils.toast('Share saved.');
            RecipeSetupController.reloadItems();
        }, function (message) {
            button.prop('disabled', false);
            $('#recipeItemError').text(message).removeClass('d-none');
        });
    },

    removeItem: function (id) {
        const item = RecipeSetupController.findItem(id);

        Utils.confirm('Remove "' + item.material_name + '" from this recipe?', function () {
            RestClient.delete('recipe-items/' + id, function () {
                Utils.toast('Material removed.');
                RecipeSetupController.reloadItems();
            });
        }, 'Remove');
    },

    // ---------- Products ----------

    // New links list only active products; products that are switched off stay in the table below.
    loadProductChoices: function () {
        RestClient.get('products', function (products) {
            const options = products
                .filter(function (product) {
                    return Number(product.is_active) === 1;
                })
                .map(function (product) {
                    return '<option value="' + Number(product.id) + '">' + Utils.escape(product.name) + '</option>';
                });
            $('#recipeProductProduct').html('<option value="">Product…</option>' + options.join(''));
        });
    },

    loadProducts: function () {
        RestClient.get('recipes/' + RecipeSetupController.recipe.id + '/products', function (links) {
            if (links.length === 0) {
                $('#recipeProductsBody').html('<tr><td colspan="3" class="ps-3 text-muted">No products linked yet.</td></tr>');
                return;
            }

            $('#recipeProductsBody').html(links.map(function (link) {
                const name = Utils.escape(link.product_name);
                const defaultCell = Number(link.is_default) === 1
                    ? '<span class="badge text-bg-primary">Default</span>'
                    : '<button type="button" class="btn btn-sm btn-outline-secondary text-nowrap btn-default" data-id="' + Number(link.id) + '" data-name="' + name + '">Make default</button>';

                return '<tr>'
                    + '<td class="ps-3">' + name + '</td>'
                    + '<td>' + defaultCell + '</td>'
                    + '<td class="text-end pe-3"><button type="button" class="btn btn-sm btn-outline-danger btn-remove" data-id="' + Number(link.id) + '" data-name="' + name + '" aria-label="Remove"><i class="fa-solid fa-xmark"></i></button></td>'
                    + '</tr>';
            }).join(''));
        });
    },

    addProduct: function () {
        const button = $('#recipeProductAddForm button[type="submit"]');
        button.prop('disabled', true);

        RestClient.post('recipes/' + RecipeSetupController.recipe.id + '/products', {
            product_id: Number($('#recipeProductProduct').val()),
            is_default: $('#recipeProductDefault').is(':checked')
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Product added.');
            resetForm($('#recipeProductAddForm'));
            RecipeSetupController.loadProducts();
        }, function (message) {
            button.prop('disabled', false);
            Utils.toast(message, 'danger');
        });
    },

    // A product has one default recipe: the backend unsets the old one in the same transaction.
    makeDefault: function (id, name) {
        RestClient.put('recipe-products/' + id, { is_default: true }, function () {
            Utils.toast('This is now the default recipe for ' + name + '.');
            RecipeSetupController.loadProducts();
        });
    },

    removeProduct: function (id, name) {
        Utils.confirm('Remove "' + name + '" from this recipe?', function () {
            RestClient.delete('recipe-products/' + id, function () {
                Utils.toast('Product removed.');
                RecipeSetupController.loadProducts();
            });
        }, 'Remove');
    }
};

// The setup page of one recipe: its materials with their shares, and the products it is linked to.
// The recipe comes from the address: #recipe-setup?id=2
const RecipeSetupPage = {
    recipe: null,
    items: [],
    // Every material, for the dialog that edits a share: it must show the current one even if it was deactivated.
    materials: [],
    // The id of the item the dialog edits.
    editingItemId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#recipeItemAddForm'), RecipeSetupPage.addItem);
        bindValidatedForm($('#recipeItemModal form'), RecipeSetupPage.saveItem);
        bindValidatedForm($('#recipeProductAddForm'), RecipeSetupPage.addProduct);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#recipeItemModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            RecipeSetupPage.editingItemId = id;
            $('#recipeItemError').addClass('d-none');
            RecipeSetupPage.fillItemForm(RecipeSetupPage.findItem(id));
        });

        $('#recipeItemsBody').on('click', '.btn-remove', function () {
            RecipeSetupPage.removeItem($(this).data('id'));
        });
        $('#recipeProductsBody').on('click', '.btn-remove', function () {
            RecipeSetupPage.removeProduct($(this).data('id'), $(this).data('name'));
        });
        $('#recipeProductsBody').on('click', '.btn-default', function () {
            RecipeSetupPage.makeDefault($(this).data('id'), $(this).data('name'));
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
            RecipeSetupPage.recipe = recipe;
            RecipeSetupPage.renderHeader();
            RecipeSetupPage.loadMaterialChoices();
            RecipeSetupPage.loadProductChoices();
            RecipeSetupPage.loadItems();
            RecipeSetupPage.loadProducts();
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
        const recipe = RecipeSetupPage.recipe;

        $('#setupRecipeName').text(recipe.name);
        $('#setupRecipeInactive').toggleClass('d-none', Number(recipe.is_active) === 1);
        $('#recipeTotal').text(Number(recipe.total_percentage) + ' %');

        const complete = Number(recipe.is_complete) === 1;
        $('#recipeComplete')
            .text(complete ? 'Complete' : 'Incomplete')
            .attr('class', 'badge ' + (complete ? 'text-bg-success' : 'text-bg-warning'));
    },

    reloadRecipe: function () {
        RestClient.get('recipes/' + RecipeSetupPage.recipe.id, function (recipe) {
            RecipeSetupPage.recipe = recipe;
            RecipeSetupPage.renderHeader();
        });
    },

    // ---------- Materials ----------

    // New items list only active materials; the edit dialog lists all of them.
    loadMaterialChoices: function () {
        RestClient.get('materials', function (materials) {
            RecipeSetupPage.materials = materials;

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
        RestClient.get('recipes/' + RecipeSetupPage.recipe.id + '/items', function (items) {
            RecipeSetupPage.items = items;
            RecipeSetupPage.renderItems();
        });
    },

    findItem: function (id) {
        return RecipeSetupPage.items.find(function (item) {
            return Number(item.id) === Number(id);
        });
    },

    renderItems: function () {
        if (RecipeSetupPage.items.length === 0) {
            $('#recipeItemsBody').html('<tr><td colspan="3" class="ps-3 text-muted">No materials yet.</td></tr>');
            return;
        }

        $('#recipeItemsBody').html(RecipeSetupPage.items.map(function (item) {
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
        RecipeSetupPage.loadItems();
        RecipeSetupPage.reloadRecipe();
    },

    addItem: function () {
        const button = $('#recipeItemAddForm button[type="submit"]');
        button.prop('disabled', true);

        RestClient.post('recipes/' + RecipeSetupPage.recipe.id + '/items', {
            material_id: Number($('#recipeItemMaterial').val()),
            percentage: Number($('#recipeItemShare').val())
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Material added.');
            resetForm($('#recipeItemAddForm'));
            RecipeSetupPage.reloadItems();
        }, function (message) {
            button.prop('disabled', false);
            // Typically "would add up to more than 100 %" or "already in the recipe".
            Utils.toast(message, 'danger');
        });
    },

    fillItemForm: function (item) {
        const options = RecipeSetupPage.materials.map(function (material) {
            const inactive = Number(material.is_active) === 1 ? '' : ' (inactive)';
            return '<option value="' + Number(material.id) + '">' + Utils.escape(material.name + inactive) + '</option>';
        });
        $('#recipeItemEditMaterial').html(options.join('')).val(item.material_id);
        $('#recipeItemEditShare').val(Number(item.percentage));
    },

    saveItem: function () {
        const button = $('#recipeItemModal button[type="submit"]');
        button.prop('disabled', true);

        RestClient.put('recipe-items/' + RecipeSetupPage.editingItemId, {
            material_id: Number($('#recipeItemEditMaterial').val()),
            percentage: Number($('#recipeItemEditShare').val())
        }, function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#recipeItemModal')[0]).hide();
            Utils.toast('Share saved.');
            RecipeSetupPage.reloadItems();
        }, function (message) {
            button.prop('disabled', false);
            $('#recipeItemError').text(message).removeClass('d-none');
        });
    },

    removeItem: function (id) {
        const item = RecipeSetupPage.findItem(id);

        Utils.confirm('Remove "' + item.material_name + '" from this recipe?', function () {
            RestClient.delete('recipe-items/' + id, function () {
                Utils.toast('Material removed.');
                RecipeSetupPage.reloadItems();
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
        RestClient.get('recipes/' + RecipeSetupPage.recipe.id + '/products', function (links) {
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

        RestClient.post('recipes/' + RecipeSetupPage.recipe.id + '/products', {
            product_id: Number($('#recipeProductProduct').val()),
            is_default: $('#recipeProductDefault').is(':checked')
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Product added.');
            resetForm($('#recipeProductAddForm'));
            RecipeSetupPage.loadProducts();
        }, function (message) {
            button.prop('disabled', false);
            Utils.toast(message, 'danger');
        });
    },

    // A product has one default recipe: the backend unsets the old one in the same transaction.
    makeDefault: function (id, name) {
        RestClient.put('recipe-products/' + id, { is_default: true }, function () {
            Utils.toast('This is now the default recipe for ' + name + '.');
            RecipeSetupPage.loadProducts();
        });
    },

    removeProduct: function (id, name) {
        Utils.confirm('Remove "' + name + '" from this recipe?', function () {
            RestClient.delete('recipe-products/' + id, function () {
                Utils.toast('Product removed.');
                RecipeSetupPage.loadProducts();
            });
        }, 'Remove');
    }
};

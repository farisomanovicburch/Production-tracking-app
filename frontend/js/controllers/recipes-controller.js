// The recipes list, with the Add / Edit dialog and Delete. The materials and their shares
// are managed on the Setup page (recipe-setup-controller.js).
const RecipesController = {
    recipes: [],
    // The id of the recipe the dialog edits; null while it adds a new one.
    editingId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#recipeModal form'), RecipesController.save);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#recipeModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            RecipesController.editingId = id || null;
            $('#recipeError').addClass('d-none');
            if (id) {
                RecipesController.fillForm(RecipesController.find(id));
            }
        });

        $('#recipesBody').on('click', '.btn-delete', function () {
            RecipesController.remove($(this).data('id'));
        });
    },

    // Runs on every visit.
    load: function () {
        RestClient.get('recipes', function (recipes) {
            RecipesController.recipes = recipes;
            RecipesController.render();
        }, function (message) {
            $('#recipesBody').html('<tr><td colspan="4" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
        });
    },

    find: function (id) {
        return RecipesController.recipes.find(function (recipe) {
            return Number(recipe.id) === Number(id);
        });
    },

    render: function () {
        if (RecipesController.recipes.length === 0) {
            $('#recipesBody').html('<tr><td colspan="4" class="ps-3 text-muted">No recipes yet.</td></tr>');
            return;
        }

        $('#recipesBody').html(RecipesController.recipes.map(RecipesController.row).join(''));
    },

    row: function (recipe) {
        const status = Number(recipe.is_active) === 1
            ? '<span class="badge text-bg-success">Active</span>'
            : '<span class="badge text-bg-secondary">Inactive</span>';
        // The backend decides what "complete" means (is_complete); the badge sits next to the name
        // so it is visible on a phone, where the Status column is hidden.
        const incomplete = Number(recipe.is_complete) === 1
            ? ''
            : ' <span class="badge text-bg-warning">Incomplete: ' + Number(recipe.total_percentage) + ' %</span>';

        return '<tr>'
            + '<td class="ps-3">' + Utils.escape(recipe.name) + incomplete + '</td>'
            + '<td class="d-none d-sm-table-cell text-end">' + Number(recipe.item_count) + '</td>'
            + '<td class="d-none d-md-table-cell">' + status + '</td>'
            + '<td class="text-end pe-3 text-nowrap">'
            + '<a class="btn btn-sm btn-outline-primary" href="#recipe-setup?id=' + Number(recipe.id) + '"><i class="fa-solid fa-sliders"></i><span class="d-none d-lg-inline ms-1">Setup</span></a> '
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#recipeModal" data-modal-title="Edit recipe" data-modal-mode="edit" data-id="' + Number(recipe.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button> '
            + '<button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="' + Number(recipe.id) + '" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>'
            + '</td>'
            + '</tr>';
    },

    fillForm: function (recipe) {
        $('#recipeName').val(recipe.name);
        $('#recipeNotes').val(recipe.notes === null ? '' : recipe.notes);
        $('#recipeActive').prop('checked', Number(recipe.is_active) === 1);
    },

    save: function () {
        const button = $('#recipeModal button[type="submit"]');
        button.prop('disabled', true);

        const recipe = {
            name: $('#recipeName').val(),
            notes: $('#recipeNotes').val(),
            is_active: $('#recipeActive').is(':checked')
        };

        const saved = function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#recipeModal')[0]).hide();
            Utils.toast('Recipe saved.');
            RecipesController.load();
        };
        const failed = function (message) {
            button.prop('disabled', false);
            $('#recipeError').text(message).removeClass('d-none');
        };

        if (RecipesController.editingId !== null) {
            RestClient.put('recipes/' + RecipesController.editingId, recipe, saved, failed);
        } else {
            RestClient.post('recipes', recipe, saved, failed);
        }
    },

    remove: function (id) {
        const recipe = RecipesController.find(id);

        // The database deletes the recipe's materials and product links with it (ON DELETE CASCADE).
        Utils.confirm('Delete the recipe "' + recipe.name + '" together with its materials and product links? This cannot be undone.', function () {
            // A recipe that runs used answers 400 ("Deactivate it instead"); RestClient shows it as a toast.
            RestClient.delete('recipes/' + id, function () {
                Utils.toast('Recipe deleted.');
                RecipesController.load();
            });
        });
    }
};

// The products list, with the Add / Edit dialog and Delete.
const ProductsController = {
    products: [],
    // The id of the product the dialog edits; null while it adds a new one.
    editingId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#productModal form'), ProductsController.save);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#productModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            ProductsController.editingId = id || null;
            $('#productError').addClass('d-none');
            if (id) {
                ProductsController.fillForm(ProductsController.find(id));
            }
        });

        $('#productsBody').on('click', '.btn-delete', function () {
            ProductsController.remove($(this).data('id'));
        });
    },

    // Runs on every visit.
    load: function () {
        RestClient.get('products', function (products) {
            ProductsController.products = products;
            ProductsController.render();
        }, function (message) {
            $('#productsBody').html('<tr><td colspan="8" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
        });
    },

    find: function (id) {
        return ProductsController.products.find(function (product) {
            return Number(product.id) === Number(id);
        });
    },

    render: function () {
        if (ProductsController.products.length === 0) {
            $('#productsBody').html('<tr><td colspan="8" class="ps-3 text-muted">No products yet.</td></tr>');
            return;
        }

        $('#productsBody').html(ProductsController.products.map(ProductsController.row).join(''));
    },

    // A size that was never entered shows a dash; the API sends null for it.
    size: function (value, unit) {
        return value === null ? '—' : Number(value) + ' ' + unit;
    },

    row: function (product) {
        const status = Number(product.is_active) === 1
            ? '<span class="badge text-bg-success">Active</span>'
            : '<span class="badge text-bg-secondary">Inactive</span>';

        return '<tr>'
            + '<td class="ps-3 d-none d-sm-table-cell">' + Utils.escape(product.code) + '</td>'
            + '<td class="ps-3 ps-sm-2">' + Utils.escape(product.name) + '</td>'
            + '<td class="d-none d-md-table-cell text-end text-nowrap">' + ProductsController.size(product.width_mm, 'mm') + '</td>'
            + '<td class="d-none d-md-table-cell text-end text-nowrap">' + ProductsController.size(product.thickness_um, 'µm') + '</td>'
            + '<td class="d-none d-lg-table-cell text-end text-nowrap">' + ProductsController.size(product.length_m, 'm') + '</td>'
            + '<td class="d-none d-lg-table-cell">' + Utils.escape(product.unit) + '</td>'
            + '<td class="d-none d-lg-table-cell">' + status + '</td>'
            + '<td class="text-end pe-3 text-nowrap">'
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#productModal" data-modal-title="Edit product" data-modal-mode="edit" data-id="' + Number(product.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button> '
            + '<button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="' + Number(product.id) + '" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>'
            + '</td>'
            + '</tr>';
    },

    fillForm: function (product) {
        $('#productCode').val(product.code);
        $('#productName').val(product.name);
        // A size that is null leaves the field empty, not "null".
        $('#productWidth').val(product.width_mm === null ? '' : product.width_mm);
        $('#productThickness').val(product.thickness_um === null ? '' : product.thickness_um);
        $('#productLength').val(product.length_m === null ? '' : Number(product.length_m));
        $('#productUnit').val(product.unit);
        $('#productDescription').val(product.description === null ? '' : product.description);
        $('#productActive').prop('checked', Number(product.is_active) === 1);
    },

    save: function () {
        const button = $('#productModal button[type="submit"]');
        button.prop('disabled', true);

        const editing = ProductsController.editingId !== null;
        const product = {
            code: $('#productCode').val(),
            name: $('#productName').val(),
            width_mm: Utils.numberOrNull($('#productWidth').val()),
            thickness_um: Utils.numberOrNull($('#productThickness').val()),
            length_m: Utils.numberOrNull($('#productLength').val()),
            description: $('#productDescription').val(),
            is_active: $('#productActive').is(':checked')
        };
        // The unit is locked while editing: runs and conversions store their quantities in it.
        if (!editing) {
            product.unit = $('#productUnit').val();
        }

        const saved = function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#productModal')[0]).hide();
            Utils.toast('Product saved.');
            ProductsController.load();
        };
        const failed = function (message) {
            button.prop('disabled', false);
            $('#productError').text(message).removeClass('d-none');
        };

        if (editing) {
            RestClient.put('products/' + ProductsController.editingId, product, saved, failed);
        } else {
            RestClient.post('products', product, saved, failed);
        }
    },

    remove: function (id) {
        const product = ProductsController.find(id);

        Utils.confirm('Delete the product "' + product.name + '"? This cannot be undone.', function () {
            // A product that runs or conversions use answers 400; RestClient shows the message as a toast.
            RestClient.delete('products/' + id, function () {
                Utils.toast('Product deleted.');
                ProductsController.load();
            });
        });
    }
};

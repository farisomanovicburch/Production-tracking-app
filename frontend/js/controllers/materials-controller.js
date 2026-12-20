// The materials list, with the Add / Edit dialog, Delete and the delivery dialog.
const MaterialsController = {
    materials: [],
    // The id of the material the dialog edits; null while it adds a new one.
    editingId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#materialModal form'), MaterialsController.save);
        bindValidatedForm($('#deliveryModal form'), MaterialsController.addDelivery);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#materialModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            MaterialsController.editingId = id || null;
            $('#materialError').addClass('d-none');
            if (id) {
                MaterialsController.fillForm(MaterialsController.find(id));
            }
        });

        // The delivery dialog lists the active materials as they are right now.
        $(document).on('show.bs.modal', '#deliveryModal', function () {
            $('#deliveryError').addClass('d-none');
            const options = MaterialsController.materials
                .filter(function (material) {
                    return Number(material.is_active) === 1;
                })
                .map(function (material) {
                    return '<option value="' + Number(material.id) + '">' + Utils.escape(material.name) + '</option>';
                });
            $('#deliveryMaterial').html('<option value="">Choose…</option>' + options.join(''));
        });

        $('#materialsBody').on('click', '.btn-delete', function () {
            MaterialsController.remove($(this).data('id'));
        });
    },

    // Runs on every visit.
    load: function () {
        RestClient.get('materials', function (materials) {
            MaterialsController.materials = materials;
            MaterialsController.render();
        }, function (message) {
            $('#materialsBody').html('<tr><td colspan="6" class="ps-3 text-danger">' + Utils.escape(message) + '</td></tr>');
        });
    },

    find: function (id) {
        return MaterialsController.materials.find(function (material) {
            return Number(material.id) === Number(id);
        });
    },

    render: function () {
        if (MaterialsController.materials.length === 0) {
            $('#materialsBody').html('<tr><td colspan="6" class="ps-3 text-muted">No materials yet.</td></tr>');
            return;
        }

        $('#materialsBody').html(MaterialsController.materials.map(MaterialsController.row).join(''));
    },

    // The status comes from the backend (stock_status), so this page and the dashboard use one rule.
    statusBadge: function (status) {
        const badges = {
            ok: '<span class="badge text-bg-success">OK</span>',
            low: '<span class="badge text-bg-warning">Low</span>',
            out: '<span class="badge text-bg-danger">Out of stock</span>',
            none: '<span class="badge text-bg-light">No minimum</span>'
        };
        return badges[status] || '';
    },

    row: function (material) {
        const unit = Utils.escape(material.unit);
        const minimum = material.min_stock_qty === null
            ? '<td class="d-none d-md-table-cell text-end text-muted">none</td>'
            : '<td class="d-none d-md-table-cell text-end text-nowrap">' + Number(material.min_stock_qty) + ' ' + unit + '</td>';
        const inactive = Number(material.is_active) === 1 ? '' : ' <span class="badge text-bg-secondary">Inactive</span>';

        return '<tr>'
            + '<td class="ps-3">' + Utils.escape(material.name) + '</td>'
            + '<td class="d-none d-lg-table-cell">' + Utils.escape(material.supplier) + '</td>'
            + '<td class="text-end text-nowrap">' + Number(material.stock_qty) + ' ' + unit + '</td>'
            + minimum
            + '<td class="d-none d-sm-table-cell">' + MaterialsController.statusBadge(material.stock_status) + inactive + '</td>'
            + '<td class="text-end pe-3 text-nowrap">'
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#materialModal" data-modal-title="Edit material" data-modal-mode="edit" data-id="' + Number(material.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button> '
            + '<button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="' + Number(material.id) + '" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>'
            + '</td>'
            + '</tr>';
    },

    fillForm: function (material) {
        $('#materialName').val(material.name);
        $('#materialUnit').val(material.unit);
        $('#materialSupplier').val(material.supplier === null ? '' : material.supplier);
        $('#materialMinStock').val(material.min_stock_qty === null ? '' : Number(material.min_stock_qty));
        $('#materialActive').prop('checked', Number(material.is_active) === 1);
    },

    save: function () {
        const button = $('#materialModal button[type="submit"]');
        button.prop('disabled', true);

        const editing = MaterialsController.editingId !== null;
        const material = {
            name: $('#materialName').val(),
            supplier: $('#materialSupplier').val(),
            min_stock_qty: Utils.numberOrNull($('#materialMinStock').val()),
            is_active: $('#materialActive').is(':checked')
        };
        // The unit and the starting stock exist only when adding: after that the stock changes through
        // deliveries and runs (the backend ignores a stock sent with an update).
        if (!editing) {
            material.unit = $('#materialUnit').val();
            material.stock_qty = Utils.numberOrNull($('#materialStock').val());
        }

        const saved = function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#materialModal')[0]).hide();
            Utils.toast('Material saved.');
            MaterialsController.load();
        };
        const failed = function (message) {
            button.prop('disabled', false);
            $('#materialError').text(message).removeClass('d-none');
        };

        if (editing) {
            RestClient.put('materials/' + MaterialsController.editingId, material, saved, failed);
        } else {
            RestClient.post('materials', material, saved, failed);
        }
    },

    addDelivery: function () {
        const button = $('#deliveryModal button[type="submit"]');
        button.prop('disabled', true);

        const id = $('#deliveryMaterial').val();
        const quantity = Number($('#deliveryQuantity').val());

        RestClient.put('materials/' + id + '/delivery', { quantity_kg: quantity }, function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#deliveryModal')[0]).hide();
            Utils.toast(quantity + ' kg of ' + MaterialsController.find(id).name + ' added to the stock.');
            MaterialsController.load();
        }, function (message) {
            button.prop('disabled', false);
            $('#deliveryError').text(message).removeClass('d-none');
        });
    },

    remove: function (id) {
        const material = MaterialsController.find(id);

        Utils.confirm('Delete the material "' + material.name + '"? This cannot be undone.', function () {
            // A material that recipes or runs use answers 400; RestClient shows the message as a toast.
            RestClient.delete('materials/' + id, function () {
                Utils.toast('Material deleted.');
                MaterialsController.load();
            });
        });
    }
};

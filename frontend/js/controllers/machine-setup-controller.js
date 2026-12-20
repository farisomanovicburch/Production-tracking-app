// The setup page of one machine: its products (with their role) and its parameters.
// The machine comes from the address: #machine-setup?id=3
const MachineSetupController = {
    machine: null,
    parameters: [],
    // The id of the parameter the dialog edits.
    editingParameterId: null,

    // Runs once, when the view is created (see app.js).
    init: function () {
        bindValidatedForm($('#productLinkForm'), MachineSetupController.addProduct);
        bindValidatedForm($('#parameterAddForm'), MachineSetupController.addParameter);
        bindValidatedForm($('#parameterModal form'), MachineSetupController.saveParameter);

        // Registered after the generic handler in app.js, which empties the form when a dialog opens.
        $(document).on('show.bs.modal', '#parameterModal', function (event) {
            const id = $(event.relatedTarget).data('id');
            MachineSetupController.editingParameterId = id;
            $('#parameterError').addClass('d-none');
            MachineSetupController.fillParameterForm(MachineSetupController.findParameter(id));
        });

        $('#setupProductsBody').on('click', '.btn-remove', function () {
            MachineSetupController.removeProduct($(this).data('id'), $(this).data('name'));
        });
        $('#setupParametersBody').on('click', '.btn-remove', function () {
            MachineSetupController.removeParameter($(this).data('id'));
        });
    },

    // Runs on every visit.
    load: function () {
        // Shows the record or the "does not exist" box, depending on the id in the address.
        showRecordOrMissing('machine-setup');
        const id = getRecordId();
        if (id === null) {
            return;
        }

        $('#setupProductsBody').html('<tr><td colspan="3" class="ps-3 text-muted">Loading…</td></tr>');
        $('#setupParametersBody').html('<tr><td colspan="4" class="ps-3 text-muted">Loading…</td></tr>');

        RestClient.get('machines/' + id, function (machine) {
            MachineSetupController.machine = machine;
            MachineSetupController.renderHeader();
            MachineSetupController.loadProductChoices();
            MachineSetupController.loadProducts();
            MachineSetupController.loadParameters();
        }, function (message, xhr) {
            if (xhr.status === 404) {
                $('#machine-setup [data-record-missing]').removeClass('d-none');
                $('#machine-setup [data-record-content]').addClass('d-none');
            } else {
                Utils.toast(message, 'danger');
            }
        });
    },

    renderHeader: function () {
        const machine = MachineSetupController.machine;
        const isExtrusion = machine.machine_type === 'extrusion';

        $('#setupMachineName').text(machine.name);
        $('#setupMachineCode').text(machine.code);
        $('#setupMachineType')
            .text(isExtrusion ? 'Extrusion' : 'Conversion')
            .attr('class', 'badge ' + (isExtrusion ? 'text-bg-primary' : 'text-bg-info'));

        // An extruder makes film from a material, so no product goes into it (the backend refuses it too).
        const roles = '<option value="output">Output</option>' + (isExtrusion ? '' : '<option value="input">Input</option>');
        $('#productLinkRole').html(roles);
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
            $('#productLinkProduct').html('<option value="">Product…</option>' + options.join(''));
        });
    },

    loadProducts: function () {
        RestClient.get('machines/' + MachineSetupController.machine.id + '/products', function (links) {
            if (links.length === 0) {
                $('#setupProductsBody').html('<tr><td colspan="3" class="ps-3 text-muted">No products linked yet.</td></tr>');
                return;
            }

            $('#setupProductsBody').html(links.map(function (link) {
                const roleBadge = link.role === 'output'
                    ? '<span class="badge text-bg-success">Output</span>'
                    : '<span class="badge text-bg-secondary">Input</span>';

                return '<tr>'
                    + '<td class="ps-3">' + Utils.escape(link.product_name) + '</td>'
                    + '<td>' + roleBadge + '</td>'
                    + '<td class="text-end pe-3"><button type="button" class="btn btn-sm btn-outline-danger btn-remove" data-id="' + Number(link.id) + '" data-name="' + Utils.escape(link.product_name) + '" aria-label="Remove"><i class="fa-solid fa-xmark"></i></button></td>'
                    + '</tr>';
            }).join(''));
        });
    },

    addProduct: function () {
        const button = $('#productLinkForm button[type="submit"]');
        button.prop('disabled', true);

        RestClient.post('machines/' + MachineSetupController.machine.id + '/products', {
            product_id: Number($('#productLinkProduct').val()),
            role: $('#productLinkRole').val()
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Product added.');
            resetForm($('#productLinkForm'));
            MachineSetupController.loadProducts();
        }, function (message) {
            button.prop('disabled', false);
            Utils.toast(message, 'danger');
        });
    },

    removeProduct: function (id, name) {
        Utils.confirm('Remove "' + name + '" from this machine?', function () {
            RestClient.delete('machine-products/' + id, function () {
                Utils.toast('Product removed.');
                MachineSetupController.loadProducts();
            });
        }, 'Remove');
    },

    // ---------- Parameters ----------

    loadParameters: function () {
        RestClient.get('machines/' + MachineSetupController.machine.id + '/parameters', function (parameters) {
            MachineSetupController.parameters = parameters;
            MachineSetupController.renderParameters();
        });
    },

    findParameter: function (id) {
        return MachineSetupController.parameters.find(function (parameter) {
            return Number(parameter.id) === Number(id);
        });
    },

    renderParameters: function () {
        if (MachineSetupController.parameters.length === 0) {
            $('#setupParametersBody').html('<tr><td colspan="4" class="ps-3 text-muted">No parameters yet.</td></tr>');
            return;
        }

        $('#setupParametersBody').html(MachineSetupController.parameters.map(function (parameter) {
            // A parameter that runs use is switched off, not deleted, so it has to be visible as off.
            const inactive = Number(parameter.is_active) === 1 ? '' : ' <span class="badge text-bg-secondary">Inactive</span>';

            return '<tr>'
                + '<td class="ps-3">' + Utils.escape(parameter.name) + inactive + '</td>'
                + '<td>' + Utils.escape(parameter.unit) + '</td>'
                + '<td class="d-none d-sm-table-cell text-end">' + Number(parameter.display_order) + '</td>'
                + '<td class="text-end pe-3 text-nowrap">'
                + '<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#parameterModal" data-modal-mode="edit" data-modal-title="Edit parameter" data-id="' + Number(parameter.id) + '" aria-label="Edit"><i class="fa-solid fa-pen"></i></button> '
                + '<button type="button" class="btn btn-sm btn-outline-danger btn-remove" data-id="' + Number(parameter.id) + '" aria-label="Remove"><i class="fa-solid fa-xmark"></i></button>'
                + '</td>'
                + '</tr>';
        }).join(''));
    },

    addParameter: function () {
        const button = $('#parameterAddForm button[type="submit"]');
        button.prop('disabled', true);

        // The order is not sent: the backend puts a new parameter at the end.
        RestClient.post('machines/' + MachineSetupController.machine.id + '/parameters', {
            name: $('#parameterName').val(),
            unit: $('#parameterUnit').val()
        }, function () {
            button.prop('disabled', false);
            Utils.toast('Parameter added.');
            resetForm($('#parameterAddForm'));
            MachineSetupController.loadParameters();
        }, function (message) {
            button.prop('disabled', false);
            Utils.toast(message, 'danger');
        });
    },

    fillParameterForm: function (parameter) {
        $('#parameterEditName').val(parameter.name);
        $('#parameterEditUnit').val(parameter.unit);
        $('#parameterEditOrder').val(parameter.display_order);
        $('#parameterEditActive').prop('checked', Number(parameter.is_active) === 1);
    },

    saveParameter: function () {
        const button = $('#parameterModal button[type="submit"]');
        button.prop('disabled', true);

        RestClient.put('machine-parameters/' + MachineSetupController.editingParameterId, {
            name: $('#parameterEditName').val(),
            unit: $('#parameterEditUnit').val(),
            display_order: Number($('#parameterEditOrder').val()),
            is_active: $('#parameterEditActive').is(':checked')
        }, function () {
            button.prop('disabled', false);
            bootstrap.Modal.getInstance($('#parameterModal')[0]).hide();
            Utils.toast('Parameter saved.');
            MachineSetupController.loadParameters();
        }, function (message) {
            button.prop('disabled', false);
            $('#parameterError').text(message).removeClass('d-none');
        });
    },

    removeParameter: function (id) {
        const parameter = MachineSetupController.findParameter(id);

        Utils.confirm('Remove the parameter "' + parameter.name + '"?', function () {
            // One that runs already use answers 400 ("deactivate it instead"); RestClient shows it as a toast.
            RestClient.delete('machine-parameters/' + id, function () {
                Utils.toast('Parameter removed.');
                MachineSetupController.loadParameters();
            });
        }, 'Remove');
    }
};

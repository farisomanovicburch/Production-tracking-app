/*
 * Client-side validation with the jQuery Validation plugin (course week 12). The rules mirror the backend
 * (backend/utils/Validator.php and the services), listed side by side in docs/validation-rules.md. They are here for
 * comfort: a mistake shows at once and sends no request. The protection is the backend, which checks everything again.
 */

$.validator.setDefaults({
    errorElement: 'div',
    errorClass: 'invalid-feedback',
    // The plugin writes messages as HTML unless told otherwise.
    escapeHtml: true,
    highlight: function (element) {
        $(element).addClass('is-invalid');
    },
    unhighlight: function (element) {
        $(element).removeClass('is-invalid');
    },
    errorPlacement: function (error, element) {
        // In a floating field the label follows the input, so the message goes after both; a unit such as "kg"
        // stays attached to its field, so the message goes below the pair.
        if (element.parent('.form-floating').length) {
            error.appendTo(element.parent());
        } else if (element.parent('.input-group').length) {
            error.insertAfter(element.parent());
        } else {
            error.insertAfter(element);
        }
    }
});

// The plugin accepts "a@b", the backend does not: the part after the @ needs a dot.
const pluginEmailRule = $.validator.methods.email;
$.validator.methods.email = function (value, element) {
    return pluginEmailRule.call(this, value, element) && (this.optional(element) || /@.+\../.test(value));
};

// [...value] counts characters like mb_strlen() in PHP; .length would count an emoji as two.
$.validator.addMethod('strongPassword', function (value, element) {
    return this.optional(element) || ([...value].length >= 8 && /[A-Za-z]/.test(value) && /\d/.test(value));
}, 'At least 8 characters, including a letter and a number.');

// bcrypt reads only the first 72 bytes, and a letter like č is two of them.
$.validator.addMethod('maxBytes', function (value, element, max) {
    return this.optional(element) || new TextEncoder().encode(value).length <= max;
}, $.validator.format('Too long: at most {0} bytes (letters like č count as 2).'));

// A half-typed date reads as empty, so an optional field would silently be saved without it.
$.validator.addMethod('completeDate', function (value, element) {
    return !element.validity.badInput;
}, 'Enter a complete date, or clear the field.');

// Compares a field with other fields of its form, named by their name attributes; empty fields are not compared.
// Dates and times compare correctly as text (2026-10-22T06:00), numbers do not.
function compareWith(validator, element, names, isRight) {
    const read = function (field) {
        return field.type === 'number' ? Number(field.value) : field.value;
    };
    return validator.optional(element) || names.every(function (name) {
        const other = validator.currentForm.elements[name];
        return other.value === '' || isRight(read(element), read(other));
    });
}

function ruleMessage(rule) {
    return rule.message;
}

// Strictly larger than every field in rule.fields, e.g. an end time.
$.validator.addMethod('after', function (value, element, rule) {
    return compareWith(this, element, rule.fields, (mine, other) => mine > other);
}, ruleMessage);

// Equal is fine: a gross weight, a filter's "To".
$.validator.addMethod('notLessThan', function (value, element, rule) {
    return compareWith(this, element, rule.fields, (mine, other) => mine >= other);
}, ruleMessage);

// As a field's normalizer: the rules then see the value the way the backend does, without the spaces around it.
function trimmed(value) {
    return value.trim();
}

// The largest values the columns can hold, the same constants as in the backend's services.
const MAX_KG = 999999999.999;
const MAX_INT = 2147483647;
const MAX_LENGTH_M = 99999999.99;
const MAX_WEIGHT_PER_UNIT_KG = 999999.9999;
const MAX_PARAMETER_VALUE = 999999999.999;

// A record's New form and its details page check the same fields; the New form adds the choices that stay fixed later.
const runFields = {
    warmup_started_at: { completeDate: true },
    started_at: {
        completeDate: true,
        required: true,
        after: { fields: ['warmup_started_at'], message: 'The run must start after the warm-up began.' }
    },
    stable_at: {
        completeDate: true,
        after: { fields: ['started_at'], message: 'The run becomes stable after it starts.' }
    },
    ended_at: {
        completeDate: true,
        required: true,
        after: { fields: ['started_at', 'stable_at'], message: 'The run must end after it started and became stable.' }
    },
    quantity_produced: { required: true, range: [0, MAX_KG] },
    scrap_kg: { required: true, range: [0, MAX_KG] },
    net_weight_per_unit_kg: { range: [0.0001, MAX_WEIGHT_PER_UNIT_KG] },
    gross_weight_per_unit_kg: {
        range: [0.0001, MAX_WEIGHT_PER_UNIT_KG],
        notLessThan: { fields: ['net_weight_per_unit_kg'], message: 'The gross weight must be at least the net weight.' }
    },
    notes: { maxlength: 1000, normalizer: trimmed }
};

const conversionFields = {
    started_at: { completeDate: true, required: true },
    ended_at: {
        completeDate: true,
        required: true,
        after: { fields: ['started_at'], message: 'The job must end after it started.' }
    },
    input_kg: {
        required: true,
        range: [0.001, MAX_KG],
        notLessThan: { fields: ['output_kg'], message: 'The input must be at least the output.' }
    },
    output_kg: { required: true, range: [0, MAX_KG] },
    bag_count: { required: true, digits: true, range: [0, MAX_INT] },
    notes: { maxlength: 1000, normalizer: trimmed }
};

const maintenanceFields = {
    machine_id: { required: true },
    maintenance_type: { required: true },
    started_at: { completeDate: true, required: true },
    ended_at: {
        completeDate: true,
        required: true,
        after: { fields: ['started_at'], message: 'The work must finish after it started.' }
    },
    description: { required: true, maxlength: 1000, normalizer: trimmed },
    notes: { maxlength: 1000, normalizer: trimmed }
};

const filterFields = {
    from: { completeDate: true },
    to: {
        completeDate: true,
        notLessThan: { fields: ['from'], message: 'The end date must not be before the start date.' }
    }
};

const Validation = {
    // onValid(values) runs only when every rule passes; values has one entry per field, by its name attribute.
    attach: function (formSelector, rules, onValid) {
        const form = $(formSelector);

        Object.keys(rules).forEach(function (name) {
            const field = form.find('[name="' + name + '"]');
            // The plugin ignores such a rule silently, and the form would look validated while it is not.
            if (!field.length) {
                throw new Error('Validation: ' + formSelector + ' has no field named "' + name + '".');
            }
            // Screen readers announce a required field; the plugin does this only for the HTML attribute.
            if (rules[name].required === true) {
                field.attr('aria-required', 'true');
            }
        });

        form.validate({
            rules: rules,
            submitHandler: function () {
                onValid(Utils.formData(formSelector));
                return false; // no normal submit, which would reload the page
            }
        });

        // The plugin checks only the field that changed, but "End" can become right because "Start" was corrected.
        form.on('change', function () {
            form.find('.is-invalid:visible').each(function () {
                form.validate().element(this);
            });
        });
    },

    // For fields a page creates later, such as one per machine parameter. Each needs its own name attribute.
    addRules: function (fieldSelector, rules) {
        $(fieldSelector).each(function () {
            $(this).rules('add', rules);
            if (rules.required === true) {
                $(this).attr('aria-required', 'true');
            }
        });
    },

    // form is a selector or a jQuery object. Empties the form and removes messages and red borders, e.g. when its page or dialog opens again.
    reset: function (form) {
        $(form)[0].reset();
        Validation.clearErrors(form);
    },

    clearErrors: function (form) {
        $(form).validate().resetForm();
        // resetForm() skips hidden fields, and a dialog is still hidden at the moment it is about to open.
        $(form).find('.is-invalid').removeClass('is-invalid').removeAttr('aria-invalid');
    },

    // One entry per form, one key per name attribute.
    RULES: {
        login: {
            email: { required: true, email: true },
            password: { required: true, normalizer: trimmed }
        },
        register: {
            full_name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed },
            email: { required: true, email: true, maxlength: 255 },
            password: { required: true, strongPassword: true, maxBytes: 72 },
            password_confirm: { required: true, equalTo: '#registerPassword' }
        },
        profileDetails: {
            full_name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed }
        },
        profilePassword: {
            current_password: { required: true, normalizer: trimmed },
            new_password: { required: true, strongPassword: true, maxBytes: 72 },
            new_password_confirm: { required: true, equalTo: '#profileNewPassword' }
        },
        user: {
            full_name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed },
            email: { required: true, email: true, maxlength: 255 },
            // On an edit an empty password means "keep the current one".
            password: {
                required: function () {
                    return UsersController.editingId === null;
                },
                strongPassword: true,
                maxBytes: 72
            },
            role: { required: true }
        },
        machine: {
            name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed },
            code: { required: true, minlength: 2, maxlength: 20, normalizer: trimmed },
            machine_type: { required: true }
        },
        machineProduct: {
            product_id: { required: true },
            role: { required: true }
        },
        parameterAdd: {
            name: { required: true, maxlength: 100, normalizer: trimmed },
            unit: { maxlength: 20, normalizer: trimmed }
        },
        parameterEdit: {
            name: { required: true, maxlength: 100, normalizer: trimmed },
            unit: { maxlength: 20, normalizer: trimmed },
            display_order: { required: true, digits: true, range: [0, MAX_INT] }
        },
        // The number of decimals is not here: the plugin reads it from the step attribute of the field.
        product: {
            code: { required: true, minlength: 2, maxlength: 20, normalizer: trimmed },
            name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed },
            width_mm: { digits: true, range: [1, MAX_INT] },
            thickness_um: { digits: true, range: [1, MAX_INT] },
            length_m: { range: [0.01, MAX_LENGTH_M] },
            unit: { required: true },
            description: { maxlength: 255, normalizer: trimmed }
        },
        material: {
            name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed },
            unit: { required: true },
            supplier: { maxlength: 100, normalizer: trimmed },
            min_stock_qty: { range: [0, MAX_KG] },
            stock_qty: { range: [0, MAX_KG] }
        },
        delivery: {
            material_id: { required: true },
            quantity_kg: { required: true, range: [0.001, MAX_KG] }
        },
        recipe: {
            name: { required: true, minlength: 2, maxlength: 100, normalizer: trimmed },
            notes: { maxlength: 255, normalizer: trimmed }
        },
        recipeItem: {
            material_id: { required: true },
            percentage: { required: true, range: [0.01, 100] }
        },
        recipeProduct: {
            product_id: { required: true }
        },
        runNew: {
            machine_id: { required: true },
            product_id: { required: true },
            recipe_id: { required: true },
            // Not sent: the wizard calculates the materials from it.
            batch_total: { required: true, range: [0.001, MAX_KG] },
            ...runFields
        },
        runDetail: runFields,
        conversionNew: {
            machine_id: { required: true },
            input_product_id: { required: true },
            output_product_id: { required: true },
            ...conversionFields
        },
        conversionDetail: conversionFields,
        maintenanceNew: maintenanceFields,
        maintenanceDetail: maintenanceFields,
        filter: filterFields,
        runsFilter: {
            ...filterFields,
            search: { maxlength: 100, normalizer: trimmed }
        },
        // Fields the pages create (see addRules).
        parameterValue: { required: true, range: [-MAX_PARAMETER_VALUE, MAX_PARAMETER_VALUE] },
        materialUsage: { required: true, range: [0.001, MAX_KG] },
        // On a new run an empty amount means "not used".
        materialUsed: { range: [0.001, MAX_KG] }
    }
};

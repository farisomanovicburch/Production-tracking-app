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
        // In a floating field the label follows the input, so the message goes after both.
        if (element.parent('.form-floating').length) {
            error.appendTo(element.parent());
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

// As a field's normalizer: the rules then see the value the way the backend does, without the spaces around it.
function trimmed(value) {
    return value.trim();
}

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
    },

    // Empties the form and removes messages and red borders, e.g. when its page or dialog opens again.
    reset: function (formSelector) {
        const form = $(formSelector);
        form[0].reset();
        form.validate().resetForm();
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
        }
    }
};

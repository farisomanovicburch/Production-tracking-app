// Small helpers used by several pages.
const Utils = {
    // Shows a message in the corner for a few seconds. type is a Bootstrap colour:
    // success, danger, warning or info. Errors stay longer because they must be read.
    toast: function (message, type) {
        type = type || 'success';
        // The message may contain text from the backend or from the user, so it goes in
        // with .text(): HTML inside it would be shown as text, never run.
        const body = $('<div class="toast-body"></div>').text(message);
        const closeButton = $('<button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>');
        // The dark background of success and danger needs a white close button; warning and info are light.
        if (type === 'success' || type === 'danger') {
            closeButton.addClass('btn-close-white');
        }

        const toast = $('<div class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true"></div>')
            .addClass('text-bg-' + type)
            .append($('<div class="d-flex"></div>').append(body, closeButton));

        $('#toastContainer').append(toast);
        toast.on('hidden.bs.toast', function () {
            toast.remove();
        });
        bootstrap.Toast.getOrCreateInstance(toast[0], { delay: type === 'danger' ? 8000 : 4000 }).show();
    },

    // Rows and options are built as HTML text from API data, and the backend stores
    // names exactly as typed ("<b>x</b>" stays "<b>x</b>"). Every value that goes into
    // such a string passes through here, so the browser shows it as characters and
    // never runs it. Quotes are replaced too, because values also end up inside
    // attributes (data-name="...").
    escape: function (value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    },

    // An empty optional number field means "no value": null, which the backend stores as NULL.
    // Sending "" would be rejected as a number, and 0 would be a value the user never typed.
    numberOrNull: function (value) {
        return value === '' ? null : Number(value);
    },

    // One confirmation dialog (in index.html) serves every delete in the app.
    // onConfirm runs only when the user presses the red button.
    confirm: function (message, onConfirm, buttonText) {
        Utils.onConfirm = onConfirm;
        $('#confirmMessage').text(message);
        $('#confirmYes').text(buttonText || 'Delete');
        bootstrap.Modal.getOrCreateInstance($('#confirmModal')[0]).show();
    },

    onConfirm: null
};

// The callback is cleared before it runs, so one confirmation can never fire twice.
$(document).on('click', '#confirmYes', function () {
    const callback = Utils.onConfirm;
    Utils.onConfirm = null;
    bootstrap.Modal.getInstance($('#confirmModal')[0]).hide();
    if (callback) {
        callback();
    }
});

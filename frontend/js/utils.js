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

    // The API sends times as "2026-10-22 06:00:00". They are cut as text, never turned into a Date, so no
    // time zone can move them: what the operator typed is what is shown.
    formatDate: function (dateTime) {
        return dateTime ? dateTime.slice(8, 10) + '.' + dateTime.slice(5, 7) + '.' + dateTime.slice(0, 4) : '';
    },

    formatDateTime: function (dateTime) {
        return dateTime ? Utils.formatDate(dateTime) + ' ' + dateTime.slice(11, 16) : '';
    },

    // The value a <input type="datetime-local"> wants: "2026-10-22T06:00".
    toInputValue: function (dateTime) {
        return dateTime ? dateTime.slice(0, 16).replace(' ', 'T') : '';
    },

    // Today minus some days as "YYYY-MM-DD" in the browser's own calendar (a <input type="date"> value).
    daysAgo: function (days) {
        const day = new Date();
        day.setDate(day.getDate() - days);
        return day.getFullYear() + '-' + String(day.getMonth() + 1).padStart(2, '0') + '-' + String(day.getDate()).padStart(2, '0');
    },

    // Puts a saved value into a field AND makes it the field's default. Cancel on a details page calls
    // form.reset(), which returns every field to its default: without this, Cancel would bring back
    // whatever the HTML file said, not what was loaded from the API.
    setSaved: function (selector, value) {
        const field = $(selector)[0];
        field.defaultValue = value;
        field.value = value;
    },

    // The same for a <select>: it has no defaultValue, its default is the option marked selected in the HTML,
    // so the loaded option is marked as the default one (defaultSelected) before it is chosen.
    setSavedSelect: function (selector, value) {
        const select = $(selector)[0];
        Array.from(select.options).forEach(function (option) {
            option.defaultSelected = option.value === String(value);
        });
        select.value = value;
    },

    // Fills a filter <select> with "All" and one option per row of an API list. getRows is a service function
    // (onSuccess) that fetches the list, e.g. MachineService.getAll. The selection survives the refresh, so
    // coming back to a page does not lose a filter. keep() lets a page leave some rows out.
    fillFilterSelect: function (getRows, selector, nameField, keep) {
        getRows(function (rows) {
            const select = $(selector);
            const chosen = select.val();
            select.html('<option value="">All</option>' + rows.filter(keep || function () {
                return true;
            }).map(function (row) {
                return '<option value="' + Number(row.id) + '">' + Utils.escape(row[nameField]) + '</option>';
            }).join(''));
            select.val(chosen);
        });
    },

    // The values of a form by name attribute: {full_name: "Ana", ...}. A disabled field is not part of it.
    formData: function (formSelector) {
        return Object.fromEntries(new FormData($(formSelector)[0]));
    },

    // A grey layer over the page while a form is sent: no second click, no second Enter. Whoever blocks must
    // unblock on success AND on error. An ended session (401) never reaches the page, so RestClient unblocks then.
    block: function () {
        $.blockUI({
            message: '<div class="spinner-border text-light" role="status"><span class="visually-hidden">Please wait</span></div>',
            css: { border: 'none', background: 'transparent' },
            baseZ: 2000 // above Bootstrap's dialogs (1055), or an open dialog would stay clickable
        });
    },

    unblock: function () {
        $.unblockUI();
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

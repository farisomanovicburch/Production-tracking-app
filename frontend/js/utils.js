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
    }
};

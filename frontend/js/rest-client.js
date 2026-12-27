// The only place in the frontend that calls $.ajax. Base URL, JSON, the token and
// the reaction to errors are written once here, so no page repeats them.
const RestClient = {
    request: function (method, url, data, onSuccess, onError) {
        $.ajax({
            url: Constants.API_BASE_URL + url,
            type: method,
            contentType: 'application/json', // the body we send is JSON ...
            dataType: 'json', // ... and so is the answer, so success() gets an object
            // Without stringify jQuery would send field=value pairs, which the backend does not read as JSON.
            data: data ? JSON.stringify(data) : undefined,
            beforeSend: function (xhr) {
                const token = Auth.getToken();
                if (token) {
                    xhr.setRequestHeader('Authorization', 'Bearer ' + token);
                }
            },
            success: function (response) {
                if (onSuccess) {
                    onSuccess(response);
                }
            },
            error: function (xhr) {
                RestClient.handleError(xhr, url, onError);
            }
        });
    },

    get: function (url, onSuccess, onError) {
        RestClient.request('GET', url, null, onSuccess, onError);
    },

    post: function (url, data, onSuccess, onError) {
        RestClient.request('POST', url, data, onSuccess, onError);
    },

    put: function (url, data, onSuccess, onError) {
        RestClient.request('PUT', url, data, onSuccess, onError);
    },

    delete: function (url, onSuccess, onError) {
        RestClient.request('DELETE', url, null, onSuccess, onError);
    },

    // jQuery calls error() for every status of 400 and above, and for "no answer" (status 0).
    handleError: function (xhr, url, onError) {
        // Our backend always answers errors as {"status": ..., "error": "..."}.
        const message = xhr.responseJSON && xhr.responseJSON.error;

        // A wrong password on the login page is also a 401, but the user is already on
        // the login page: that page shows the message itself, so there is no redirect.
        // A 401 elsewhere ends the session, so the page's own handler never hears of it. If that page had
        // blocked itself while sending, nobody else would unblock it.
        if (xhr.status === 401 && url !== 'auth/login') {
            Auth.clear();
            Utils.unblock();
            Utils.toast(message || 'Your session has expired. Please log in again.', 'warning');
            window.location.hash = '#login';
            return;
        }

        let text = message || 'Something went wrong. Please try again.';
        if (xhr.status === 0) {
            text = 'Cannot reach the server. Is the backend running?';
        } else if (xhr.status === 403) {
            text = message || 'You do not have permission to do this.';
        }

        // Every other failure, "no answer" and 403 included, goes to the page that sent the request: it
        // knows where to show the message (under a form, in a card, in the table) and what to undo, e.g.
        // a Save button it disabled while waiting. A page without an own handler gets a toast.
        if (onError) {
            onError(text, xhr);
        } else {
            Utils.toast(text, 'danger');
        }
    }
};

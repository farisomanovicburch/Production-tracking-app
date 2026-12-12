// Outside the function so a second call can stop the first timer. Once spapp
// loads the dashboard, every visit to it calls startDashboardClock again, and
// without this each visit would leave one more timer running forever.
let dashboardClockTimer = null;

function startDashboardClock() {
    clearInterval(dashboardClockTimer);

    const clock = document.getElementById('dashboardClock');
    if (!clock) {
        return;
    }

    const locale = document.documentElement.lang === 'bs' ? 'bs-BA' : 'en-GB';
    const dateFormat = new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const timeFormat = new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' });

    function render() {
        const now = new Date();
        clock.textContent = dateFormat.format(now) + ' · ' + timeFormat.format(now);
        clock.dateTime = now.toISOString();
    }

    render();
    // Ticks every second although only minutes are shown, so a new minute
    // appears at most one second late instead of up to a minute late.
    dashboardClockTimer = setInterval(render, 1000);
}

// spapp routes on the part of the hash before "?"; the part after it carries
// the page's parameters, e.g. the record id in "#run-detail?id=17".
function getHashParam(name) {
    const query = location.hash.split('?')[1] || '';
    return new URLSearchParams(query).get(name);
}

// Record ids are positive whole numbers. Anything else in the address cannot
// name a record, so the page reports it instead of showing an empty record.
function getRecordId() {
    const id = getHashParam('id');
    return /^[1-9]\d*$/.test(id) ? Number(id) : null;
}

// A page that shows one record holds two blocks, the record and a "does not
// exist" message, and exactly one of them is visible. Searching inside the
// section keeps the blocks of the five record pages apart, since all loaded
// views share one document.
function showRecordOrMissing(view) {
    const section = $('#' + view);
    const id = getRecordId();

    section.find('[data-record-missing]').toggleClass('d-none', id !== null);
    section.find('[data-record-content]').toggleClass('d-none', id === null);
    section.find('[data-record-id]').text(id);
}

// Bootstrap colours fields red or green only inside a form with the class
// was-validated; novalidate on the form turns off the browser's own pop-ups,
// so these styles are the only feedback.
function validateForm(form) {
    form.addClass('was-validated');
    return form[0].checkValidity();
}

function bindValidatedForm(form, onValid) {
    form.on('submit', function (event) {
        event.preventDefault();
        if (validateForm(form)) {
            onValid();
        }
    });
}

// reset() puts every field back to the value written in the HTML. It does not
// touch custom errors (setCustomValidity) or red outlines, so those are cleared too,
// and calculated texts (scrap, duration, unit) are worked out again.
function resetForm(form) {
    form[0].reset();
    form.find('.was-validated').addBack().removeClass('was-validated');
    form.find('input, select, textarea').each(function () {
        this.setCustomValidity('');
    });
    showCalculated(form);
}

// HTML has no attribute for "must equal another field", so the confirmation
// field is marked invalid by hand whenever either password changes.
function requireMatchingPasswords(password, confirmation) {
    function compare() {
        const matches = confirmation.val() === password.val();
        confirmation[0].setCustomValidity(matches ? '' : 'Type the same password again.');
    }
    password.on('input', compare);
    confirmation.on('input', compare);
}

// The handlers below sit on document instead of on each form ("event
// delegation"): an event on a form bubbles up to document, where jQuery checks
// whether it came from an element matching the selector. One handler then
// serves every matching form, including forms in views spapp has not loaded yet.

// Add and Edit open the same dialog. It starts empty each time, and takes its
// title from the button that opened it (data-modal-title).
$(document).on('show.bs.modal', '.modal', function (event) {
    const modal = $(this);
    const form = modal.find('form');
    const title = $(event.relatedTarget).data('modal-title');

    if (form.length) {
        resetForm(form);
    }
    if (title) {
        modal.find('.modal-title').text(title);
    }

    // Some fields make sense in one of the two modes only: a starting stock when
    // adding, a password that may stay empty when editing, a unit that can never
    // change. A hidden field is disabled as well, or it could still block the form.
    const editing = $(event.relatedTarget).data('modal-mode') === 'edit';
    modal.find('[data-only-adding]').toggleClass('d-none', editing).find('input, select').prop('disabled', editing);
    modal.find('[data-only-editing]').toggleClass('d-none', !editing);
    modal.find('[data-required-adding]').prop('required', !editing);
    modal.find('[data-locked-editing]').prop('disabled', editing);
});

// Stand-ins for the pages the API is not connected to yet. A connected form has
// data-connected, and its page script decides what happens on submit: if these
// handlers ran as well, the dialog would close and the form would clear before the
// answer arrives. They are deleted when the last form is connected.

// A valid dialog has nothing to save it to, so it just closes.
$(document).on('submit', '.modal form:not([data-connected])', function (event) {
    event.preventDefault();
    const form = $(this);

    if (validateForm(form)) {
        bootstrap.Modal.getInstance(form.closest('.modal')[0]).hide();
    }
});

// The small "Add" forms under the tables on the setup pages: valid input is
// cleared for the next entry.
$(document).on('submit', 'form[data-inline-add]:not([data-connected])', function (event) {
    event.preventDefault();
    const form = $(this);

    if (validateForm(form)) {
        resetForm(form);
    }
});

// Filter and profile forms only validate for now. Without preventDefault a
// submit would reload the whole app.
$(document).on('submit', 'form[data-validate-only]:not([data-connected])', function (event) {
    event.preventDefault();
    validateForm($(this));
});

// New run, conversion and maintenance: once valid, go back to the list the
// record belongs to (data-after-save).
$(document).on('submit', 'form[data-new-form]:not([data-connected])', function (event) {
    event.preventDefault();
    const form = $(this);

    if (validateForm(form)) {
        location.hash = form.data('after-save');
    }
});

// ---------- Wizard (New run) ----------

// Steps are fieldsets with data-wizard-step; only one is visible at a time.
function showWizardStep(wizard, index) {
    const steps = wizard.find('[data-wizard-step]');
    const last = steps.length - 1;

    steps.addClass('d-none').eq(index).removeClass('d-none');
    wizard.data('step', index);
    wizard.find('[data-wizard-back]').toggleClass('d-none', index === 0);
    wizard.find('[data-wizard-next]').toggleClass('d-none', index === last);
    wizard.find('[data-wizard-submit]').toggleClass('d-none', index !== last);
    wizard.find('[data-wizard-progress] li').each(function (i) {
        $(this).toggleClass('text-primary fw-semibold', i === index)
            .toggleClass('text-success', i < index)
            .attr('aria-current', i === index ? 'step' : null);
    });
}

// Next checks only the fields of the current step, so an error is shown where
// the user can see and fix it, not in a step that is hidden.
$(document).on('click', '[data-wizard-next]', function () {
    const wizard = $(this).closest('[data-wizard]');
    const index = wizard.data('step') || 0;
    const step = wizard.find('[data-wizard-step]').eq(index);
    const fields = step.find('input, select, textarea').toArray();

    step.addClass('was-validated');
    if (fields.every(function (field) { return field.checkValidity(); })) {
        showWizardStep(wizard, index + 1);
    }
});

$(document).on('click', '[data-wizard-back]', function () {
    const wizard = $(this).closest('[data-wizard]');
    showWizardStep(wizard, (wizard.data('step') || 0) - 1);
});

// ---------- Calculated and compared fields ----------

// Recipe calculator: each material's amount is its share (data-share, in %)
// of the batch total. The operator can still overwrite what was really used.
$(document).on('input', '[data-batch-total]', function () {
    const total = Number($(this).val());

    $(this).closest('form').find('[data-share]').each(function () {
        $(this).val(total > 0 ? (total * $(this).data('share') / 100).toFixed(3) : '');
    });
});

// A field with data-not-before="#otherField" may not be smaller than that field
// (gross weight, more output than input, a filter's "To"); one with data-after must
// be strictly larger (an end time). data-after may name several fields. Empty fields
// are not compared. Rechecked whenever anything in the form changes.
// Dates and times compare correctly as text (2026-10-22T06:00), numbers do not.
function checkFieldOrder(form) {
    form.find('[data-not-before], [data-after]').each(function () {
        const field = $(this);
        const mustBeLarger = field.is('[data-after]');
        const toValue = this.type === 'number' ? Number : String;
        const later = field.val();

        const wrong = later !== '' && $(field.data('after') || field.data('not-before')).toArray().some(function (other) {
            if (other.value === '') {
                return false;
            }
            return mustBeLarger ? toValue(later) <= toValue(other.value) : toValue(later) < toValue(other.value);
        });

        this.setCustomValidity(wrong ? field.data('order-message') : '');
    });
}

// Shown, not checked: a night shift makes any length possible, so no rule could tell
// a typing mistake from a long run. Reading "23 h 0 min" next to the field can.
function showDuration(form) {
    form.find('[data-duration-from]').each(function () {
        const start = new Date($($(this).data('duration-from')).val());
        const end = new Date($($(this).data('duration-to')).val());
        const minutes = (end - start) / 60000;

        $(this).text(minutes > 0 ? Math.floor(minutes / 60) + ' h ' + minutes % 60 + ' min' : '—');
    });
}

// The unit of an amount is the unit of the chosen product (kg or pcs).
function showUnit(form) {
    form.find('[data-unit-from]').each(function () {
        $(this).text($($(this).data('unit-from')).find(':selected').data('unit') || 'kg');
    });
}

// Most runs end on the day they start, so an empty End takes over the start and only
// its time has to be changed. On focusout and not on input: while the year is being
// typed, the field already holds a complete date such as 0002-10-22.
$(document).on('focusout', '[data-copy-to]', function () {
    const target = $($(this).data('copy-to'));

    if (target.val() === '') {
        target.val($(this).val()).trigger('change');
    }
});

// Scrap is never stored (decided for the ERD): it is input minus output.
function showScrap(form) {
    form.find('[data-scrap-from]').each(function () {
        const input = $($(this).data('scrap-from')).val();
        const output = $($(this).data('scrap-minus')).val();

        $(this).text(input !== '' && output !== '' ? (Number(input) - Number(output)).toFixed(3) + ' kg' : '—');
    });
}

function showCalculated(form) {
    showScrap(form);
    showDuration(form);
    showUnit(form);
}

$(document).on('input change', 'form', function () {
    checkFieldOrder($(this));
    showCalculated($(this));
});

// ---------- Filter forms ----------

// "Clear filters" is only there while there is something to clear: a field that differs from its
// default (the list's own starting values, e.g. "from 30 days ago", are defaults, not filters).
// A <select> has no defaultValue; its default is "All", the empty option.
$(document).on('input change', 'form[data-filter-form]', function () {
    const anyFilter = $(this).find('input, select').toArray().some(function (field) {
        return field.value !== (field.defaultValue || '');
    });
    $(this).find('[data-filter-clear]').toggleClass('d-none', !anyFilter);
});

// The browser empties the fields itself; red outlines and custom errors stay behind.
$(document).on('reset', 'form[data-filter-form]', function () {
    $(this).removeClass('was-validated').find('[data-filter-clear]').addClass('d-none');
    $(this).find('input').each(function () {
        this.setCustomValidity('');
    });
});

// ---------- Details pages: view, Edit, Cancel, Update ----------

// A saved record is shown locked. Edit unlocks the fieldset; fields that other
// fields depend on (machine, products, recipe) are plain text outside it, so they
// stay locked. Cancel puts back the saved values: reset() returns every field to
// the value written in the HTML, which on these pages is the saved record.
function setEditing(form, editing) {
    form.find('fieldset[data-editable]').prop('disabled', !editing);
    form.find('[data-edit-start]').toggleClass('d-none', editing);
    form.find('[data-edit-actions]').toggleClass('d-none', !editing);
}

function lockEditForms(section) {
    section.find('form[data-edit-form]').each(function () {
        resetForm($(this));
        setEditing($(this), false);
    });
}

$(document).on('click', '[data-edit-start]', function () {
    setEditing($(this).closest('form'), true);
});

$(document).on('click', '[data-edit-cancel]', function () {
    const form = $(this).closest('form');
    resetForm(form);
    setEditing(form, false);
});

// Until the API exists (M4), a valid Update only locks the form again.
$(document).on('submit', 'form[data-edit-form]:not([data-connected])', function (event) {
    event.preventDefault();
    const form = $(this);

    if (validateForm(form)) {
        form.removeClass('was-validated');
        setEditing(form, false);
    }
});

// Pages a logged-out user sees. They stand alone, without the top bar and sidebar.
// Declared before the routes: app.run() below can open a page at once, and its
// onReady already needs these lists.
const authViews = ['login', 'register'];

// Pages only admins open: the same ones the sidebar hides from operators. The backend
// answers 403 to an operator's writes anyway; this keeps them out of pages that
// would show nothing useful and would only fire requests that fail.
const adminViews = ['users', 'machines', 'machine-setup', 'products', 'materials', 'recipes', 'recipe-setup'];

const app = $.spapp({
    defaultView: 'dashboard',
    templateDir: 'views/',
    pageNotFound: 'not-found'
});

app.route({
    view: 'dashboard',
    onReady: startDashboardClock
});

// Handlers are attached in onCreate, which runs once per view. In onReady,
// which runs on every visit, each visit would add another handler and one
// click would submit the form several times. The form is cleared on every
// visit instead, so Logout never shows the previous user's email.
app.route({
    view: 'login',
    onCreate: LoginPage.init,
    onReady: function () {
        resetForm($('#loginForm'));
    }
});

app.route({
    view: 'register',
    onCreate: RegisterPage.init,
    onReady: function () {
        resetForm($('#registerForm'));
    }
});

// Handlers are bound once (onCreate); the data is loaded on every visit (onReady),
// so a list is never older than the visit. mayLoad skips the request when the guard
// below is about to send the user away anyway.
app.route({
    view: 'machines',
    onCreate: MachinesPage.init,
    onReady: function () {
        if (mayLoad('machines')) {
            MachinesPage.load();
        }
    }
});

app.route({
    view: 'machine-setup',
    onCreate: MachineSetupPage.init,
    onReady: function () {
        if (mayLoad('machine-setup')) {
            MachineSetupPage.load();
        }
    }
});

app.route({
    view: 'products',
    onCreate: ProductsPage.init,
    onReady: function () {
        if (mayLoad('products')) {
            ProductsPage.load();
        }
    }
});

app.route({
    view: 'materials',
    onCreate: MaterialsPage.init,
    onReady: function () {
        if (mayLoad('materials')) {
            MaterialsPage.load();
        }
    }
});

app.route({
    view: 'recipes',
    onCreate: RecipesPage.init,
    onReady: function () {
        if (mayLoad('recipes')) {
            RecipesPage.load();
        }
    }
});

app.route({
    view: 'recipe-setup',
    onCreate: RecipeSetupPage.init,
    onReady: function () {
        if (mayLoad('recipe-setup')) {
            RecipeSetupPage.load();
        }
    }
});

app.route({
    view: 'users',
    onCreate: UsersPage.init,
    onReady: function () {
        if (mayLoad('users')) {
            UsersPage.load();
        }
    }
});

app.route({
    view: 'runs',
    onCreate: RunsPage.init,
    onReady: function () {
        if (mayLoad('runs')) {
            RunsPage.load();
        }
    }
});

// A New page starts empty on every visit, the wizard on its first step; the choices come from the API.
app.route({
    view: 'run-new',
    onCreate: RunNewPage.init,
    onReady: function () {
        if (mayLoad('run-new')) {
            RunNewPage.load();
        }
    }
});

app.route({
    view: 'run-detail',
    onCreate: RunDetailPage.init,
    onReady: function () {
        if (mayLoad('run-detail')) {
            RunDetailPage.load();
        }
    }
});

app.route({
    view: 'conversions',
    onCreate: ConversionsPage.init,
    onReady: function () {
        if (mayLoad('conversions')) {
            ConversionsPage.load();
        }
    }
});

app.route({
    view: 'conversion-new',
    onCreate: ConversionNewPage.init,
    onReady: function () {
        if (mayLoad('conversion-new')) {
            ConversionNewPage.load();
        }
    }
});

app.route({
    view: 'conversion-detail',
    onCreate: ConversionDetailPage.init,
    onReady: function () {
        if (mayLoad('conversion-detail')) {
            ConversionDetailPage.load();
        }
    }
});

const recordViews = ['maintenance-detail'];
recordViews.forEach(function (view) {
    app.route({
        view: view,
        onReady: function () {
            showRecordOrMissing(view);
            // Leaving a details page halfway through an edit must not leave
            // it unlocked, or showing unsaved values, on the next visit.
            lockEditForms($('#' + view));
        }
    });
});

// A New page starts empty on every visit, the wizard on its first step.
['maintenance-new'].forEach(function (view) {
    app.route({
        view: view,
        onReady: function () {
            const section = $('#' + view);
            section.find('form').each(function () {
                resetForm($(this));
            });
            section.find('[data-wizard]').each(function () {
                showWizardStep($(this), 0);
            });
        }
    });
});

app.route({
    view: 'profile',
    onCreate: function () {
        requireMatchingPasswords($('#profileNewPassword'), $('#profileNewPasswordConfirm'));
    }
});

app.run();

// The rule itself, without the redirect: a logged-in user, and an admin for an admin page.
function mayLoad(view) {
    return Auth.isLoggedIn() && (!adminViews.includes(view) || Auth.isAdmin());
}

// Decides whether the user may see a page and, if not, sends them somewhere else.
// This is UX, not security: the backend checks the token and the role on every request.
function canOpen(view) {
    const loggedIn = Auth.isLoggedIn();

    if (authViews.includes(view)) {
        // Someone who is logged in has no use for the login and register pages.
        if (loggedIn) {
            location.hash = '#dashboard';
            return false;
        }
        return true;
    }

    if (!loggedIn) {
        location.hash = '#login';
        return false;
    }

    if (!mayLoad(view)) {
        Utils.toast('You do not have permission to open this page.', 'danger');
        location.hash = '#dashboard';
        return false;
    }

    return true;
}

// Pages with no sidebar item of their own light up the item of their area.
// A page in neither list nor the sidebar (profile, not-found) lights up nothing.
const sidebarAreaOf = {
    'run-new': 'runs',
    'run-detail': 'runs',
    'conversion-new': 'conversions',
    'conversion-detail': 'conversions',
    'maintenance-new': 'maintenance',
    'maintenance-detail': 'maintenance',
    'machine-setup': 'machines',
    'recipe-setup': 'recipes'
};

// The same rule spapp uses to pick the route: the part of the hash before "?".
function currentView() {
    return location.hash.slice(1).split('?')[0];
}

function highlightSidebar(view) {
    const area = sidebarAreaOf[view] || view;
    const links = $('#sidenavAccordion .nav-link');

    links.removeClass('active').removeAttr('aria-current');
    links.filter('[href="#' + area + '"]').addClass('active').attr('aria-current', 'page');
}

function toggleAuthLayout(view) {
    const isAuthPage = authViews.includes(view);

    $('body').toggleClass('pt-auth-page', isAuthPage);
    // A sidebar left open on a phone would leave its dark backdrop over the page.
    if (isAuthPage) {
        $('body').removeClass('sb-sidenav-toggled');
    }
}

// A dialog lives inside its page, but Bootstrap puts the dark backdrop behind
// it on <body>. Leaving the page with a dialog open (the Back button) would
// hide the dialog along with its page and leave the backdrop over the next one.
function closeOpenDialogs() {
    $('.modal.show').each(function () {
        bootstrap.Modal.getInstance(this).hide();
    });
}

// The role class lets CSS hide what the user may not use (.admin-only), and the
// name in the top bar comes from the stored user. Text goes in with .text(), so a
// name containing HTML is shown as characters and never run.
function showUser() {
    const user = Auth.isLoggedIn() ? Auth.getUser() : null;

    $('body').toggleClass('role-admin', Auth.isAdmin());
    $('[data-user-name]').text(user ? user.full_name : '');
}

// The link has href="#login" only so it looks like a link: the token must be
// removed first, or the login page would redirect straight back (canOpen).
$(document).on('click', '[data-logout]', function (event) {
    event.preventDefault();
    Auth.logout();
    Utils.toast('You have been logged out.', 'info');
});

function updateShell() {
    const view = currentView();
    // A redirect changes the hash, which runs updateShell again for the page the user lands on.
    if (!canOpen(view)) {
        return;
    }
    showUser();
    highlightSidebar(view);
    toggleAuthLayout(view);
    closeOpenDialogs();
}

// spapp has no hook that runs on every page change, so the shell listens to
// the same hashchange event itself. The direct call covers the first page,
// which is shown without a hashchange when the address already has a hash.
window.addEventListener('hashchange', updateShell);
updateShell();

// The user saved at login can be out of date: an admin may have changed the name
// or the role since. The backend always reads the real role from the database, so
// this only keeps what the page SHOWS in step with it. A deactivated account gets
// a 401 here, and RestClient sends it to the login page. updateShell() runs again
// so the guard and the role class use the fresh role at once.
if (Auth.isLoggedIn()) {
    RestClient.get('auth/me', function (user) {
        Auth.saveUser(user);
        updateShell();
    });
}

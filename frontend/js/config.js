// Constants shared by the other scripts, so a value like the token key is written once.
const Constants = {
    // The backend folder sits next to the frontend folder, so the API address is
    // worked out from the address of this page. It then works on localhost and
    // after deployment without editing, and never contains a hard-coded host.
    API_BASE_URL: window.location.origin + window.location.pathname.replace(/frontend\/.*$/, 'backend/'),

    // Must match the values of users.role in the database (backend/utils/Roles.php).
    ADMIN_ROLE: 'admin',
    OPERATOR_ROLE: 'operator',

    // The token proves who is logged in. The user is stored next to it because the
    // token holds only the user's id (the role is read from the database on every
    // request), so the name and role shown in the page come from the login answer.
    TOKEN_KEY: 'production_tracker_token',
    USER_KEY: 'production_tracker_user'
};

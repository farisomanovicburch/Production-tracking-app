// Keeps the logged-in user in the browser. localStorage survives a reload,
// so the user stays logged in until the token expires or they log out.
const Auth = {
    saveSession: function (token, user) {
        localStorage.setItem(Constants.TOKEN_KEY, token);
        Auth.saveUser(user);
    },

    // Also used on its own when GET /auth/me brings fresh data (name or role changed).
    saveUser: function (user) {
        localStorage.setItem(Constants.USER_KEY, JSON.stringify(user));
    },

    getToken: function () {
        return localStorage.getItem(Constants.TOKEN_KEY);
    },

    // The token holds only the user's id, so name and role come from the stored
    // user. They are only for deciding what to SHOW: anybody can edit this value
    // in DevTools, and the backend checks the real role in the database anyway.
    getUser: function () {
        try {
            return JSON.parse(localStorage.getItem(Constants.USER_KEY));
        } catch (error) {
            return null;
        }
    },

    clear: function () {
        localStorage.removeItem(Constants.TOKEN_KEY);
        localStorage.removeItem(Constants.USER_KEY);
    },

    // Logged in = there is a token and its expiry time has not passed. Reading
    // "exp" is not verifying the token: the backend does that with the secret.
    // It only saves a request that would be answered with 401 anyway.
    isLoggedIn: function () {
        const token = Auth.getToken();
        if (!token) {
            return false;
        }

        try {
            // A JWT is three base64url parts separated by dots; the middle one is the payload.
            const base64 = token.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
            const payload = JSON.parse(atob(base64));
            if (payload.exp * 1000 > Date.now()) {
                return true;
            }
        } catch (error) {
            // A token that cannot be read is treated like an expired one.
        }

        Auth.clear();
        return false;
    },

    isAdmin: function () {
        const user = Auth.getUser();
        return Auth.isLoggedIn() && user !== null && user.role === Constants.ADMIN_ROLE;
    },

    logout: function () {
        Auth.clear();
        window.location.hash = '#login';
    }
};

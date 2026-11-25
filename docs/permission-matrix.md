# Permission matrix

Who may call what. Written before the code and kept in sync with it: `backend/tests/api/RoleMatrix.php` is the same
table as data, and `RoleMatrixTest` sends a request as an operator and as an admin to every route of the API, so the
server and this page cannot drift apart without a test failing.

## Three questions, in this order

| # | Question | Who answers | Status when the answer is no |
|---|---|---|---|
| 1 | Who are you? Is there a valid token, for an account that is still active? | `AuthMiddleware` | `401` |
| 2 | May your **role** call this endpoint? | `RoleMiddleware` | `403` |
| 3 | Is this **row** yours? (an operator and a run, conversion or maintenance record that somebody else logged) | the service (`updateIfOwner`, `deleteIfOwner`) | `403` |

Only after these come the business rules ("not enough stock", "the end is before the start"), which answer `400`.
A "no" at any step stops the request before the route function runs.

Two principles: **deny by default** (a route that is not in the table has no decision yet, and `RoleMatrixTest` fails
until someone makes one) and **least privilege** (an operator never needs the list of users,
only the names of the people whose rows they can see: `GET /operators`).

## The matrix

| Resource | Operator | Admin |
|---|---|---|
| Machines, machine parameters, machine products | read | create, read, update, delete |
| Products | read | create, read, update, delete |
| Materials, including low stock (`GET /materials/low-stock`) and deliveries (`PUT /materials/{id}/delivery`) | read | create, read, update, delete, record deliveries |
| Recipes, recipe items, recipe products | read | create, read, update, delete |
| Production runs, with their parameter values and material usages | read all, log runs, change or delete **their own** | everything |
| Conversion runs, with their parameter values | read all, log conversions, change or delete **their own** | everything |
| Maintenance records | read all, log maintenance, change or delete **their own** | everything |
| Users (`/users`) | nothing: `403`, also for reading | create, read, update, delete |
| Operator names (`GET /operators`) | read | read |
| Weather (`GET /weather`) | read | read |
| `POST /auth/register`, `POST /auth/login` | public, no token | public, no token |
| `GET /auth/me`, `PUT /auth/me` (name only), `PUT /auth/me/password` | own account | own account |

"read" means every `GET` of that resource. An operator reads other operators' runs on purpose: they are the
reference for the next shift. The role of a user comes from the database on every request, not from the token, so
a change of role or a deactivation counts at once.

## Ownership: whose row is it?

A run, a conversion and a maintenance record carry the `user_id` of whoever logged them (from the token, never from
the body, and it cannot be changed afterwards). An operator may change or delete such a row only when it is theirs;
an admin may change any row. For anybody else the answer is `403` ("This production run belongs to another user.").

The rows under a run or a conversion (parameter values, material usages) have no user of their own: they belong to
the user of their run or conversion, for adding, changing and deleting alike. That matters most for material usages,
because they move the stock.

A row that does not exist is `404` for everybody: the row is loaded first and only then checked, so a `403` is
never a way to ask whether an id exists.

## An admin cannot lose power by their own hand

An admin cannot delete, deactivate or demote their **own** account (`400`): the role is read from the database on
every request, so a demotion counts at once, and the last admin could lock everybody out of user management. Another
admin can still be demoted, deactivated or deleted. Their own name, email and password stay editable
(`PUT /users/{id}`, or `PUT /auth/me` for the name).

## One's own account

Every user changes their own name (`PUT /auth/me`) and password (`PUT /auth/me/password`). These addresses have no id:
the account is the one in the token, so there is no other account to reach and no `403` to answer. An email, role or
`is_active` in the body is ignored. Changing the password needs the current one; a wrong one is `400`, not `401`,
because the caller is logged in. An admin sets anyone's password through `PUT /users/{id}` without knowing the old
one (somebody has to help a user who forgot theirs).

## A new route needs a decision

1. Put the route in one of the five lists of `RoleMatrix`: `ADMIN_ONLY`, `EVERY_USER_READ`, `EVERY_USER_CREATE`,
   `OWNER_OR_ADMIN` or `OWN_ACCOUNT`.
2. Admin-only: add `->addMiddleware(new RoleMiddleware([Roles::ADMIN]))` to the route and document the `403` with
   `new OA\Response(response: 403, ref: '#/components/responses/AdminsOnly')`.
3. Owner or admin: the route calls `updateIfOwner()`, `deleteIfOwner()` or the service's `...IfOwner()` method with
   `Flight::get('user')`, documents the `403` with `ref: '#/components/responses/NotYours'`, and gets a case in
   `OwnershipRoutesTest`.

Forgetting step 1 fails `RoleMatrixTest`; forgetting step 2 fails the sweep that expects `403` for an operator;
forgetting step 3 fails the ownership cases and the Swagger test.

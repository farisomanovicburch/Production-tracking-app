# Permission matrix

Who may call what. Written before the code and kept in sync with it: `backend/tests/api/RoleMatrix.php` is the same
table as data, and `RoleMatrixTest` sends a request as an operator and as an admin to every route of the API, so the
server and this page cannot drift apart without a test failing.

## Three questions, in this order

| # | Question | Who answers | Status when the answer is no |
|---|---|---|---|
| 1 | Who are you? Is there a valid token, for an account that is still active? | `AuthMiddleware` | `401` |
| 2 | May your **role** call this endpoint? | `RoleMiddleware` | `403` |
| 3 | Is this **row** yours? (soon: operators and their own runs, see below) | the service | `403` |

Only after these come the business rules ("not enough stock", "the end is before the start"), which answer `400`.
A "no" at any step stops the request before the route function runs.

Two principles: **deny by default** (a route that is not in the table has no decision yet, and `RoleMatrixTest` fails
until someone makes one) and **least privilege** (an operator never needs the list of users).

## The matrix

| Resource | Operator | Admin |
|---|---|---|
| Machines, machine parameters, machine products | read | create, read, update, delete |
| Products | read | create, read, update, delete |
| Materials, including deliveries (`PUT /materials/{id}/delivery`) | read | create, read, update, delete, record deliveries |
| Recipes, recipe items, recipe products | read | create, read, update, delete |
| Production runs, with their parameter values and material usages | read all, log runs | everything |
| Conversion runs, with their parameter values | read all, log conversions | everything |
| Maintenance records | read all, log maintenance | everything |
| Users (`/users`) | nothing: `403`, also for reading | create, read, update, delete |
| Weather (`GET /weather`) | read | read |
| `POST /auth/register`, `POST /auth/login` | public, no token | public, no token |
| `GET /auth/me` | own account | own account |

"read" means every `GET` of that resource. An operator reads other operators' runs on purpose: they are the
reference for the next shift. The role of a user comes from the database on every request, not from the token, so
a change of role or a deactivation counts at once.

## Not enforced yet

These rules are decided but built in the next commit; this page changes when they are:

- An operator edits and deletes only their **own** runs, conversions and maintenance records, and the rows under
  them. Someone else's row answers `403`; an admin may change any.
- An admin cannot delete, deactivate or demote their own account (`400`).

## A new route needs a decision

1. Put the route in one of the three lists of `RoleMatrix` (`ADMIN_ONLY`, `EVERY_USER_READ`, `EVERY_USER_WRITE`).
2. For an admin-only route, add `->addMiddleware(new RoleMiddleware([Roles::ADMIN]))` to it and document the `403`
   with `new OA\Response(response: 403, ref: '#/components/responses/AdminsOnly')`.

Forgetting step 1 fails `RoleMatrixTest`; forgetting step 2 fails the sweep that expects `403` for an operator.

# Validation rules: browser and server

Every form is checked twice. The browser (`frontend/js/validation.js`, jQuery Validation) shows a mistake at once and
sends no request. The server (`backend/utils/Validator.php` and the services) checks everything again, because anybody
can call the API without the browser. When a rule changes, it changes in both places, the server first.

This table grows with Milestone 5: a form is added when it moves to `validation.js`. The other forms still use the
HTML5 attributes in their view.

## Login (`Validation.RULES.login`)

| Field | Browser | Server |
|---|---|---|
| `email` | `required`, `email` | `required`, text |
| `password` | `required` | `required`, text |
| both together | nothing, it needs the database | the account exists, the password is right, the account is active |

The password rules below are not checked here, on either side: an older password that breaks a newer rule must still
be able to log in.

## Register (`Validation.RULES.register`)

| Field | Browser | Server |
|---|---|---|
| `full_name` | `required`, 2 to 100 characters | the same |
| `email` | `required`, `email`, at most 255 characters | the same, and no other account has it |
| `password` | `required`, `strongPassword` (at least 8 characters, a letter and a number), `maxBytes: 72` | the same, and no NUL byte |
| `password_confirm` | `required`, same as `password` | not sent |

## Profile: details (`Validation.RULES.profileDetails`)

| Field | Browser | Server |
|---|---|---|
| `full_name` | `required`, 2 to 100 characters | the same |

## Profile: password (`Validation.RULES.profilePassword`)

| Field | Browser | Server |
|---|---|---|
| `current_password` | `required` | `required`, and it is the right one |
| `new_password` | `required`, `strongPassword`, `maxBytes: 72` | the same, and no NUL byte |
| `new_password_confirm` | `required`, same as `new_password` | not sent |

## User (`Validation.RULES.user`, admin)

| Field | Browser | Server |
|---|---|---|
| `full_name` | `required`, 2 to 100 characters | the same |
| `email` | `required`, `email`, at most 255 characters | the same, and no other account has it |
| `password` | `required` only for a new user, `strongPassword`, `maxBytes: 72` | the same, and no NUL byte |
| `role` | `required` | `admin` or `operator`; an admin cannot change their own |
| `is_active` | a switch, nothing to check | true or false; an admin cannot deactivate themselves |

## Machine, its products and its parameters

| Form | Field | Browser | Server |
|---|---|---|---|
| `machine` | `name` | `required`, 2 to 100 characters | the same |
| | `code` | `required`, 2 to 20 characters | the same, and no other machine has it |
| | `machine_type` | `required` for a new machine, locked on an edit | the same |
| `machineProduct` | `product_id` | `required` | the same, the product exists and is not linked in this role yet |
| | `role` | `required` | `input` or `output`, and allowed for the machine's type |
| `parameterAdd`, `parameterEdit` | `name` | `required`, at most 100 characters | the same, and unique on the machine |
| | `unit` | at most 20 characters | the same |
| `parameterEdit` | `display_order` | `required`, whole number from 0 | whole number from 0 |

## Product (`Validation.RULES.product`)

| Field | Browser | Server |
|---|---|---|
| `code` | `required`, 2 to 20 characters | the same, and no other product has it |
| `name` | `required`, 2 to 100 characters | the same |
| `width_mm`, `thickness_um` | whole number, 1 to 2147483647 | the same |
| `length_m` | 0.01 to 99999999.99, two decimals | the same range; MySQL rounds further decimals |
| `unit` | `required` for a new product, locked on an edit | `kg` or `pcs`, cannot be changed |
| `description` | at most 255 characters | the same |

## Material and delivery

| Form | Field | Browser | Server |
|---|---|---|---|
| `material` | `name` | `required`, 2 to 100 characters | the same, and no other material has it |
| | `unit` | `required` for a new material, locked on an edit | 1 to 10 characters, `kg` when left out |
| | `supplier` | at most 100 characters | the same |
| | `min_stock_qty`, `stock_qty` | 0 to 999999999.999, three decimals | the same range; MySQL rounds further decimals |
| `delivery` (also on the dashboard) | `material_id` | `required` | the material exists (it is in the URL) |
| | `quantity_kg` | `required`, 0.001 to 999999999.999, three decimals | the same range |

## Recipe, its materials and its products

| Form | Field | Browser | Server |
|---|---|---|---|
| `recipe` | `name` | `required`, 2 to 100 characters | the same, and no other recipe has it |
| | `notes` | at most 255 characters | the same |
| `recipeItem` | `material_id` | `required` | the same, the material exists and is not in the recipe yet |
| | `percentage` | `required`, 0.01 to 100, two decimals | the same range, and all shares together at most 100 % |
| `recipeProduct` | `product_id` | `required` | the same, the product exists and is not linked yet |

Spaces around a text do not count, on both sides: a name `" A "` is one character. The number of decimals is read from
the `step` attribute of the field, which the arrows of a number field need too.

# Validation rules: browser and server

Every form is checked twice. The browser (`frontend/js/validation.js`, jQuery Validation) shows a mistake at once and
sends no request. The server (`backend/utils/Validator.php` and the services) checks everything again, because anybody
can call the API without the browser. When a rule changes, it changes in both places, the server first.

Every form of the app is listed here, by the name of its rules in `validation.js`.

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
| `parameterEdit` | `display_order` | `required`, whole number, 0 to 2147483647 | the same; left out, the parameter goes last |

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

## Production run (`Validation.RULES.runNew`, `runDetail`)

| Field | Browser | Server |
|---|---|---|
| `machine_id`, `product_id`, `recipe_id` | `required` (new run only) | the same; active, and they fit together |
| `batch_total` | `required`, 0.001 to 999999999.999 (new run only) | not sent: the materials are calculated from it |
| `warmup_started_at` | a complete date | a real date, before the start |
| `started_at` | `required`, after the warm-up | the same |
| `stable_at` | after the start | after the start and before the end |
| `ended_at` | `required`, after the start and the stable time | the same |
| `quantity_produced` | `required`, 0 to 999999999.999, three decimals | the same range |
| `scrap_kg` | `required`, the same range | may be left out |
| `net_weight_per_unit_kg` | 0.0001 to 999999.9999, four decimals | the same range |
| `gross_weight_per_unit_kg` | the same range, at least the net weight | the same |
| `notes` | at most 1000 characters | the same |
| each parameter (`parameterValue`) | `required`, -999999999.999 to 999999999.999 | the same, one value for every active parameter |
| each material, new run (`materialUsed`) | empty means not used; otherwise 0.001 to 999999999.999 | the same range, at least one material, enough of it in stock |
| each material, details (`materialUsage`) | `required`, the same range | the same range, enough of it in stock |

The wizard checks one step at a time, because the plugin ignores hidden fields. Save checks all the steps again.

## Conversion (`Validation.RULES.conversionNew`, `conversionDetail`)

| Field | Browser | Server |
|---|---|---|
| `machine_id`, `input_product_id`, `output_product_id` | `required` (new conversion only) | the same; active, and linked to the machine in that role |
| `started_at` | `required` | the same |
| `ended_at` | `required`, after the start | the same |
| `input_kg` | `required`, 0.001 to 999999999.999, at least the output | the same |
| `output_kg` | `required`, 0 to 999999999.999 | the same |
| `bag_count` | `required`, whole number, 0 to 2147483647 | the same |
| `notes` | at most 1000 characters | the same |
| each parameter (`parameterValue`) | as for a run | as for a run |

## Maintenance (`Validation.RULES.maintenanceNew`, `maintenanceDetail`)

| Field | Browser | Server |
|---|---|---|
| `machine_id` | `required` | the same, and the machine exists |
| `maintenance_type` | `required` | one of the known types |
| `started_at` | `required` | the same |
| `ended_at` | `required`, after the start | the same |
| `description` | `required`, at most 1000 characters | the same |
| `notes` | at most 1000 characters | the same |

## List filters (`Validation.RULES.filter`, `runsFilter`)

| Field | Browser | Server |
|---|---|---|
| `from` | a complete date | a real date |
| `to` | a complete date, not before `from` | the same |
| `search` (runs only) | at most 100 characters | the same |

Spaces around a text do not count, on both sides: a name `" A "` is one character. The number of decimals is read from
the `step` attribute of the field, which the arrows of a number field need too.

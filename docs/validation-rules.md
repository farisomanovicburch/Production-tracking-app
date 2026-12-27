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

Spaces around a name do not count, on both sides: `" A "` is one character.

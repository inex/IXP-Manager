---
paths:
  - 'routes/**'
---

# Routes

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## GET requests never change data
A route that creates, changes or deletes anything, or triggers an action such as sending an email, must be `POST`, `PUT`, `PATCH` or `DELETE`. Laravel only checks CSRF tokens on those methods, so any other website can make a logged in user's browser follow a `GET` link or redirect and carry out the action. Being behind a privilege tier does not prevent this. Recording that something was read or downloaded is fine. When you find an existing `GET` route that changes data, point it out.

## Authorize by privilege-tier route files
Put each route in the route file for its required privilege tier; RouteServiceProvider applies the auth and `assert.privilege` middleware per file. Do not attach privilege middleware per route or in controller constructors.

## GPL licence header on PHP files
Every PHP file starts with the IXP Manager GPL v2.0 copyright comment block (current year range). Copy it from a sibling file.

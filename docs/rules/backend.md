# Backend rules (Laravel)

These rules apply to all PHP code in this project. The existing code does not follow all of them yet.

## Request flow

```
Route → Middleware → FormRequest → Controller (ONE service call) → Service → Model scopes → API Resource → Inertia page
```

## 1. Controllers stay thin

A controller method takes the request, calls one service method and returns the result.
No queries, filtering, sorting, pagination or business `if`s. This applies to reads as well as writes.

## 2. Business logic lives in services

- One service per resource: `app/Services/ExpenseService.php`, `LoanService.php`, and so on.
- Services receive validated data and the acting user. They never read `request()` or `Auth::user()`.
- Writing to more than one table goes inside `DB::transaction()`.

## 3. Validation goes in a FormRequest

- Location: `app/Http/Requests/`. Names: `Store<Name>Request`, `Update<Name>Request`.
- Custom error messages go in `messages()`.
- No `$request->validate()` inside controllers.

## 4. Reusable queries are model scopes

If the same `where` chain appears twice, make it a scope.

## 5. Output goes through an API Resource

- Location: `app/Http/Resources/`. Lists use a `ResourceCollection` class.
- Use it for Inertia props, instead of building arrays with `map()` in the controller.
- Return only the fields the page reads.
- Format dates and money inside the resource, in one place.

## 6. Same name for the same job

| Job | Controller method | Service method |
|---|---|---|
| List | `index` | `getListings(array $filters)` |
| One record | `show` / `edit` | `getItem($model)` |
| Create | `store` | `createItem(array $data, User $actor)` |
| Update | `update` | `updateItem($model, array $data, User $actor)` |
| Delete | `destroy` | `deleteItem($model, User $actor)` |

- The class already names the module: `ExpenseService::deleteItem()`, not `deleteExpense()`.
- Child actions are verb + child.
- Boolean methods start with `is`, `has` or `can`.
- Before adding a method, check that a sibling class has no name for the same purpose.

## 7. One resource, one controller

A child action belongs on its parent's controller.

## 8. Security

- Every check is enforced on the server. Hiding a button is not security.
- A user can only read or change their own rows.
- Never write passwords, tokens or API keys to logs or committed files.
- Anything the AI chat proposes is saved only after the user confirms it.

## 9. Settings

- Use `config()` in code, never `env()` outside config files.
- Dates follow the Asia/Karachi timezone; calendar dates use the `PlainDate` cast.

## 10. Database

- Every schema change is a new migration. Never edit one that has already run on the live database.
- Migrations must work on both MySQL (local) and Postgres (live).
- Never run `migrate:fresh`, `db:wipe` or `db:seed` on the live database.

## 11. Style

- Run `vendor/bin/pint --dirty` after changing PHP.
- Type hints and return types on every method.
- TitleCase for Enum keys.
- Prefer PHPDoc blocks over inline comments; inline comments only for a non-obvious why (max 4 to 5 words).

## 12. Tests

- `php artisan test` passes before work is called done.

## 13. Tinker

- For debugging only. Do not create or change models without the user's approval.
- Single quotes around `--execute`, double quotes for PHP strings inside.

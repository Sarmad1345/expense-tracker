# Frontend rules (Vue + Inertia)

The existing pages do not follow all of these yet. The project stays on Inertia: controllers pass props to Vue pages.

## 1. Where files go

| What | Where |
|---|---|
| Pages | `resources/js/pages/<module>/` |
| Used by one module only | `resources/js/pages/<module>/components/` |
| Used by two or more modules | `resources/js/components/` |
| Reusable logic | `resources/js/composables/` |
| Shared types | `resources/js/types/` |

Check for an existing component before writing a new one.

## 2. Every list page has the same layout

Header (title, short description, primary button top right), then filters, table, pagination.

- Tables show an empty-state message when there are no rows.
- Lists are paginated on the server.
- Search waits 300 ms after typing stops.
- Filters and page number stay in the URL.

## 3. Page, table and form are separate

`Index.vue` holds filters and pagination; the table and the form are components.
Create and edit share one form component.

## 4. Forms

- Use Inertia's `useForm()`.
- Disable the submit button while `form.processing`.
- Show each field's error under it with `InputError`.
- The server is the real validator; do not duplicate complex rules in the browser.

## 5. Deleting

- Always ask first with a `ConfirmDialog` component. Never the browser's `confirm()`, never a single click.
- The message says what will happen and whether it can be undone.

## 6. Feedback

- Every successful action shows a flash message.
- Every button that does something invisible shows it happened.

## 7. Shared components

Reuse these; create one when a second module needs it: `PageHeader`, `DataTable`, `Pagination`, `ConfirmDialog`, `StatCard`, `InputError`, and everything in `components/ui/`.

## 8. Look

- Use the `components/ui` buttons and inputs; do not rebuild them with raw classes.
- Light and dark themes must both work.
- Icons come from `lucide-vue-next`; no pasted SVG in pages.
- Icon-only buttons need `title` and `aria-label`.

## 9. TypeScript

- `<script setup lang="ts">` in every component.
- Type all props. Types used by more than one file go in `types/`.

## 10. Style

Run `npm run format` with the project's `.prettierrc`.

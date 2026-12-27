# Sikaira foundation design (approved 2026-12-26)

Laravel 13 modular monolith: Blade, Tailwind 4, Alpine, MySQL 8.

## Decisions
- Spatie laravel-permission 8 is the only roles system; `users` has no `role` column.
- Hand-written auth (register, login, logout, password reset) instead of Breeze, to keep Tailwind 4.
- Dev database `db_sikaira`, test database `db_sikaira_testing`.
- Roles: super_admin, admin, content_manager, question_manager, reviewer, student. The matrix lives in `RolesAndPermissionsSeeder`.
- Only super_admin may change roles/permissions, delete users or edit settings.

## Data integrity
- Attempt answer rows are created when the attempt starts, with a snapshot of marks and negative marks.
- Composite FK `(selected_option_id, question_id)` ties an answer's option to its question.
- One in-progress attempt per user and exam: generated column plus unique index.
- A bookmark is a question or a material (CHECK), never both.
- Foreign keys restrict hard deletes of anything results depend on.
- A topic must belong to the chosen subject (model check).

## Out of scope
AI tables and packages, admin CRUD screens, practice and exam-taking UI.

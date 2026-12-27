# Sikaira: guide for coding agents

AI-powered examination preparation platform (Loksewa Nayab Subba first, any examination later). Everything is already installed; do not re-run installers. Setup steps are in `README.md`. Laravel Boost guidelines are in `CLAUDE.md`.

## Installed versions

PHP 8.4, Laravel 13.49, MySQL 8.0, spatie/laravel-permission 8.6, Laravel Boost 2.11, PHPUnit 12.5, Pint 1.33, Tailwind CSS 4.3, Alpine.js 3.17, Vite 8.4. Served by Laravel Herd at `http://sikaira.test`.

## Working rules

- The owner does all commits and GitHub work. Do not commit or push.
- Do not reset the development database (`db_sikaira`). Tests use `db_sikaira_testing`.
- Run `php artisan test --compact` and `vendor/bin/pint --dirty` after changes.
- Change dependencies only with approval.
- Add new migrations; do not edit ones that have run.

## Architecture

- Modular monolith: Blade views, thin controllers, Form Requests, policies, services for multi-step writes.
- Roles and permissions come only from Spatie and are defined only in `RolesAndPermissionsSeeder`. Permission names are `module.action`. There is no `role` column.
- Never hardcode examination names in application logic.
- Do not couple academic or examination code to an AI provider. AI is a later phase.

## Invariants

- Hierarchy: examination → levels → subjects ↔ chapters → topics. A subject is shared between levels through `exam_level_subject` (which holds its order); its chapters and topics are shared too. Chapters and topics are optional on questions and materials.
- Write academic records through `AcademicService`: it owns slugs, ordering, level links and the rules for deleting and moving records.
- Filter anything students see with the models' `visible()` scope: an inactive parent hides its children.
- Read the question bank through `QuestionCatalogue`. A question's status is derived (`Question::state()`), never stored.
- Academic placement (subject, chapter, topic, levels) belongs to the question version, not the question. Wording is bilingual (`_ne` / `_en`); at least one is required.
- Pass `revision` from editors into `QuestionService` so stale saves are refused. Tags are the only part of a question that applies without versioning.
- Question images are private, immutable `question_media` rows: never overwrite a file or expose it on a public disk.
- Question text is plain text with optional TeX; never render it unescaped.
- Write questions only through `QuestionService`. Published and rejected versions, with their options and levels, are immutable; editing creates a new version.
- Workflow is Draft → In review → Published. Send back returns to draft, reject closes the version; both need a comment. Review and archive actions pass `revision`.
- `question_histories` is append-only and written in the same transaction as the action. Questions are archived, never deleted.
- A mock exam entry pins `question_version_id`; publishing or archiving a question never changes an existing exam.
- Write mock exams only through `MockExamService` and pass `revision`. Only a draft nobody has attempted may change; publication rules live in `MockExamValidator` (see `docs/mock-exams.md`).
- Students get question images only through their own attempt (`student.attempts.image`) or a question they may practise now (`student.practice.image`).
- Record practice answers only through `PracticeService`. A page shows the correct answer and explanation only after that student has checked an answer.
- Never mass-update or delete `question_versions` or `question_options` with query builder calls: the locks run on model events.
- Show students questions only through `StudentQuestionResource` before submission, and `AttemptReviewResource` after.
- Write attempts and scores only through `AttemptService`. An attempt reads its own snapshot (version, marks, duration, pass marks, order), never the live mock exam.
- What a student may practise is decided only by `PracticeQuestions`; an inactive parent hides its questions.
- Write learning materials only through `MaterialService`: only a draft may change. Files are private PDFs; students get them only for materials in the `visible()` scope.
- Change roles from application code only through `UserRoleService`.
- Staff and student pages require a verified email.

# Mock examinations

Administration of timed papers built from the question bank. Screens are under **Examination Management**. Students cannot sit exams from the application yet.

## Access

Super Admin and Admin only.

| Permission | Allows |
|---|---|
| `mock_exams.view` | List, overview, preview |
| `mock_exams.create` | Create, duplicate |
| `mock_exams.edit` | Settings and questions of a draft |
| `mock_exams.publish` | Publish, unpublish |
| `mock_exams.delete` | Archive, restore, archived list |

## Lifecycle

| Status | Meaning |
|---|---|
| Draft | Editable, unless it has been attempted |
| Published | Students may attempt it; settings and questions are locked |
| Archived | Out of use; no new attempts |

- Unpublishing returns an exam to draft, and only while nobody has attempted it.
- An attempted exam never becomes editable again. Restoring it gives a locked draft that can be published unchanged.
- An attempt already in progress can still be submitted after its exam is archived.
- Exams are not deleted from the screens. Archive the ones you no longer want.

## Questions

- Each entry pins one published version. A newer version never changes an exam; a draft offers **Use the latest version**.
- A question can be added if it is published, not archived, set for the exam's level and not already in the exam.
- New entries take the question's own marks. Negative marks are the exam's deduction percentage of those marks, and are recalculated when the percentage changes.
- **Add questions** picks by hand. Ticks are kept for one page at a time.
- **Random fill** takes a number of questions per rule (subject, chapter, topic, difficulty; up to 20 rules). Questions are added to those already there, never twice. If any rule cannot be met, nothing is added. Rules are not stored.

## Publishing

A draft's page lists whatever blocks publication:

- the level or examination is inactive;
- duration, total marks, question count or deduction is missing, or pass marks exceed the total;
- the number of questions or the sum of their marks differs from the settings;
- a question is archived, not set for the level, filed under an inactive or removed subject, chapter or topic, or has marks or negative marks that do not fit.

An older version that has since been replaced is allowed: the exam keeps what it was given.

## Duplicate

Makes a new draft with the same settings, versions, order and marks. Archived questions are left out, and the copy's page shows what is then missing.

## For developers

- `MockExamService` is the only writer. Every action on an existing exam locks it; changes also check `revision`, so a stale page is refused.
- The lock on published and attempted exams is enforced in the service, not by model events. Writing through the models bypasses it.
- `MockExamValidator` is the single list of publication rules. `QuestionDistribution` does random selection.
- `AttemptService::start()` locks the exam row, so an exam cannot be unpublished while an attempt is being created.
- The arrange form sends only changed fields, because two per question would pass PHP's `max_input_vars` (1000) on a long paper.

## Not built

- Availability dates, shuffling of questions or options, and access restrictions.
- Question types other than single choice; sections within a paper.
- Student exam and result screens.

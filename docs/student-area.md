# Student area

Pages under `/student`. The interface is English; content may be Nepali, English or both.

## Access

Every route needs a signed-in, verified user with the `student` role, and most also need a permission. `tests/Feature/StudentAccessTest.php` reads the routes from the router and checks guests, staff and unverified students against all of them.

| Pages | Permission |
|---|---|
| Dashboard, profile | role only |
| Examinations, syllabus, learning materials, progress | `learning.view` |
| Practice | `practice.attempt` |
| Mock examination details | `exams.attempt` |
| Bookmarks | `bookmarks.manage` |
| Results (placeholder) | `results.view` |

## What students can see

Each list and each single page applies the same rule, so a hidden record is "not found" even by direct address.

| Content | Shown when |
|---|---|
| Subjects, chapters, topics | The record and everything above it are active (`visible()` scopes) |
| Practice questions | `PracticeQuestions` allows it: published, placed under visible records. Includes questions used in published mock exams |
| Mock examinations | Published, not archived, level visible. Details only; no questions |
| Learning materials | Published, not archived, subject, chapter and topic active |

## Answers

A practice page shows the correct answer and explanation only after that student has checked an answer. `PracticeService` records each check and refuses an option from another question or a version that has since changed.

## Files

Question images and material PDFs are on the private `local` disk and are sent only through controllers that repeat the visibility check.

## Numbers on the dashboard and progress pages

Counted from the student's own practice answers, studied topics and bookmarks. Nothing is estimated. "Correct" uses the latest answer to each question. Dates use `sikaira.timezone` (default `Asia/Kathmandu`).

## Learning materials (staff)

**Academic Management → Learning materials**, with the `materials.*` permissions. A material is text, a PDF, or both. Draft → Published → unpublish to change. Archived materials are kept and can be restored as drafts.

Uploads are PDF only, up to `MATERIAL_MAX_KILOBYTES` (default 10240). PHP's `upload_max_filesize` and `post_max_size` must be at least as high. Files are not scanned for viruses.

## Not built yet

Sitting a mock examination (timer, submission, scoring), results, analytics and AI features.

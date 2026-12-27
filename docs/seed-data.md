# Seed dataset

A syllabus-based dataset for **Loksewa Nayab Subba (Non-Technical)**, Nepal Administration Service, General Administration Group.

## Syllabus source

- Public Service Commission syllabus approved **2081/03/20 BS**, applicable from fiscal year 2081/82.
- [loksewaplus.com PDF](https://www.loksewaplus.com/syllabus/nayab-subba.pdf): the text is in a legacy Preeti font and **could not be extracted**, so nothing was checked against it.
- [getpragati.com](https://getpragati.com/syllabus/nayab-subba) ([Nepali](https://getpragati.com/ne/syllabus/nayab-subba)): the source actually used. It is a third-party retyping of the PDF, not an official copy.
- That page reports news of a revised scheme dated 2082/10/19. It was not verified. **Check psc.gov.np before relying on the dataset.**

## Running the seeders

```powershell
php artisan migrate
```
```powershell
php artisan db:seed
```

The seeders only add what is missing, so running them again changes nothing. They never delete or overwrite.

| Seeder | Creates | Where it runs |
|---|---|---|
| `RolesAndPermissionsSeeder` | Roles and permissions | Everywhere |
| `ExaminationSeeder` | Examination and three levels | Everywhere |
| `AcademicStructureSeeder` | Subjects, chapters, topics | Everywhere |
| `DevelopmentUserSeeder` | Demo accounts | `APP_ENV=local` |
| `AdminSeeder` | The `ADMIN_*` super admin | Everywhere |
| `QuestionTagSeeder` | Tags | `APP_ENV=local` |
| `QuestionBankSeeder` | 100 published questions | `APP_ENV=local` |
| `QuestionWorkflowSeeder` | 8 workflow examples | `APP_ENV=local` |
| `MockExamSeeder` | 2 mock exams | `APP_ENV=local` |

The demo seeders also run individually in `testing`, and refuse any other environment.

To run one:

```powershell
php artisan db:seed --class=QuestionBankSeeder
```

Data lives in `database/seeders/data/`.

## Development-only data

Accounts, tags, questions, workflow examples and mock exams are demo data for a local machine. Do not copy them to production. Only the roles, examination and academic structure are meant for a real server.

## Demo accounts

Password for all of them: `Sikaira-Dev-2026!`, or `DEV_SEED_PASSWORD` if set before first seeding. An account that already exists is left untouched and gets no role.

| Email | Role |
|---|---|
| superadmin@example.com | super_admin |
| admin@example.com | admin |
| content@example.com | content_manager |
| questions@example.com | question_manager |
| reviewer@example.com | reviewer |
| sita.student@example.com, ramesh.student@example.com, anita.student@example.com, bikash.student@example.com, pramila.student@example.com, deepak.student@example.com, sunita.student@example.com | student |
| niroj.student@example.com | student, email not verified |

All names are fictional.

## Academic hierarchy

| Level | Subject (code) | Chapters | Topics |
|---|---|---|---|
| Stage I – Preliminary | General Knowledge (`NASU-GK`) | 11 | 30 |
| | General Mental Ability Test (`NASU-GMAT`) | 3 | 17 |
| Stage II – Main Written | Paper II: Contemporary Studies and Public Service Management (`NASU-P2`) | 3 | 41 |
| | Paper III: General Administration Group (`NASU-P3-GA`) | 3 | 40 |
| Final – Skill Test and Interview | Computer Skill Test (`NASU-CST`) | 0 | 0 |
| | Interview (`NASU-INT`) | 0 | 0 |

Chapters are the syllabus units (Stage I) and sections (Stage II). The syllabus lists nothing under the final stage.

Exam scheme (marks, pass marks, duration, negative marking) is recorded in level and subject descriptions; the schema has no separate columns for it.

## Questions

100 published Stage I questions, bilingual with explanations, 2 marks each, 0.4 negative. Each chapter holds twice its weight in one paper.

| General Knowledge chapter | Count | General Mental Ability chapter | Count |
|---|---|---|---|
| The Universe | 2 | Verbal reasoning | 12 |
| World Geography | 4 | Numerical reasoning | 16 |
| Geography of Nepal | 8 | Non-verbal reasoning | 12 |
| World History | 2 | | |
| History of Nepal | 4 | | |
| Social and Cultural Condition | 8 | | |
| Economy and Development | 6 | | |
| Health, Science and Technology | 6 | | |
| Ecosystem and Environment | 6 | | |
| International Relations | 4 | | |
| Current Affairs | 10 | | |
| **Total** | **60** | **Total** | **40** |

Difficulty: **30 easy, 50 medium, 20 hard**.

## Workflow examples

Tagged `Workflow Demo`, all General Knowledge, written by the question manager and reviewed by the reviewer.

| Question | State |
|---|---|
| Phewa Lake | Incomplete draft |
| Smallest district | Draft ready to submit |
| Present Constitution | In review |
| Sagarmatha announcement | Sent back to draft, with comment |
| Biggest lake | Rejected (ambiguous wording, on purpose) |
| Number of local levels | Published, with a newer draft |
| Development regions | Published, then archived |
| National bird | Archived, then restored |

## Mock exams

Two non-overlapping papers of 30 GK and 20 mental ability questions, 100 marks, pass 45, 45 minutes, each entry pinned to its published version.

- Model Set 1: published.
- Model Set 2: draft.

## Known limitations

- A question is recognised by its exact wording (no code column exists). If someone rewrites **both** languages of an unpublished seeded draft, re-seeding creates the original again.
- Renaming a seeded chapter or topic makes re-seeding create it again, and the question seeders then place new questions under the recreated one.
- No Stage II questions: the only question type is single choice, and Papers II and III are written answers.
- No figure images, so non-verbal items use text symbols.
- Level II GK formats named by the syllabus (matching, cause and effect and so on) are not represented.
- No attempts, results or progress records are seeded.
- A database seeded before this dataset keeps its old `Loksewa` / `Nayab Subba` records; remove them in the admin screens if unwanted.

## Needs manual verification

A subject expert should review all wording and answers before students rely on them. In particular:

- **Current affairs** (10 questions, events of 2023–2024, plus the LDC graduation date set in 2021). The graduation question asks for the scheduled date; confirm nothing has changed it.
- **Census 2021 figures**: 124 mother tongues, 142 castes and ethnic groups.
- **Local levels** (753), the **Sixteenth Plan** period, Lumle as the wettest of the listed places, and the hydropower potential estimate.
- **Nepali wording** of all questions and of the chapter and topic names.

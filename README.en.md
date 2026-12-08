# College gradebook built with Laravel and Filament

[Русская версия](README.md)

![The teacher's journal: students, lessons and marks in one table](https://raw.githubusercontent.com/Mu7ic/laravel-college-journal/main/art/journal.jpg)

An electronic gradebook for a college: a teacher puts marks and absences straight into a table,
a student sees their own results, and the academic office gets the group statement and a list
of students who need help. It is built with Laravel 13 and Filament 5 and shows how such
projects handle three roles, a journal that closes after a deadline, a history of corrections
and reports.

**Demo:** [journal.devfolio.su](https://journal.devfolio.su). Sign in with one click as a
teacher, a student or the academic office. The data is shared by all visitors and is reset
every night. The interface is in Russian.

## Features

- **Journal.** A "students × lessons" table with a tab per month. A mark is typed into a cell
  and saved when the cursor leaves it; Enter and the arrow keys move to the next row. Besides
  a mark, a cell accepts `н` (absent), `у` (absent for a valid reason) or `н4` when the lesson
  was made up.
- **Lessons.** Date, type, topic and homework. Types: lecture, practice, lab work, test and
  exam.
- **Average and final mark.** A test counts twice and an exam three times. The final mark is
  the average rounded half up: 3.5 becomes 4.
- **Closing the journal.** A teacher can change marks for 7 days after the lesson. After that
  the cell is closed for them and only the academic office can correct it.
- **History of corrections.** Every change of a mark is recorded: who, when, the old and the
  new value. Corrected marks are listed under the journal.
- **Group statement.** Every student against every subject: final mark, average, absences and
  debts. Exports to a CSV file that Excel opens without choosing an encoding.
- **Years, semesters and forms of study.** A group studies full-time (3 years) or part-time
  (4 years); the lengths are set in the config. A year has two semesters and every journal
  belongs to one of them: the statement and the student cabinet switch between semesters, and
  the dashboard counts the current one only.
- **Student cabinet.** The journal of the student's own group, read-only: every student against
  every subject of the semester, and each subject lesson by lesson. The student's own row is
  highlighted. Instead of a count of debts it only says whether the semester is passed.
- **Dashboard.** The academic office sees the average mark and attendance across the college,
  a comparison of journals and the students who need attention. A teacher sees the same for
  their own journals plus the lessons that still have no marks.

## Screenshots

![Group statement with final marks and debts](https://raw.githubusercontent.com/Mu7ic/laravel-college-journal/main/art/statement.jpg)

![Student cabinet: the journal of the group across all subjects](https://raw.githubusercontent.com/Mu7ic/laravel-college-journal/main/art/student.jpg)

![Academic office dashboard: average mark, attendance and journals compared](https://raw.githubusercontent.com/Mu7ic/laravel-college-journal/main/art/dashboard.jpg)

## Roles

| | Student | Teacher | Academic office |
|---|---|---|---|
| Journal of their own group and homework | read-only | — | — |
| Journal | — | own subjects only | all |
| Marks after the journal has closed | — | — | corrects |
| Statement | — | groups they teach or curate | all groups |
| Groups, students, subjects, teaching load | — | — | manages |

Access is checked in policies and queries, not only by hiding menu items, so a teacher cannot
open someone else's journal by a direct link and a student never sees other students' marks.

## Installation

Requires PHP 8.3 or newer, Composer and Node.js.

```bash
git clone https://github.com/Mu7ic/laravel-college-journal.git
cd laravel-college-journal
composer setup
php artisan db:seed
php artisan serve
```

SQLite is used by default; another database can be set in `.env`. After `db:seed` there is an
academic office account `office@example.com`, a teacher `teacher@example.com` and a student
`student@example.com`, all with the password `password`.

### With Docker

```bash
cp .env.example .env    # set APP_KEY, APP_URL and, if you like, JOURNAL_DEMO=true
docker compose up -d --build
```

The journal opens at http://localhost:8080 (change the port with `JOURNAL_HTTP_PORT`). The
SQLite database lives in the `storage` volume; the first start creates the tables and, in demo
mode, the data. A separate container runs the scheduler.

## Settings

All values live in `config/journal.php` and are set through `.env`.

| Variable | Default | What it does |
|---|---|---|
| `JOURNAL_MIN_SCORE`, `JOURNAL_MAX_SCORE` | 2 and 5 | The marking scale. Use 1 and 10 for a ten-point scale |
| `JOURNAL_PASS_SCORE` | 3 | A final mark below this is a debt |
| `JOURNAL_EDIT_DAYS` | 7 | Days after the lesson during which a teacher can change marks |
| `JOURNAL_LESSON_HOURS` | 2 | Academic hours in one lesson, for the teaching load |
| `JOURNAL_FULL_TIME_YEARS` | 3 | Years of study for a full-time group |
| `JOURNAL_PART_TIME_YEARS` | 4 | Years of study for a part-time group |
| `JOURNAL_DEMO` | false | Demo mode |

## Demo mode

`JOURNAL_DEMO=true` turns on one-click sign-in, the banner at the top and a nightly database
reset at 04:00 (it needs `php artisan schedule:work` or cron running). Accounts cannot be
changed on the demo. Keep `JOURNAL_DEMO=false` on a real installation.

## Development

```bash
php artisan test
vendor/bin/phpstan analyse
vendor/bin/pint
```

PHPStan runs at the maximum level.

## Author

Written by [Mu7ic](https://devfolio.su). I build record-keeping systems, client portals, admin
panels and integrations with Laravel. If you need a system for your own process, get in touch
through [devfolio.su](https://devfolio.su/contact).

## License

MIT, see [LICENSE](LICENSE).

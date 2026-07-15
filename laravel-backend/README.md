# Smart Discussion Forum — Laravel Backend & Web Client

Implements the Laravel Backend Subsystem, Web Client Subsystem, and an embedded
version of the Intelligence Subsystem described in the G-8 Software Design
Document (Section 3). Serves both the browser dashboard (Blade views) and the
REST API consumed by the Java Desktop Client (Appendix B).

## What's implemented

| SDD Interface | Class | Notes |
|---|---|---|
| IUserManager | `Auth\RegisterController`, `Auth\LoginController`, `Auth\OnboardController` | register/login/onboard, real bcrypt hashing, Sanctum bearer tokens for the desktop client |
| IForumManager | `TopicController` | createTopic, postMessage (blacklist-scanned), filterTopic, exportToPDF, forwardToSocial |
| INotificationService | `Services\NotificationService` | online push vs. PENDING queue for offline sync |
| IQuizManager | `QuizController` | createQuiz, publishQuiz, timed attempt with late-joiner remaining-time rule, auto-submit, generateReport |
| ISyncManager | `SyncController` | syncOnReconnect, saveOffline (desktop SQLite queue flush) |
| IAnalyticsEngine | `AnalyticsController`, `Services\MLClassifier` | getGroupStatistics, classifyTopic, recommendTopics |
| Blacklist Engine | `Services\BlacklistEngine` | content scan, 2-warning escalation, auto-blacklist, inactivity sweep |
| Forgot Password | `Auth\ForgotPasswordController` | real Laravel password-broker flow (not in Appendix B originally — added so the feature works end-to-end) |
| Selective communication | `Topic::excludedUsers()`, `TopicController` | topic creators can exclude specific group members from a conversation (SDD 1.2) — excluded members can't see or reply to that topic |
| Participation tracking | `users.participation_score`, `MemberController@index` | posts (+2) and quiz completion (+5 + score) accumulate a score; the Members page ranks everyone and flags "🔥 Most Active" / "💤 Dormant" |
| Flood control | `BlacklistEngine::isFlooding()` | 5+ posts in 5 minutes triggers a warning, addressing "excessive/irrelevant" posting |
| AI question generation | `Services\AiQuizGenerator`, `QuizController@generateQuestions` | lecturers type a topic on the quiz-create screen and get draft MCQs back (Anthropic API; falls back to an offline template bank if `ANTHROPIC_API_KEY` isn't set) |

Web routes: `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`,
`/onboard`, `/dashboard`, `/discussions`, `/quizzes`, `/analytics`, `/members`.

API routes (bearer token, matches Appendix C): `/api/register`, `/api/login`,
`/api/onboard`, `/api/dashboard/summary`, `/api/topics/*`, `/api/quizzes/*`,
`/api/groups/{id}/stats`, `/api/sync/*`.

## Requirements

- PHP 8.2+
- Composer
- MySQL 8 (this app is built around `database/schema.sql`, which is MySQL-specific — JSON columns, ENUMs, etc.)
- Node.js only if you want to recompile CSS/JS — none is required, `public/css/theme.css`
  and `public/js/app.js` are plain files with no build step.

## Database setup — import first, then migrate

**The database structure is now defined by `database/schema.sql`, not by Laravel's
migrations.** That file already creates every domain table (`users`, `courses`,
`enrollments`, `attendance`, `grades`, `groups`, `topics`, `posts`, `quizzes`,
`quiz_attempts`, `marks`, `blacklists`, `notifications`, `topic_exclusions`) with
its own sample data. Laravel's migrations now only add the handful of
framework-support tables that schema doesn't include (`sessions`, `cache`,
`jobs`, `personal_access_tokens`, `password_reset_tokens`).

```bash
# 1. Create and import the authoritative schema (creates the DB itself, so no
#    separate CREATE DATABASE step needed)
mysql -u root -p < database/schema.sql

# 2. Fix the sample users' password hashes so they can actually log in
#    (schema.sql ships placeholder, non-functional hash strings)
mysql -u root -p Smart_Discussion_Forum < database/fix_password_hashes.sql

# 3. Install PHP deps and configure .env
composer install
cp .env.example .env
php artisan key:generate
# Make sure .env has: DB_DATABASE=Smart_Discussion_Forum   (exact case)

# 4. Add ONLY the framework support tables (sessions/cache/jobs/tokens) -
#    this will NOT touch your imported schema
php artisan migrate

php artisan storage:link
php artisan serve
```

Visit `http://127.0.0.1:8000`. Every account from `schema.sql` logs in with
password **`password`** after step 2 above, e.g.:

- `olivia.grant@forum.edu` — Administrator
- `sarah.chen@forum.edu` / `ahmed.khan@forum.edu` — Lecturers
- `alice.wong@student.edu`, `bob.martinez@student.edu`, etc. — Students
  (`frank.osei@student.edu` is pre-seeded as BLACKLISTED, `emma.dubois@student.edu` as PENDING onboarding — useful for testing those flows)

If you ever need to start over: re-run step 1 (it starts with `DROP DATABASE IF
EXISTS`), then steps 2 and 4 again.

## Opening this project in VSCode

1. Install the extensions: **PHP Intelephense**, **Laravel Blade Snippets**,
   **Laravel Extra Intellisense** (optional, gives route/view autocomplete).
2. `code fullstack/laravel-backend` to open this folder directly (not the
   `fullstack` parent — VSCode should treat `laravel-backend` as the project root).
3. Open a terminal in VSCode (`` Ctrl+` ``) and run the setup commands above.
4. `php artisan serve` and open `http://127.0.0.1:8000` in your browser, or
   install the **PHP Debug** extension + Xdebug if you want breakpoints.

## Opening this project in IntelliJ IDEA

**Important:** IntelliJ IDEA **Community** edition has no PHP support at all —
you need **IntelliJ Ultimate** with the PHP plugin enabled (Settings → Plugins
→ PHP) to open `laravel-backend` as a PHP/Laravel project. If you only have
Community edition, use it for `desktop-client` (the Java/Maven project, which
Community handles natively) and use VSCode or PhpStorm for `laravel-backend`.

If you do have Ultimate:
1. **File → Open** → select `fullstack/laravel-backend`.
2. **Settings → PHP** → set the interpreter to your local PHP 8.2+ binary.
3. **Settings → PHP → Laravel** (or install the *Laravel Plugin* if prompted) for
   route/Blade/Eloquent autocomplete.
4. **Settings → Databases** (or the Database tool window) → add a MySQL data
   source pointing at `Smart_Discussion_Forum` so you can browse tables/run
   queries from inside the IDE.
5. Add a **PHP Built-in Server** run configuration pointing at `public/`, or
   just use the integrated terminal for `php artisan serve`.

For the Java desktop client specifically: **File → Open** → select
`fullstack/desktop-client` → IntelliJ will detect the `pom.xml` and import it
as a Maven project automatically; run via the Maven tool window
(`javafx:run`) or `mvn clean javafx:run` in the terminal.

## Real-time messaging & scheduled jobs

- Broadcasting defaults to Pusher (SDD 3.1.2/3.1.3). Fill in `PUSHER_*` in
  `.env` and uncomment the `broadcast()` call in `NotificationService::send()`
  to enable live WebSocket push; without it, notifications still work via
  polling/page reloads and the offline PENDING queue.
- `php artisan schedule:work` runs the daily inactivity sweep
  (`Services\BlacklistEngine::checkInactivity()`) and blacklist expiry check —
  wire this into a cron entry (`* * * * * php artisan schedule:run`) in
  production.

## Notes on scope

This was generated in a sandboxed environment without PHP, Composer, or
network access, so it could not be composer-installed or executed here —
please run the commands above on your machine and report back anything that
doesn't come up cleanly. The code follows the entities, methods, and error
states specified in SDD Sections 4 and 5 as closely as Eloquent/Laravel
conventions allow; a few implementation details (password reset endpoints,
concrete blacklist keyword list, ML classifier heuristic) were not specified
in the SDD and were filled in reasonably — see inline comments marked with
"not in the SDD's original..." for exactly where.

### Aligning the code to `database/schema.sql`

Your generated schema uses different column names than the app originally
did (`password_hash` not `password`, `is_read` not `read`,
`time_limit_minutes` not `time_limit`, no `auto_submit`/timestamp columns on
`quiz_attempts`/`marks`), and adds a whole Student Management layer
(`courses`, `enrollments`, `attendance`, `grades`) the forum code didn't know
about. All of that has been reconciled:

- `User::getAuthPassword()` is overridden so Laravel's auth guard reads
  `password_hash` transparently — login/register/password-reset all write to
  that column now (this fixed a real bug where registration was silently
  writing to a non-existent column).
- `Quiz::normalizedQuestions()` reads **either** your schema's sample-data
  question shape (`{q, options, answer}`) **or** this app's own shape
  (`{question, options, correct_index, marks}`), so the pre-seeded quizzes in
  `schema.sql` are attemptable out of the box alongside anything created
  through the quiz-builder UI.
- `Course`, `Enrollment`, `Attendance`, `Grade` models + a new **Courses**
  section (sidebar → Courses) expose enrollment, attendance %, and grade
  averages per course, with lecturer/admin forms to mark attendance and
  record grades.
- Models with no timestamp columns in your schema (`quiz_attempts`, `marks`)
  have `$timestamps = false` set so Eloquent doesn't try to write
  nonexistent `created_at`/`updated_at` columns.

### About the "Register here" link not working

I couldn't reproduce this in the standalone HTML prototype (traced the click
handler through manually — it's wired correctly). The most likely real cause,
now fixed: the old migrations tried to `CREATE TABLE users` again on top of
the one your `schema.sql` already created, which fails and aborts the whole
migration batch **before** it reaches the `sessions` table — and every page
that touches a session (which includes rendering the CSRF token on the
register/login forms) then 500s. Migrations no longer touch `users` at all
(see `0001_01_01_000000_create_users_table.php`), so `php artisan migrate`
should now complete and create `sessions` correctly. If it still doesn't work
after re-running the DB setup steps above, send me the exact error from
`storage/logs/laravel.log` and I'll fix it directly.

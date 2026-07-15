# Smart Discussion Forum — Full Stack Delivery

Two applications sharing one database, per the G-8 SDD architecture (Fig. 3.1):

```
fullstack/
├── GIT_AND_DEPLOY.md   How to push this from VS Code to GitHub, then deploy
├── laravel-backend/    Laravel Backend + Web Client (login, register, forgot
│   ├── database/       password, dashboard, discussions, courses, quizzes,
│   │   ├── schema.sql          ← the authoritative DB structure + sample data
│   │   └── fix_password_hashes.sql  ← run after importing schema.sql
│   └── ...              members, analytics) + REST API for the desktop client
└── desktop-client/     Java GUI Subsystem (JavaFX) - offline-capable desktop app
                        with its own Login/Registration/ForgotPassword/Dashboard
```

## Deployment order

1. **Import the database first**: `database/schema.sql` then
   `database/fix_password_hashes.sql` — see `laravel-backend/README.md`'s
   "Database setup" section. This is the authoritative schema (courses,
   enrollments, attendance, grades, groups, topics, quizzes, etc.) —
   Laravel's own migrations only add framework tables on top of it.
2. **Stand up the backend** — `composer install`, configure `.env`, `php
   artisan migrate`, `php artisan serve`. The web dashboard is then fully
   usable on its own.
3. **Point the desktop client at it** — open `desktop-client/README.md`,
   set the backend base URL in `ApiClient.java`/config, then
   `mvn clean javafx:run` (or `mvn package` for a distributable jar).

## What's fully wired end-to-end right now

- Registration → onboarding rules screen → dashboard (web + API), for
  Student/Lecturer/Administrator roles
- Login with blacklist lockout, "remember me", bearer-token issuance for the
  desktop client
- Forgot / reset password (Laravel's real password-broker flow)
- Discussions: create topic (with optional member exclusion — selective
  communication), reply (blacklist-filtered + flood control), PDF export,
  share-to-social links
- **Courses** (Student Management System): enrollment, attendance %, grade
  averages per course; lecturers can mark attendance and record grades inline
- Quizzes: lecturer create/publish (with AI-generated question drafts),
  student timed attempt, auto-submit on expiry, late-joiner remaining-time
  rule, class reports
- Admin member management: warnings, manual/auto blacklist, reinstate,
  inactivity sweep, engagement leaderboard (most active / dormant)
- Analytics: per-group stats, keyword-based topic classifier, recommendations
- Offline sync endpoint for the desktop client's SQLite queue

## What you'll need to do on your machine

This was built in a sandbox with **no PHP, Composer, JDK, MySQL, or general
network access**, so none of it could be composer-installed, migrated, or
run here — everything was reviewed with static checks (brace/paren
balancing, cross-referencing every renamed column across controllers/models/
views) instead. Follow `laravel-backend/README.md` end to end on your
machine, and send me the exact error text from `storage/logs/laravel.log` (or
your terminal) if anything doesn't come up cleanly — that's much faster to
fix than guessing.

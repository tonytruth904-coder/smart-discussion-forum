# Deploying to Railway (or Render)

**Important schema note:** `database/schema.sql` uses MySQL-specific syntax
(JSON_ARRAY/JSON_OBJECT, ENUM columns, InnoDB). **Railway** (MySQL plugin) is
therefore the recommended path. **Render**'s managed database is Postgres,
which does not accept this SQL file as-is — skip Render unless you're willing
to port `schema.sql` to Postgres syntax first (different JSON functions, no
native ENUM the same way, etc.). `render.yaml` is left in this repo for
reference but the steps below focus on Railway.

## Step 1 — Push this code to GitHub

### Option A: from the VS Code GUI (Source Control panel)

1. Open `fullstack/laravel-backend` as your VS Code workspace folder (not the
   `fullstack` parent).
2. Click the **Source Control** icon in the left sidebar (looks like a
   branching icon, or press `Ctrl+Shift+G` / `Cmd+Shift+G`).
3. If this folder isn't a git repo yet, VS Code shows an **"Initialize
   Repository"** button — click it.
4. You'll see every file listed under "Changes". Click the **+** next to
   "Changes" (or hover and click the `+` on individual files) to stage them —
   or just click the **+** next to the "Changes" heading to stage everything.
5. Type a commit message in the box at the top (e.g. "Initial commit —
   Smart Discussion Forum backend") and click the ✓ **Commit** button.
6. Click **"Publish Branch"** (appears after your first commit). VS Code asks
   you to sign in to GitHub if you haven't already (opens a browser popup —
   click "Authorize").
7. Choose **Public** or **Private** repository and confirm the name (e.g.
   `smart-discussion-forum`). VS Code creates the GitHub repo and pushes your
   code in one step — you'll see a notification with a **"Open on GitHub"** link.

From then on, any time you make changes: Source Control panel → stage → type
a message → Commit → click **Sync Changes** (↕ icon at the bottom) to push.

### Option B: from the VS Code integrated terminal

```bash
cd fullstack/laravel-backend
git init
git add .
git commit -m "Smart Discussion Forum - Laravel backend"
git branch -M main
gh repo create smart-discussion-forum --private --source=. --remote=origin --push
```
(No `gh` CLI? Create an empty repo on github.com, then
`git remote add origin https://github.com/<you>/smart-discussion-forum.git && git push -u origin main`)

**Before either option**, double check `.gitignore` is in place (it already
is in this project) so you don't accidentally commit `.env` or `vendor/` —
open the Source Control panel's file list and make sure you don't see those
in there before committing.

## Step 2 — Deploy on Railway

1. https://railway.app → **New Project** → **Deploy from GitHub repo** → pick the repo.
   Railway detects the `Dockerfile` automatically.
2. **+ New → Database → Add MySQL**.
3. **Import the schema into Railway's MySQL** — from your machine, using the
   connection details on the MySQL service's **Connect** tab:
   ```bash
   mysql -h <MYSQLHOST> -P <MYSQLPORT> -u <MYSQLUSER> -p<MYSQLPASSWORD> < database/schema.sql
   mysql -h <MYSQLHOST> -P <MYSQLPORT> -u <MYSQLUSER> -p<MYSQLPASSWORD> Smart_Discussion_Forum < database/fix_password_hashes.sql
   ```
   (`schema.sql` starts with `CREATE DATABASE Smart_Discussion_Forum`, so you
   don't need to create it separately — just connect without a database name.)
4. On the **web service**, set environment variables:
   ```
   APP_NAME=Smart Discussion Forum
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:GENERATE-YOUR-OWN-DO-NOT-REUSE-THIS-SAMPLE
   APP_URL=https://<your-app>.up.railway.app
   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=Smart_Discussion_Forum
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   ```
   Generate a real `APP_KEY` with `openssl rand -base64 32` (prefix with `base64:`) — don't reuse any key posted in chat.
5. **Settings → Networking → Generate Domain**.
6. Deploy. `docker-entrypoint.sh` runs `php artisan migrate --force` on every
   boot — since the domain tables already exist from step 3, this only adds
   the framework tables (`sessions`, `cache`, `jobs`, `personal_access_tokens`).
   Watch the deploy logs to confirm it completes without errors.

## Step 3 — Point the Java Desktop Client at the live URL

In `desktop-client`, update the backend base URL in `ApiClient.java` to your
Railway URL + `/api`, then rebuild with `mvn clean package`.

## Troubleshooting

- **"Unknown database 'Smart_Discussion_Forum'"** — step 3's `mysql` import
  didn't run, or `DB_DATABASE` doesn't match the exact case.
- **502 / container keeps restarting** — check deploy logs; almost always a
  missing `APP_KEY` or a DB env var mismatch.
- **Login fails for every seeded account** — you skipped
  `fix_password_hashes.sql`; schema.sql's own password hashes are placeholders.
- **CSS/JS not loading** — run `php artisan storage:link` again from
  Railway's shell tab, and confirm `APP_URL` matches the real public URL.

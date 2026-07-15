# Pushing from VSCode to GitHub, then Deploying

## A. Push from VSCode using the GUI (no terminal needed)

1. **Open the folder**: File → Open Folder → select `fullstack/laravel-backend`
   (open the backend and desktop-client as separate VSCode windows/folders —
   don't open the `fullstack` parent as one big repo unless you want both in
   a single GitHub repo, which also works fine).
2. **Install the GitHub extension** (if not already): Extensions panel
   (`Ctrl+Shift+X`) → search "GitHub Pull Requests and Issues" → Install.
   This isn't strictly required for basic push/pull (VSCode has built-in Git
   support), but it adds a "Publish to GitHub" button that makes step 4 a
   single click.
3. **Open the Source Control panel**: click the branch-looking icon in the
   left sidebar (or `Ctrl+Shift+G`). If this folder isn't a Git repo yet,
   you'll see a button labeled **"Initialize Repository"** — click it.
4. **Stage and commit**:
   - Type a commit message in the message box at the top (e.g. "Initial commit").
   - Click the **✓ Commit** button (or the "..." menu → Commit → Commit All).
5. **Publish to GitHub**:
   - Click **"Publish Branch"** (or "Publish to GitHub" if you installed the
     extension in step 2).
   - Choose **Private** or **Public** repository.
   - VSCode creates the GitHub repo and pushes for you — you'll see a
     notification with a link to the new repo once it's done.
6. **Future changes**: after editing files, go back to Source Control, stage
   changes (`+` next to each file, or "Stage All"), commit, then click
   **Sync Changes** (the circular arrows icon) to push.

If VSCode ever asks you to sign in to GitHub, it'll open a browser tab for
OAuth — approve it and come back to VSCode.

## B. Same thing from the terminal (if you prefer)

```bash
cd fullstack/laravel-backend
git init
git add .
git commit -m "Initial commit"
git branch -M main
gh repo create smart-discussion-forum --private --source=. --remote=origin --push
```
No `gh` CLI installed? Create an empty repo at github.com/new first, then:
```bash
git remote add origin https://github.com/<you>/smart-discussion-forum.git
git push -u origin main
```

## C. Deploying once it's on GitHub

Full step-by-step (Railway MySQL setup, environment variables, importing
`database/schema.sql`, troubleshooting) is in
[`laravel-backend/DEPLOY.md`](./laravel-backend/DEPLOY.md). Short version:

1. railway.app → New Project → Deploy from GitHub repo (auto-detects the Dockerfile).
2. Add the MySQL plugin, import `schema.sql` + `fix_password_hashes.sql` into it.
3. Set the environment variables listed in DEPLOY.md.
4. Generate a public domain and open it.

## D. Keeping the desktop client in sync

`desktop-client` can go in the same GitHub repo (as a subfolder, already the
case here) or its own separate repo — either works. Once the backend has a
public URL, update `ApiClient.java`'s base URL to point at it and commit that
change the same way (Source Control panel → stage → commit → sync).

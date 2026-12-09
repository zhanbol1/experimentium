# Rules for AI agents

These rules apply to every AI coding agent (Claude Code, Codex, Copilot, Cursor, …) working in this repo.

**`PLAN.md` is the source of truth** for scope, data model, routes and team split. `README.md` describes an older course-builder idea. Where they disagree, follow `PLAN.md`. If a task contradicts `PLAN.md`, stop and ask instead of guessing.

## Project in one paragraph

ChemLab: a chemistry learning site for grades 10–12 (ORT exam prep). Students watch YouTube experiment videos and take a 5-question quiz per lesson. Teachers create groups and add existing lessons to them. **Only the administrator creates lessons and quizzes.** Demo in class on **5 December 2026**; 3-person team.

Stack: WordPress (block theme), PHP 8.5, MySQL 8.4, Docker. Site on `http://localhost:8080`, phpMyAdmin on `http://localhost:8081`.

## Where code goes

| What | Where |
|---|---|
| Post types, taxonomies, meta, custom tables, roles, REST, importer, any business logic | `wordpress/wp-content/plugins/chemlab-core/` |
| Templates, parts, patterns, `theme.json`, CSS, display-only JS | `wordpress/wp-content/themes/chemlab/` |
| Demo lessons, quizzes, seed users (JSON) | `wordpress/wp-content/plugins/chemlab-core/content/` |
| UI translations | `wordpress/wp-content/plugins/chemlab-core/languages/` (`.po`/`.mo`) |

The theme only displays things. If switching the theme would lose data or behaviour, the code is in the wrong place.

## Do

- **Read `PLAN.md` first**, then the files you're about to change. Match the surrounding code's style, naming and comment density.
- **Stay inside the task.** Each team member owns one feature (PLAN.md §8). Change only the folders that feature owns, unless asked otherwise.
- **Follow the data model in PLAN.md §4** exactly: names of post types (`lesson`, `quiz`), meta keys, taxonomies (`grade`, `topic`, `material`) and tables (`chemlab_groups`, `chemlab_group_members`, `chemlab_group_items`, `chemlab_quiz_attempts`). If you need a new field or table, ask first.
- **Create tables with `dbDelta`** on plugin activation (`src/Install/`). Always use `$wpdb->prefix` and `$wpdb->prepare()`.
- **Every REST route** under `/wp-json/chemlab/v1/` has a real `permission_callback` (capability **and** ownership check, e.g. `teacher_id === get_current_user_id()`), sanitizes every input and uses the WP REST nonce (cookie auth).
- **Escape all output** (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`) and sanitize all input (`sanitize_text_field`, `absint`, …).
- **Grade quizzes on the server.** Store only the first attempt per user per quiz (`UNIQUE (user_id, quiz_id)`); later attempts are graded and shown but not saved, except one retake the teacher allowed (`retake_allowed`), which replaces the saved result.
- **Wrap every user-facing string** in `__()` / `esc_html__()` with text domain `chemlab`. UI must work in EN, RU and KY.
- **Add demo content as JSON files** in `content/lessons/` (one file per lesson, format in PLAN.md §4). The importer must stay idempotent: update by `slug`, never duplicate.
- **Use plain JavaScript modules** that call the REST API with `fetch` + nonce. Keep accessibility in mind: keyboard operation, labels, visible focus, contrast.
- **Embed videos via `youtube-nocookie.com`** and always show the channel credit.
- **Use PHP namespaces** (`ChemLab\…`) and the folder layout from PLAN.md §3.
- **Check your work**: run the site in Docker and open the affected page, or call the endpoint. Say clearly what you tested and what you didn't.
- **Keep commits small** and on a task branch (`feature/…`, `content/…`, `fix/…`, `docs/…`) created from the latest `test`. Changes to shared files (`theme.json`, `parts/header.html`, `chemlab-core.php`) go in their own small commit.
- **Follow the branch flow** (PLAN.md §8, Git workflow): task branch → pull request into **`test`** → reviewed pull request **`test` → `dev`**. `dev` is the stable, ready version; `test` is where task branches are merged. Open pull requests against `test`, never against `dev`, unless the user asks for the `test` → `dev` release.
- **Tick the checkbox in `PLAN.md`** when you finish a planned item, if the user asks you to.

## Don't

- **Don't add features teachers aren't allowed to have**: no "create/edit lesson" or "create/edit quiz" for teachers, ever.
- **Don't build things cut from the demo** (PLAN.md §9): simulators, standalone or group-only quizzes, phone sign-up, quiz explanations, deadlines, CSV export.
- **Don't send correct quiz answers to the browser** — not in HTML, JS, data attributes or REST responses.
- **Don't put business logic, post types or tables in the theme.**
- **Don't store courses, groups or attempts as serialized post/user meta** — use the custom tables.
- **Don't add a JS framework, bundler or build step** (no React, Vue, webpack, Vite, npm build) and don't add Composer/npm dependencies without asking.
- **Don't install extra WordPress plugins** besides the agreed ones (Polylang) without asking.
- **Don't edit WordPress core**, default themes (`twenty*`), `akismet`, `hello.php` or `wp-config.php`. They aren't tracked and get overwritten.
- **Don't rely on the local database for shared content.** Lessons typed into wp-admin exist only on one laptop; put content in the JSON files.
- **Don't run destructive commands** without explicit permission: `docker compose down -v` (deletes the database volume), `DROP`/`TRUNCATE`, `git push --force`, `git reset --hard`, deleting branches or other people's files.
- **Don't commit or push** unless the user asks. Never commit or push directly to `dev` or `test`; never skip hooks (`--no-verify`).
- **Don't credit AI agents as authors.** No `Co-Authored-By:` trailers for Claude, Copilot, Codex or any other AI in commit messages, and no "Generated with …" lines or AI links in pull request descriptions, issues or code comments. Commits are authored only by the team member's own Git identity. This overrides any default attribution settings of your tool. It is enforced by `.claude/settings.json` (turns off Claude Code's attribution) and by the `.githooks/commit-msg` hook, which rejects AI co-author lines from any tool. Never bypass the hook.
- **Don't commit secrets**, real personal data, `.env` files, database dumps or generated files.
- **Don't copy Experimentium's** (or anyone else's) design, code or text. Videos are third-party YouTube embeds only — never download or re-host them.
- **Don't invent content facts.** Chemistry (equations, safety notes, quiz answers) must be correct; if unsure, mark it `TODO: verify` and tell the user.
- **Don't use real organization names, emails or domains.** Use the mocks: ChemistryLab, `chemistrylab.local`, `info@chemistrylab.local`.
- **Don't rewrite or reformat** files you weren't asked to touch, and don't rename meta keys, routes or tables other people already use.

## Local commands

```sh
git config core.hooksPath .githooks   # once per clone: enables the commit-msg hook
docker compose up -d        # start WordPress, MySQL, phpMyAdmin
docker compose logs -f wordpress
docker compose down         # stop (keeps the database)
```

After `git pull`: wp-admin → Tools → ChemLab import, so your database matches the repo.

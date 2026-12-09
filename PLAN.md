# ChemLab — Development Plan

Source design: `design/ХимЛаб — химия 10–12 классы.pdf` (9 screens).
**Demo in class: 5 December 2026.** Team: 3 people.

ChemLab is a chemistry learning site for grades 10–12 that helps students prepare for the ORT national exam. Students watch videos of real experiments, take a quiz after each one, and join their teacher's groups. Teachers run groups, pick lessons from the platform library for their groups, and see their students' results. **Only the administrator creates lessons and quizzes. Teachers create nothing except groups.**

> **Note:** the scope in this design is different from `README.md`. The README describes an Experimentium-style **course builder for instructors**: chemical and equipment lists, ZIP packages. The design describes a **video + quiz + groups platform for students and teachers**. This plan follows the design. The README must be updated to match.

---

## 1. Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Organization (footer name, email, domain) | Mock for now: **ChemistryLab**, `chemistrylab.local`, `info@chemistrylab.local` |
| 2 | Sign-up | **Open**: anyone can sign up as a student or a teacher, no approval |
| 3 | What teachers can create | **Only groups.** They add existing lessons to groups but cannot create or edit lessons or quizzes |
| 4 | Videos | **Existing chemistry videos from YouTube by other authors** (not ours), shown in the standard embedded YouTube player with its controls and logo. Each lesson credits the video's channel; the credit is looked up from YouTube automatically when the lesson is saved |
| 5 | Languages | Real content: **RU and KY**. For the class demo, **EN** is required too. EN can be removed after the demo |
| 6 | Demo content | **10 lessons**, each with an experiment video and **its own 5-question quiz** (10 quizzes, 50 questions) |
| 7 | "Popular experiments" | By **view count**: the most-viewed lessons come first |
| 8 | Which quiz attempt counts | **Only the first attempt**, unless the teacher allows a retake: then the next attempt replaces it |
| 9 | Deadline | **5 December 2026** |
| 10 | Team | **3 people.** Everyone writes mock content, backend (plugin) code and theme pages. Work is split **by feature**, not by layer (section 8) |

---

## 2. Feasibility

**Verdict: feasible with our stack** (WordPress, PHP 8.5, MySQL 8.4, Docker). Most screens map directly onto WordPress features. The rest needs a custom plugin with a few custom tables and REST endpoints. Nothing in the design requires a separate backend or a JS framework.

**17 days with 3 people is tight but realistic** if the work is split as in section 8 and the cuts in section 9 are accepted.

| Feature in the design | How we build it | Difficulty |
|---|---|---|
| Header, footer, page layouts, colors, element tiles | Custom block theme (`theme.json`, templates, CSS) | Easy |
| Experiment library with filters (grade, material, topic, search) | Custom post type `lesson` + taxonomies + `WP_Query` | Easy |
| Lesson page (video, extra materials, quiz) | Custom fields on `lesson` + single template | Easy–Medium |
| YouTube video with RU / KY switch | Standard YouTube embed (`youtube-nocookie.com`); one video ID per language, swapped with JS. The switch is hidden if only one language has a video | Easy |
| Popular experiments | `views` counter on each lesson, sorted by it | Easy |
| Quiz (5 questions, 4 options, "Check answer", score) | Quiz data in post meta + REST endpoint that grades answers on the server | Medium |
| Guest mode (quiz works, results not saved) | Same endpoint; only saves when the user is logged in | Easy |
| Sign up with role (student / teacher) and grade | Custom registration form + WP roles `student`, `teacher` | Medium |
| Groups with invite link and join requests | Custom tables + REST endpoints | **Medium–Hard** |
| Student dashboard (stats, results, groups) | Front-end page reading attempts + memberships | Medium |
| Teacher dashboard (requests, students' results, group lessons) | Front-end page + REST actions (accept, decline, add/remove lesson) | **Hard** (most UI) |
| Admin panel (counters, lesson list, upload) | wp-admin for creating lessons/quizzes + one custom page for stats | Easy–Medium |
| EN / RU / KY switcher | UI strings: WordPress i18n (`.po/.mo`). Content: Polylang plugin | Medium |
| Simulators (e.g. "Calorimeter") | Our own simulators would each be a small JS app | **Hard** → cut. Instead, existing PhET HTML5 simulations are embedded as a lesson material |

### Risks
1. **Time.** 17 days for the whole design. The riskiest parts (groups, dashboards) are scheduled for week 2, leaving buffer before the demo.
2. **Content is shared through Git, not the database.** Each of us has a separate local database, so lessons typed into wp-admin on one laptop won't appear on the others. All demo content is therefore written as **files in the repo** and loaded by an importer (section 4, "Demo content files").
3. **Third-party videos.**
   - Use only videos whose owner allows embedding; check that each one plays on our page.
   - Credit the channel on the lesson page.
   - A video can be deleted or made private by its owner at any time, so re-check all 10 links on 4 Dec.
   - KY-language videos may not exist for every experiment. The RU/KY switch only shows when both exist.
4. **Content volume.** 10 lessons + 50 quiz questions, split over 3 people (≈ 3–4 lessons and 15–20 questions each). Content work must start in week 1.
5. **Phone sign-up.** Needs a paid SMS service, so it's **email only**.

---

## 3. Architecture

```
wordpress/wp-content/
├── themes/chemlab/                ← how it looks (block theme)
│   ├── style.css, theme.json      ← colors, fonts, spacing from the design
│   ├── templates/                 ← front-page, archive-lesson, single-lesson, page-dashboard …
│   ├── parts/                     ← header (with EN/RU/KY + Sign in), footer
│   ├── patterns/                  ← element-tile grid, lesson card, "How to learn here"
│   └── assets/                    ← css, js, fonts, icons
│
└── plugins/chemlab-core/          ← what it does (keep data and logic here)
    ├── chemlab-core.php           ← plugin header, bootstrap
    ├── src/
    │   ├── Content/               ← post types, taxonomies, meta fields, view counter, importer
    │   ├── Quiz/                  ← quiz storage, grading, attempts
    │   ├── Groups/                ← groups, invites, memberships, group items
    │   ├── Users/                 ← roles, capabilities, registration, login
    │   ├── Rest/                  ← REST API routes (/wp-json/chemlab/v1/…)
    │   ├── Dashboard/             ← student / teacher / admin dashboard data
    │   └── Install/               ← create custom tables on activation (dbDelta)
    ├── content/                   ← demo content as JSON, tracked in Git
    │   ├── lessons/               ← one file per lesson (incl. its 5-question quiz)
    │   └── seed-users.json        ← demo admin, teachers, students, groups
    ├── assets/js/                 ← quiz.js, filters.js, video.js, dashboard.js (vanilla JS)
    ├── languages/                 ← chemlab-ru_RU.po, chemlab-ky_KG.po
    └── tests/
```

**Rule:** the theme only displays things. Post types, tables, roles and REST endpoints live in the plugin, so switching the theme never loses data.

**Front-end JS:** plain JavaScript modules that call the REST API with `fetch` and a nonce. No build step.

---

## 4. Data model

### WordPress content (posts + taxonomies)

**Post type `lesson`** (an experiment). Created by the administrator only; always public.

| Field | Type | Example |
|---|---|---|
| title, slug | core | The title is the lesson's topic (there is no separate title field). The slug comes from the topic on the first publish, in latin letters plus a random part: `heat-effect-k7q2` |
| `youtube_id_ru`, `youtube_id_ky` | meta | `dQw4w9WgXcQ` (ID from the YouTube link); KY optional |
| `video_credit` | meta ({channel, url}) | "Chemistry Channel", link to the channel; filled automatically from YouTube oEmbed |
| `materials` | meta (list of {type: presentation/document/simulator, title, url, attachment_id}) | Presentation/document: a PDF uploaded to the media library, shown in the lesson page as slides (PDF.js viewer: previous/next, zoom, full screen, download). PowerPoint and Word files are saved as PDF first. Simulator: a PhET HTML5 simulation, embedded in the lesson page |
| `quiz_id` | meta | the lesson's quiz |
| `views` | meta (int) | incremented once per visitor session on the lesson page; drives "Popular experiments" |

**Taxonomies on `lesson`**

- `grade`: 10, 11, 12
- `topic`: Atomic structure, Chemical bonding, Periodic law, Heat effect, Reaction rate, Solutions and hydrolysis, Redox reactions, Electrolysis, Aldehydes …
- `material`: Video, Quiz, Simulator, Presentation. Set automatically on save from the lesson's fields, so the "Materials" filter always matches.

**Post type `quiz`**. Created by the administrator only, **one per lesson**.

- `questions` meta: a JSON array of **1–30** items `[{text, options: [A, B, C, D], correct: 1}]` (demo lessons use 5). Unfinished questions in a draft lesson have `correct: -1`; a published lesson only has complete ones
- **Correct answers are never sent to the browser.** Grading happens on the server.

### Custom tables (created by the plugin on activation)

```
chemlab_groups
  id, teacher_id, name, invite_code (unique, e.g. 7KQ2-XM), invite_active, created_at

chemlab_group_members
  id, group_id, user_id, status (pending | approved | declined), requested_at, decided_at

chemlab_group_items
  id, group_id, lesson_id, added_by, position, added_at

chemlab_quiz_attempts
  id, user_id, quiz_id, group_id (nullable), score_percent, correct, total,
  answers (JSON), created_at, retake_allowed
  UNIQUE (user_id, quiz_id)      ← one saved attempt per user and quiz

chemlab_quiz_comments
  id, quiz_id, student_id, teacher_id, comment, updated_at
  UNIQUE (teacher_id, student_id, quiz_id)   ← a teacher's private comment; only that student sees it
```

**First attempt only:** the first time a logged-in user finishes a quiz, the result is saved. If they take it again, the answers are still checked and shown, but nothing is saved and their score doesn't change. The quiz shows a note that this attempt is practice only.

**Retake:** the group's teacher can allow one retake for a student's quiz (`retake_allowed`). The student's next attempt then replaces the saved result, and the permission is used up. The teacher can also take the permission back before it's used.

These are tables, not post meta, because we need fast queries such as "average score per student in group X", "pending requests for teacher Y", and "results by date".

### Demo content files

Each lesson is one JSON file in `plugins/chemlab-core/content/lessons/`, e.g. `heat-effect-nh4no3-naoh.json`:

```json
{
  "slug": "heat-effect-nh4no3-naoh",
  "grade": 11,
  "topic": "Heat effect",
  "video": { "ru": "YOUTUBE_ID", "ky": null, "credit": { "channel": "…", "url": "…" } },
  "quiz": [
    { "en": "Question text", "options": ["A", "B", "C", "D"], "correct": 1 }
  ]
}
```

The plugin's **importer** (button in wp-admin → Tools → ChemLab import) creates or updates lessons and quizzes by `slug`. Running it again updates them without making duplicates. After `git pull`, everyone clicks the button and sees the same content. `seed-users.json` creates the demo admin, teachers, students and groups the same way.

### Users and roles

| Role | Can do |
|---|---|
| Guest | Browse library, watch lessons, take quizzes (results not saved), sign up |
| `student` | Everything a guest can + saved results (first attempt), join groups via invite, dashboard |
| `teacher` | Everything a student can + create groups, approve requests, add existing lessons to groups, see group results. **Cannot create lessons or quizzes.** |
| `administrator` | The only role that creates and edits lessons and quizzes; manages users and stats (wp-admin + admin page) |

Sign-up is open for both roles. User meta: `grade` (students), `first_name`, `last_name`, preferred `locale`.

Permission checks use **capabilities + ownership**. Example: a teacher may accept requests only for groups where `teacher_id` = the current user.

---

## 5. Pages and routes

| URL | Screen in design | Access |
|---|---|---|
| `/` | Home (p.1–2): hero, element tiles, experiment of the week, search bar, popular experiments (by views), "How to learn here", teacher promo | Public |
| `/experiments/` | Library (p.3): filters sidebar, results count, sort (newest / popular), cards | Public |
| `/experiments/{slug}/` | Lesson (p.4): YouTube video + credit, tabs *About* (extra materials) */ Quiz*, related | Public |
| `/sign-in/`, `/sign-up/` | Auth (p.6): role choice, name, email, password, grade | Public |
| `/join/{code}/` | Invite link → sign in → join request (p.6 banner) | Public |
| `/dashboard/` | Student (p.7) **or** teacher (p.8) view, depending on role | Logged in |
| `/dashboard/groups/{id}/` | Teacher group page (p.8) | Group's teacher |
| `/admin-panel/` | Admin stats + lessons list (p.9) | Administrator |

### REST API (`/wp-json/chemlab/v1/…`)

```
POST   /lessons/{id}/view             count a view (once per session)
POST   /quizzes/{id}/check            grade answers; save if logged in and first attempt
GET    /me/results                    student results list
GET    /me/groups                     student groups + statuses
POST   /groups                        teacher: create group
PATCH  /groups/{id}                   rename, toggle invite link
POST   /groups/{id}/invite/regenerate new invite code
POST   /join/{code}                   student: send join request
POST   /groups/{id}/members/{uid}     teacher: accept | decline
DELETE /groups/{id}/members/{uid}     teacher: remove student
GET    /groups/{id}/results           teacher: students + quizzes + averages
POST   /groups/{id}/items             teacher: add an existing lesson to the group
DELETE /groups/{id}/items/{itemId}    teacher: remove from group
POST   /groups/{id}/members/{uid}/quizzes/{quiz}/comment   teacher: private comment ("" deletes it)
POST   /groups/{id}/members/{uid}/quizzes/{quiz}/retake    teacher: allow or take back one retake
```

Every endpoint has a `permission_callback`, sanitizes its input, and uses the WP REST nonce (cookie auth).

---

## 6. Design notes (from the PDF)

- **Palette:** dark navy header and video backgrounds; yellow primary accent (logo, Sign in, play buttons); green for main actions (Watch experiments, Search, Accept); pastel tiles in blue, peach, yellow and pink, grouped by element type.
- **Element tiles** (atomic number, symbol, name) are a decorative motif on the home page hero. Lessons don't have an element.
- **Cards:** grade badge over a preview picture (the YouTube thumbnail of the lesson's video, or else the first page of its first PDF), the lesson's name (its topic), material list ("Video · Quiz · Simulator").
- **Fonts:** bold geometric display font for headings, clean sans-serif for body text. Pick a free Google Font pair that's close and self-host it.
- **Placeholders:** `[domain]` → `chemistrylab.local`, `[Organization]` → ChemistryLab, `[EMAIL]` → `info@chemistrylab.local`.
- **Video:** the dark video area on p.4 is replaced by the standard YouTube embed, with YouTube's own controls and logo. Below it: RU / KY buttons (only when both exist) and "Video: {channel} on YouTube" credit.
- **Changes from the design (teachers create nothing but groups):** on the teacher group page (p.8), drop the "Create lesson", "Create quiz" and "Add shared lesson" buttons; add one "Add lesson" button that picks from the library (the lesson brings its quiz with it). Drop the "My lesson" / "Group quiz" badges and the "Edit" buttons; every item gets only "Remove from group".

---

## 7. Shared foundation (everyone, 18–19 Nov)

Before splitting up, the team does these together, so there is one base to build on:

- [ ] Update `README.md` to describe ChemLab + "Local setup" section (docker compose, ports 8080 / 8081)
- [ ] Create `themes/chemlab` and `plugins/chemlab-core` skeletons and activate them
- [ ] Design tokens in `theme.json`: colors, fonts, radii, spacing
- [ ] Header (logo, nav, EN/RU/KY switcher, Sign in) and footer
- [ ] Element-tile and lesson-card patterns (used by all three people)
- [ ] Register `lesson` and `quiz` post types and taxonomies, and agree on the lesson JSON format
- [ ] First version of the importer, tested with 1 sample lesson
- [ ] Each person picks their lessons and finds the YouTube videos for them

**✅ Checkpoint 19 Nov:** everyone can `git pull`, click "Import", and see the sample lesson in the new theme.

---

## 8. Team split (20 Nov → 4 Dec)

Each person owns **one feature from database to page**: plugin code, REST endpoints, theme templates, JS and the translations of their strings. Everyone also writes their share of content.

| | **Person A — Lessons & library** | **Person B — Quizzes & accounts** | **Person C — Groups & dashboards** |
|---|---|---|---|
| Plugin (backend) | `src/Content/`: lesson meta fields, auto `material` terms, view counter, importer (finished version) | `src/Quiz/`, `src/Users/`: quiz grading, attempts table (first attempt only), roles, sign-up / sign-in, hide wp-admin | `src/Groups/`, `src/Dashboard/`: group tables, invites, join requests, group items, results queries |
| REST | `/lessons/{id}/view` | `/quizzes/{id}/check`, `/me/results` | `/groups/*`, `/join/{code}`, `/me/groups` |
| Theme pages | Home, `/experiments/` (filters, search, sort), `/experiments/{slug}/` (YouTube player + RU/KY + credit, About tab, sidebar) | Quiz tab on the lesson page, guest banner, `/sign-in/`, `/sign-up/`, student dashboard (p.7) | `/join/{code}`, teacher dashboard + group page (p.8), "Add to my group" button, admin page (p.9) |
| Content | Lessons 1–4 + their quizzes (20 questions) | Lessons 5–7 + their quizzes (15 questions) | Lessons 8–10 + their quizzes (15 questions) + `seed-users.json` |
| Languages (1–2 Dec) | Polylang setup, header switcher, translate own strings | Translate own strings | Translate own strings |

**Why by feature:** each person touches all three areas (content, backend, pages), and everyone works in different folders, so there are few merge conflicts.

**Shared files** (`theme.json`, `parts/header.html`, `chemlab-core.php`): change them only in small, separate commits, and tell the team in chat first.

### Git workflow

| Branch | Purpose |
|---|---|
| `dev` | **Stable, ready version.** What we demo. Only receives `test` once it's checked |
| `test` | **Integration branch** (default branch). All task branches are merged here first |
| `feature/…`, `content/…`, `fix/…`, `docs/…` | One branch per task, e.g. `feature/quiz-grading`, `content/lesson-05` |

```
feature/… ──PR──▶ test ──PR (when stable)──▶ dev
```

- Start every task branch from the latest `test`: `git checkout test && git pull && git checkout -b feature/…`
- Open small pull requests **into `test`**; someone else on the team reviews and approves before merging
- When `test` works (import runs, main pages open, the demo script passes), open a pull request **`test` → `dev`**, also reviewed by someone else
- Nobody pushes directly to `dev` or `test`; urgent fixes also go through a `fix/…` branch → `test` → `dev`
- `git pull` every morning; after pulling, click "Import" so your local database matches

---

## 9. Schedule (18 Nov → 5 Dec 2026)

| Dates | Person A | Person B | Person C |
|---|---|---|---|
| **18–19 Nov** | Shared foundation (section 7) | Shared foundation | Shared foundation |
| **20–23 Nov** | Lesson page + library + home | Quiz post type, quiz tab, grading, attempts | Group tables, create group, invite link, `/join/{code}` |
| | Content: lessons 1–2 | Content: lessons 5–6 | Content: lesson 8 |
| **✅ 23 Nov** | *Lessons can be browsed, filtered, watched, and their quizzes taken* | | |
| **24–27 Nov** | View counter, popular experiments, sort, responsive | Roles, sign-up / sign-in, guest banner | Join requests (accept/decline), add/remove lesson, remove student |
| | Content: lessons 3–4 | Content: lesson 7 | Content: lessons 9–10 |
| **28–30 Nov** | Help C with the teacher dashboard UI; experiment of the week setting | Student dashboard (p.7) | Teacher dashboard (p.8), admin page (p.9) |
| | All quizzes for lessons 1–4 | All quizzes for lessons 5–7 | All quizzes for lessons 8–10, `seed-users.json` |
| **✅ 30 Nov** | *Full student ↔ teacher loop works; all 10 lessons and 50 questions imported* | | |
| **1–2 Dec** | Polylang + switcher; RU/KY UI strings | RU/KY UI strings; translate some lessons | RU/KY UI strings; translate some lessons |
| **3 Dec** | Test someone else's feature + fix bugs | Test someone else's feature + fix bugs | Security pass (permissions, nonces, escaping) + fix bugs |
| **4 Dec** | Re-check all 10 YouTube videos play | DB backup, screenshots, README | Seed demo data, rehearse the demo |
| **🎓 5 Dec** | **Demo in class** | | |

Each person checks off their own items in this file as they finish them.

**Demo script:** guest browses the library → opens a lesson and watches the video → signs up as a student via a teacher's invite link → teacher accepts → student takes the quiz → teacher sees the result → switch the language EN → RU → KY.

### Cut from the demo version
- Our own interactive simulators (existing PhET simulations are embedded instead)
- Standalone quizzes not tied to a lesson, and group-only quizzes
- Phone sign-up
- Explanations after quiz answers, quiz deadlines, CSV export
- Full RU / KY translation of all lesson content (continues after the demo)
- Removing EN (after the demo, as decided)

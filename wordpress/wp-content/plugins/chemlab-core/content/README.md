# Demo content

Every lesson is one JSON file in `lessons/`, named after its slug (`heat-effect-nh4no3-naoh.json`).
Load it into your local database with **wp-admin → Tools → ChemLab import**. Run the import after every `git pull`. Running it again updates lessons by `slug` and never creates duplicates.

## Creating a lesson in wp-admin and sharing it

1. **wp-admin → Lessons → Add new**: fill in the form and publish. A lesson made there exists only in your laptop's database.
2. In the **Share with the team** box (or the **Export to JSON** link in the Lessons list), click **Export to JSON**. It writes `lessons/{slug}.json` here and copies attached files to `lessons/files/{slug}/`. If the file already exists, its `ru`/`ky` translations are kept.
3. Commit the JSON (and its `files/` folder) on a `content/…` branch and open a pull request into `test`.
4. After it's merged, teammates `git pull` and click **Tools → ChemLab import**.

The slug becomes the file name, so it must use only latin letters, digits and hyphens. It is made from the topic on the first publish: Russian and Kyrgyz letters are converted to latin, and a short random part is added (`reagenty-k7q2`), so two teammates who create lessons on the same topic never produce the same file. Attached files may be at most 25 MB.

## Lesson format

| Field | Required | Notes |
|---|---|---|
| `slug` | yes | lowercase, hyphens only; used in the URL `/experiments/{slug}/`. **Never change it** after other people have imported the lesson |
| `grade` | yes | `10`, `11` or `12` |
| `topic` | yes | e.g. `"Heat effect"`; becomes a `topic` term and is also the lesson's name (there is no separate title) |
| `video.ru`, `video.ky` | | YouTube link or video ID (11 characters, the part after `watch?v=`). `null` if there's no video in that language |
| `video.credit` | | `{ "channel": "…", "url": "link to the channel" }`. Leave it out and the importer looks it up on YouTube |
| `materials` | | list of `{ "type": "presentation" \| "document", "title", "file": "files/{slug}/name.pdf" }` (PDF only, imported into the media library and shown as slides) or `{ "type": "simulator", "title", "url" }` (a PhET HTML5 simulation link, embedded in the lesson page) |
| `quiz` | | 1–30 questions (demo lessons use 5): `{ "en": "question", "options": [4 strings], "correct": 0–3 }` |

**`correct` counts from 0**: `0` is the first option, `3` is the last.

The `material` filter terms (Video, Quiz, …) are set by the importer from these fields. Don't set them by hand.

If a file has an error, the import page lists the file and the reason, and that lesson is skipped. Other files are still imported.

## Before you commit a lesson

- The quiz answers are checked.
- The YouTube video plays when embedded on another site, and the channel is credited.

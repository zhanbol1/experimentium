# Demo content

Every lesson is one JSON file in `lessons/`, named after its slug (`heat-effect-nh4no3-naoh.json`).
Load it into your local database with **wp-admin → Tools → ChemLab import**. Run the import after every `git pull`. Running it again updates lessons by `slug` and never creates duplicates.

## Lesson format

| Field | Required | Notes |
|---|---|---|
| `slug` | yes | lowercase, hyphens only; used in the URL `/experiments/{slug}/`. **Never change it** after other people have imported the lesson |
| `grade` | yes | `10`, `11` or `12` |
| `topic` | yes | e.g. `"Heat effect"`; becomes a `topic` term |
| `element.symbol`, `element.number` | | shown on the element tile |
| `video.ru`, `video.ky` | | **YouTube video ID only** (11 characters, the part after `watch?v=`), not the full link. `null` if there's no video in that language |
| `video.credit` | | `{ "channel": "…", "url": "link to the original video" }` |
| `en.title` | yes | |
| `en.goal`, `en.safety` | | text |
| `en.reagents`, `en.procedure` | | lists of strings |
| `en.observations` | | list of `{ "title", "equation", "note", "color" }` |
| `ru`, `ky` | | same fields as `en`; not imported yet (comes with the Polylang setup) |
| `materials` | | list of `{ "type": "presentation" \| "document" \| "simulator", "title", "url" }` |
| `quiz` | | 5 questions: `{ "en": "question", "options": [4 strings], "correct": 0–3 }` |

**`correct` counts from 0**: `0` is the first option, `3` is the last.

The `material` filter terms (Video, Quiz, …) are set by the importer from these fields. Don't set them by hand.

If a file has an error, the import page lists the file and the reason, and that lesson is skipped. Other files are still imported.

## Before you commit a lesson

- The chemistry (equations, safety, quiz answers) is checked.
- The YouTube video plays when embedded on another site, and the channel is credited.

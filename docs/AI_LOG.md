# AI usage log

## Milestone 1 – Setup, static frontend, ERD

#### Tools used

- **Claude (claude.ai)** – broke down the Milestone 1 requirements into a checklist,
  proposed the entities and draft ERD, and generated the folder structure,
  .gitignore, config.example.php, README draft and AGENTS.md draft.
- **Claude Code (VS Code)** – generated the static SPA frontend (index.html,
  app.js hash router, views, style.css) and updated README.md and AGENTS.md
  to describe the company website.

### Most important prompts

1. (claude.ai, with the project requirements PDF attached) Asked for a list of
   everything required for Milestone 1.
2. (claude.ai) Asked for help planning an apartment sales website: entities,
   ERD, roles, external API and project structure.
3. (Claude Code) "Read AGENTS.md, README.md and docs/ERD.md first. Build the
   STATIC single-page frontend for one real estate company... hand-written hash
   router in app.js, route name = view file name, unknown routes show 404,
   no frameworks
### Cases where the AI was wrong or produced poor code

1. **What was wrong:** The router in `app.js` replaced the view while a Bootstrap
   modal was still open (e.g. pressing *Back* with the "Add apartment" modal open).
   The modal's dark backdrop and the scroll lock on `<body>` stayed on the next page,
   so the whole page was dark and no button could be clicked.
   **How I noticed:** In the phone-width (375px) test screenshots, every page after
   the modal test was covered by the dark overlay.
   **How I fixed it:** `loadView()` now closes any open modal before it replaces the
   view (`bootstrap.Modal.getInstance(modal).hide()`). Re-tested on admin-apartments,
   admin-cities and admin-inquiries: after *Back* there is no backdrop and the page
   scrolls again.

2. **What was wrong:** The first version of the views used inline `style="..."`
   attributes (the badge on the home page, the sales-team icon on the apartment
   page, the column widths in the inquiries table) and the class `bg-gold`, which
   did not exist in `style.css`, so the theme was not defined in one place.
   **How I noticed:** While reviewing the generated HTML: `bg-gold` had no rule in
   the stylesheet, and these three places were styled inline.
   **How I fixed it:** Added `.bg-gold`, `.feature-icon-sm` and `.td-wide` to
   `css/style.css` and removed every inline style from the views; checked with
   `grep -c 'style=' views/*.html`, which now returns 0 for every file.

### What I changed manually



## Milestone 2 – Database and DAO layer

### Tools used

- **Claude Code (VS Code)** – read the project requirements PDF and the course
  lecture "3.3 DAO Layer" and turned them into a task-by-task plan; checked the
  local setup (XAMPP); wrote `database/stanplus.sql` (schema + sample data),
  `BaseDao.php`, the six child DAOs and `test_dao.php`; ran the import and the
  tests; updated `config.example.php`, `docs/ERD.md`, README.md and AGENTS.md.
  I approved every task before it was done.

### Most important prompts


1. After each task's summary: "go" / "yes" to start the next task
   (branch + config → SQL file → BaseDao → child DAOs + test → docs).

### Cases where the AI was wrong or produced poor code

1. **What was wrong:** The first version of `BaseDao` used PDO's default "emulated"
   prepared statements. PDO then only escapes the values and sends MySQL one finished
   SQL string, and the results come back as text: ids were `"2"` instead of `2`.
   **How I noticed:** In the BaseDao test output, `get_by_id(2)` printed
   `{"id":"2", ...}` with the id in quotes.
   **How I fixed it:** Added `PDO::ATTR_EMULATE_PREPARES => false` to the connection
   options in `BaseDao::connection()`, so MySQL receives the SQL and the values
   separately (real prepared statements). After re-running the test, ids are numbers
   (`{"id":2, ...}`).

2. **What was wrong:** To create the `milestone2` branch, the AI ran
   `git checkout main` while `docs/AI_LOG.md` had uncommitted changes. The old local
   `main` had a different version of that file, so the checkout would have overwritten
   my uncommitted edits.
   **How I noticed:** Git refused: "Your local changes to the following files would
   be overwritten by checkout: docs/AI_LOG.md".
   **How I fixed it:** Checked with `git diff milestone1 origin/main` that GitHub's
   `main` (after the M1 merge) was identical to `milestone1`, created the branch from
   it (`git checkout -b milestone2 origin/main`), so my edits stayed, and updated
   local `main` with `git fetch origin main:main` without checking it out. The new
   branch was tracking `origin/main`, so a plain `git push` would have gone to `main`;
   `git branch --unset-upstream` removed that link.


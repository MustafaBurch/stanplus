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

## Milestone 3 – Services, routes, OpenAPI, external API


### Tools used

- **Claude Code (VS Code)** – read the project requirements PDF and the course lectures
  "4. Business Logic Layer and Services", "05. Presentation Layer" and "6. OpenAPI Standard";
  found that swagger-php 6 needs PHP 8.2+ while XAMPP has PHP 8.0 and proposed three ways
  around it; wrote a design document and a task-by-task plan; implemented the plan test-first
  (Validator, BaseService, the six services, NominatimService, the FlightPHP routes, the
  Swagger documentation and the test scripts `test_services.php` and `test_routes.php`);
  ran the tests and the Nominatim failure demo; updated README.md and AGENTS.md.
  I chose the approach, approved the design and the plan, and approved the first commits.

### Most important prompts

1. "whats the milestone 3" – the AI read the requirements PDF and explained what Milestone 3
   needs for this project.
2. "go with A" – run the backend with Homebrew PHP 8.5 (`php -S`) and keep only the database
   in XAMPP, so swagger-php 6 works as in the lecture.
3. "approved, no PUT for favorites" – approved the design; a favorite has nothing to edit,
   so it gets GET, POST and DELETE only.
4. "inline, mysql is running, start task 1", then "ok commit, and commit the rest yourself".

### Cases where the AI was wrong or produced poor code

1. **What was wrong:** `swagger.php` only ran the swagger-php Generator over `doc_setup.php`
   and `paths/`. The generated document was just `{"openapi": "3.0.0"}`, without any endpoint.
   **How I noticed:** The Swagger checks in `test_routes.php` failed, and opening
   `swagger.php` showed the almost empty JSON.
   **How I fixed it:** swagger-php reads the attributes through reflection, which only sees
   classes PHP has already loaded. `swagger.php` now requires `doc_setup.php` and every file
   in `paths/` before it runs the Generator, as lecture 6 describes.

2. **What was wrong:** `doc_setup.php` put the shared `#[OA\Response]` / `#[OA\Parameter]`
   attributes and the `#[OA\Schema]` attributes on one class. swagger-php then silently
   dropped every schema, so all `$ref`s (`City`, `Error`, ...) pointed to nothing, and the
   route tests still passed.
   **How I noticed:** By printing the generated document: `components` had `responses` and
   `parameters`, but no `schemas`.
   **How I fixed it:** Found the cause by removing parts of the file until the schemas came
   back, then moved the setup and the schemas to two separate classes (`OpenApiSetup`,
   `OpenApiSchemas`). Added a check to `test_routes.php` that every `$ref` in the document
   exists, and confirmed that it fails on the old document.

3. **What was wrong:** `BaseService::update()` passed whatever `before_save()` returned
   straight to `BaseDao::update()`. A `PUT /apartments/{id}` with only `"status": ""` (an
   empty form field) became an empty update, and `BaseDao` threw an exception: a 500.
   **How I noticed:** A test for exactly this request crashed with
   `InvalidArgumentException: No valid columns to update`.
   **How I fixed it:** `update()` now skips the DAO call when there is nothing left to
   save and returns the unchanged apartment (200).

4. **What was wrong:** The plan expected `PUT /favorites/{id}` to answer 404
   "Endpoint not found.". Once `GET` and `DELETE /favorites/{id}` existed, FlightPHP
   answered 405 "Method Not Allowed" as plain text (not JSON) with a wrong list of
   allowed methods.
   **How I noticed:** That check passed before the favorite routes existed and failed
   right after they were added.
   **How I fixed it:** `index.php` maps Flight's `methodNotFound` to a JSON answer
   (405, `{"error": "This method is not allowed for this endpoint."}`), and the tests
   check it for favorites and for `PATCH /cities/1`.

5. **What was wrong:** The AI's router for the built-in server (`backend/server.php`) only
   checked that a path starts with `/frontend/` or `/backend/public/`. A path with `..`
   passed that check, so `/frontend/../backend/logs/error.log` downloaded the error log and
   `/frontend/../database/stanplus.sql` the SQL dump with the password hashes.
   The test "error.log is not downloadable" passed, because curl removes `..` from a URL
   before sending it.
   **How I noticed:** In the final review, by sending such paths with `curl --path-as-is`.
   **How I fixed it:** `server.php` now answers 404 for any path that contains `..`;
   `test_routes.php` sends paths unchanged (`CURLOPT_PATH_AS_IS`) and checks three of them.
## Milestone 4 – Authentication, middleware, logging, connected frontend

> Draft written by Claude Code from what happened during the work – to be checked and confirmed by me before submission.

### Tools used

- **Claude Code (VS Code)** – read the Milestone 4 requirements and the course's AJAX lecture;
  proposed the ways to connect the frontend (jQuery `$.ajax` in one `RestClient`, as in the
  lecture, or `fetch`); wrote a design document and a task-by-task plan; implemented it
  test-first: `Logger` and the request/error logging, JWT login and registration
  (`AuthService`, firebase/php-jwt), `AuthMiddleware` and `RoleMiddleware`, the ownership rules
  in the services, the 401/403 documentation in Swagger, and the whole frontend (`RestClient`,
  `Auth`, router guards, role-based navbar, one page script per view). The frontend was checked
  with a Playwright script outside the repository that clicks through every page as guest,
  user and admin. Updated README.md and AGENTS.md.
  I chose the approach, approved the design and the plan, and let it run the plan in one session.

### Most important prompts

1. "uradi mi milestine 4" ("do Milestone 4 for me") – the AI read the requirements and asked
   which way to connect the frontend.
2. "daj mi A" ("give me A") – jQuery `$.ajax` wrapped in one `RestClient`, as in lecture 10;
   this also approved the proposed design.
3. "native, kreni" ("native, go") – run the plan inline in this session, without a separate
   agent per task.

### Cases where the AI was wrong or produced poor code

1. **What was wrong:** The first version of the new access tests in `test_routes.php` sent real
   requests like `DELETE /users/1` and `DELETE /apartments/1` without a token, to check that
   they answer 401. In the test-first order these tests run *before* the routes are protected,
   so the run would really have deleted sample users and apartments.
   **How I noticed:** Claude Code's own safety check refused to run the command.
   **How I fixed it:** The access checks now only use ids that don't exist (999999), empty bodies
   and rows the test creates itself, so even against open routes nothing real can be deleted.
   AGENTS.md now has this as a rule for all tests.

2. **What was wrong:** When a test script crashed in the middle (e.g. a fatal error because a
   method didn't exist yet), it never reached its clean-up, and its rows stayed in the database
   (a test user and two "Test apartment M3" rows). The next runs then failed in unrelated places:
   "GET /apartments with filters" and "still 8 apartments".
   **How I noticed:** Checks that had nothing to do with the change suddenly failed; listing the
   apartments showed the leftover rows.
   **How I fixed it:** Deleted the leftover rows. The browser checks create their test rows in
   `try` and delete them in `finally`, so a failing check can't leave rows behind.

3. **What was wrong:** The first check that a failed login is logged *without the password* read
   only the last line of `error.log`. Another failed login (with an unknown email) was written
   after it, so the check looked at the wrong line.
   **How I noticed:** The check failed although the log line was correct.
   **How I fixed it:** The check now searches the whole (temporary) log for the email and makes
   sure the password `Wrong1234` appears nowhere.

4. **What was wrong:** The router already closed an open modal before showing the next page
   (fixed in Milestone 1), but only when the modal was fully open. Bootstrap ignores `hide()`
   while a modal is still fading in (about 0.3 s), so pressing *Back* right after opening a modal
   left the dark backdrop over the next page again.
   **How I noticed:** The browser check "no modal backdrop left after leaving a page with an open
   modal" failed on the users page.
   **How I fixed it:** The modals no longer have the `fade` class: without the animation
   `hide()` works at once, every time.

5. **What was wrong:** The first browser check for the profile page looked for "Amra Hodžić",
   "3 favorites" and "3 inquiries" anywhere on the page. The old static profile page already
   contained exactly these texts, so the check passed before any code was written and proved
   nothing.
   **How I noticed:** In the run before the implementation, that check passed while all the
   others failed.
   **How I fixed it:** The check now reads specific elements that only the new page script fills
   (`#profName`, `#profFavoriteCount`, `#profInquiryCount`).

6. **What was wrong:** `AuthService` used the JWT library, but `test_services.php` (which runs the
   services directly, without `index.php`) never loaded Composer's autoloader. The service test
   stopped with `Fatal error: Class "Firebase\JWT\JWT" not found` in `AuthService.php`; because it
   crashed half-way, it also left its test user in the database (case 2).
   **How I noticed:** The services test ended with the fatal error instead of "All checks passed.".
   **How I fixed it:** `test_services.php` now requires `vendor/autoload.php`, like `index.php`,
   and the leftover user was deleted.

### Changes after the plan (still Milestone 4)

Prompts:

4. "kada sam loginan meni idalje postoji opcija na #home Create an account … da li je to moguce
   uraditi" ("when I'm logged in, #home still shows Create an account – can that be changed?") –
   the "Create an account" box on the home page and the button on the contact page got the
   `guest-only` class, and the router now runs `updateNav()` after the view is in the page (before,
   it ran too early to reach anything inside a view).
5. "da li bi se stranica mogla malo uljepsati?" ("could the site look a bit nicer?") and "nemam
   slike, uzmi sa unsplasha i kreni" ("I have no photos, take them from Unsplash and go") – the AI
   found that the 16 sample photos named in `stanplus.sql` had never existed, so every apartment
   showed the same placeholder. It added Unsplash photos under those names, a building photo
   behind the home hero and the login/register forms, a small zoom on card photos and a short
   fade-in of every new view (credits in README, "Photos").

6. "ti si mi samo dodao slike na home and apartments … About us stranicu nisi dirao ni contact …
   daj mi neku ideju da malo ubijem monotonost" ("you only changed home and apartments, About and
   Contact still have just two colours – give me an idea") – the AI proposed three options
   (A: only header photos, B: photos plus new elements, C: a new colour palette) and recommended B.
7. "hocu B" ("I want B") – every public and user page got its own photo in the header (admin
   pages stay plain); About got a photo, a sand-coloured band, a history timeline and coloured
   initials for the management (no stock photos of strangers under made-up names); Contact got a
   Leaflet map with all five offices (fixed coordinates in `js/pages/contact-page.js`, looked up
   once with the app's `/geocode`); a warm sand colour was added for some sections.

All of these were checked with new steps in the Playwright script (first failing, then passing)
and the whole script was run again.

7. **What was wrong:** The first photo background of the login and register pages stopped above
   the footer: a light strip stayed between them (the footer's `mt-5` margin), and with
   `min-height: 75vh` a second strip appeared on a tall 1920×1200 screen, because the page area
   grew taller than the background.
   **How I noticed:** In the screenshots after the change (1280×800 and 1920×1200).
   **How I fixed it:** `.auth-page` now has `margin-bottom: -3rem` (it covers the footer's margin)
   and `min-height: calc(100vh - 3.5rem)` (it fills the whole screen below the navbar).

8. **What was wrong:** The office map on the Contact page first showed half of the Balkans, with
   Bosnia and Herzegovina small in the middle; after zooming in, the Banja Luka marker was cut off
   at the top edge. `fitBounds()` only makes the five points fit, but a marker's pin is drawn
   above its point.
   **How I noticed:** In the screenshots of the Contact page.
   **How I fixed it:** The map is taller (460 px) and `fitBounds()` gets more padding at the top
   (`paddingTopLeft: [20, 50]`), so all five pins are fully visible.

## Milestone 5 – Deployment

> Draft written by Claude Code from the code and the git history – to be completed and confirmed by me before submission.

### Tools used

- **Claude Code** – wrote the Railway deployment (commits `0318995` and `e41ea99`): the
  `Dockerfile` and `.dockerignore`, `database/import.php` (imports `stanplus.sql` only into an
  empty database), the HTTPS address in Swagger behind the platform's proxy, and the public
  links in README.md.
- **Claude Code (VS Code)** – afterwards checked that the live site, Swagger and the public API
  routes answer, and that protected routes answer 401 without a token; added the "Deployment"
  section to README.md and the deployment rule to AGENTS.md.

### Most important prompts

1. _TODO (me): the prompts from the deployment session; they are not saved on this computer._
2. "da, ažuriraj main i napravi granu milestone5" ("yes, update main and create the milestone5
   branch") – also approved the update of README.md, AGENTS.md and this log.

### Cases where the AI was wrong or produced poor code

_TODO (me): cases from the deployment session, if there were any._

# tuitor pages and the course snapshot

`/tuitor` explains tuitor: what it is, how to install it, how to start a course, the everyday commands and how to connect an assistant. `/tuitor/{course_id}` lists a course's lessons in order. `/tuitor/{course_id}/{lesson_id}` shows one lesson's notes, and its Try it in tuitor commands when the lesson has a pack.

The course data is a snapshot committed to this repo, because mary.win can't read the private tuitor repository (`sifrious/vanilla-php-reference`) at run time.

The pages are unlisted until Mary approves them: they carry `noindex, nofollow`, they are not in the sitemap, and nothing on the site links to them. To list them, add the routes to `SitemapController::ROUTES`, link `/tuitor` from the home page, and drop the robots meta from `resources/views/tuitor/layout.blade.php`.

## Files

| Path | What it is |
|---|---|
| `resources/data/tuitor/courses/<course_id>/course.json` | The course, in tuitor's course format. |
| `resources/data/tuitor/courses/<course_id>/notes/NN-<slug>.md` | One lesson's notes. |
| `resources/data/tuitor/courses/<course_id>/approvals.json` | The approvals. Absent means nothing is approved. |
| `app/Tuitor/CourseSnapshot.php` | Loads the snapshot and decides what is published. |
| `app/Tuitor/LessonNotes.php` | Splits notes into body, Try it in tuitor, Sources and Not verified, and renders Markdown with raw HTML escaped. |
| `app/Tuitor/Install.php` | The install command and catalog address, from config. |
| `config/tuitor.php` | `TUITOR_INSTALL_COMMAND`, `TUITOR_CATALOG`, `TUITOR_SHOW_DRAFTS`. |
| `resources/views/tuitor/` | The layout, the three pages and two partials. |
| `tests/Feature/TuitorPagesTest.php` | Routes, the publishing gate, the install settings and the snapshot format. |

The course format is the one in tuitor's course layer: `course.json` with `course_id`, `title`, `summary`, `audience`, `status`, `tools` and `lessons` (each with `lesson_id`, `position`, `title`, `goal`, `notes`, `pack` and `sources`). Notes are Markdown: `# Title`, a lede, body sections, then `## Try it in tuitor`, `## Sources` and `## Not verified`. The page's h1 comes from `course.json`, so the notes' `# Title` line is not shown.

## What is published

A course is published when every one of its items is approved, by tuitor's own rule: an item is approved only while its bytes hash to the sha256 recorded for it in `approvals.json`. The items are `course.json`, every lesson's notes file and every lesson's pack (`pack:<pack_id>@<version>`). mary.win checks the hashes of `course.json` and the notes files itself. Pack files are not in the snapshot, so a pack item only needs an approval entry here; tuitor checks its hash before it publishes.

mary.win ignores the `status` field for this decision. An approval entry also needs a non-empty `approved_by`, and the file's `course_id` must match the directory.

Anything else is a draft. A draft course and its lessons return 404 and are left out of the course list, unless `TUITOR_SHOW_DRAFTS` is on. Then they render with a "Draft, not approved" stamp and a banner that names every item that is not approved, and why ("not approved" or "changed since approval").

The gate is a config flag, not a signed-in check, because mary.win has open registration and no owner or admin role: any visitor can make an account, so being signed in proves nothing. Turn the flag on locally or on a preview deploy to review drafts. Leave it off in production.

## Install and catalog commands

There is no public download yet (Linear MME-8169). The pages print the install command, and the lesson pages print their Try it in tuitor commands, only when `TUITOR_INSTALL_COMMAND` is set. While it is blank, the pages say "There's no install command yet. It comes with tuitor's first public release." (`App\Tuitor\Install::COMING`) and name the lesson's pack instead of printing commands.

tuitor has a built-in catalog address (`https://tuitor.dev/catalog`, `PackStore::DEFAULT_CATALOG` in sifrious/vanilla-php-reference PR #81), so `tuitor start <pack>` finds packs by name with no setting. `TUITOR_CATALOG` here is optional. When set, the pages add an `export TUITOR_CATALOG=...` line that points tuitor at that catalog instead.

`TUITOR_INSTALL_COMMAND` is shown exactly as written, as one block. Once tuitor.dev serves the PHAR (sifrious/vanilla-php-reference, `GET /download/tuitor.phar`), the intended value is Composer-style:

```
curl -fsSL https://tuitor.dev/download/tuitor.phar -o tuitor && chmod +x tuitor && sudo mv tuitor /usr/local/bin/tuitor
```

Set it only after that URL returns the PHAR.

## Refresh the snapshot

Copy a course only after `tuitor publish` has accepted it. Publishing refuses a course with any unapproved item and names each one (tuitor SPEC R7), so a course that publishes has an `approvals.json` that covers every item.

1. In the tuitor repo, publish into a new, empty directory. `publish` writes only the courses whose every item is approved, and for any other course it names each unapproved item and writes nothing of it. It also holds back a course whose files still contain a `linear.app` link or an `MME-<n>` issue id. Fix and approve what it names, then publish again into another new directory:

   ```sh
   php src/Tuitor/bin/tuitor approvals seeds/courses/<course_id>
   php src/Tuitor/bin/tuitor publish seeds /tmp/tuitor-catalog
   ```

2. `publish` writes a catalog: `index.json`, each published pack version, and `courses/<course_id>/` with `course.json`, `approvals.json` and the notes, copied byte for byte. Replace the course's directory in this repo with that one. Don't reformat the JSON or the Markdown: approvals are hashes of the exact bytes, and any change turns the course back into a draft.

   ```sh
   rm -rf resources/data/tuitor/courses/<course_id>
   cp -R /tmp/tuitor-catalog/courses/<course_id> resources/data/tuitor/courses/<course_id>
   ```

   The packs in the catalog are not copied here. A pack item needs its approval entry, which is in `approvals.json`.

3. Run the tests. The snapshot test checks the course format; the gate tests don't depend on which courses are present.

   ```sh
   ./vendor/bin/pest tests/Feature/TuitorPagesTest.php
   ```

4. Open `/tuitor/<course_id>` with `TUITOR_SHOW_DRAFTS` off. A 404 means the copy is not fully approved; turn the flag on to see which items the banner names.

To add a draft for review, copy `seeds/courses/<course_id>` from the tuitor repo without its `approvals.json`, and view it with `TUITOR_SHOW_DRAFTS` on.

This repo's `.gitattributes` stores text files with LF line endings. tuitor's files are LF, so their bytes, and their hashes, survive the commit. A file with CRLF endings would be rewritten and read as changed since approval.

`tests/Fixtures/tuitor-published/demo-arrays` is real `tuitor publish` output for tuitor's own fixture course. A test checks that it passes the gate unchanged, so a change on either side that breaks the hand-off fails here.

These steps follow `tuitor publish` as built in `sifrious/vanilla-php-reference` PR #74 (branch `claude/tuitor-launch-core`, `src/Tuitor/shell/Publisher.php` at `33bfac2`). If its output layout changes, update step 2 and `CourseSnapshot`.

## Tonight's snapshot

`laravel-to-rust` is a draft written for these pages from the `laravel-to-rust-01` to `03` packs at `8771a80`: titles and standards only, no approvals. The real course comes from the tuitor course branches and replaces it on the next refresh.

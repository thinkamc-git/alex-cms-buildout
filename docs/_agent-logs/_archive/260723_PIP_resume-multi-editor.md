NAME: PIP
PURPOSE: Evolve the single-résumé Library editor into a multi-résumé system (list of named résumés, master + slug variants, duplication).
STATUS: closed
LAST TOUCHED: 2026-08-31

## Objective: Multi-résumé Library editor (started 2026-07-23)

**Intent:** Alex wants "Resumes" in the CMS to hold multiple résumés instead of
one. Each has its own name and (mostly) reuses the existing single-résumé
editor/system (Edit/Config/PDF Exports tabs, draft/publish/snapshot). Needs:
- a list view (Pages-style) as the new landing screen for Resumes
- slugs: one résumé stays "master" and serves at `/resume/`, others serve at
  `/resume/<slug>/`
- duplication of a résumé (copy → new record)
- table/schema redesign — current schema is a hardcoded single row (id=1)

### Scan findings (current state, before any build)

**Schema today** (`site/db/migrations/0038_resumes.sql`): three tables,
`resumes` (single row, id=1, draft/published html+css), `resume_snapshots`
(FK resume_id), `resume_pdfs` (FK resume_id). The FK-per-resume shape already
supports multiple résumés with no structural change to the child tables —
only `resumes` needs new columns (name, slug, is_master or similar) and the
"single row" assumption removed from the app code.

**Current routes** (`site/index.php:221-237`): `/cms/resumes` (editor, no
slug/id param — implicitly id=1), autosave/preview/pdf endpoints same way,
public `/resume` → `resume-public.php`. All assume exactly one résumé; every
one of these needs a resume identifier (slug or id) added once multiple
résumés exist.

**Editor** (`site/cms/views/resume-edit.php`, 909 lines) — no list screen
exists yet; RESUME-SYSTEM.md §2 says "Clicking Resumes goes directly into the
editor — no list screen in MVP" and §9 already flags this exact V1 work:
"Multiple named résumés — editor becomes a list view (like Pages), each
résumé is its own record." So this objective is executing the already-noted
V1 plan, not inventing new direction.

**List-view pattern to reuse** (`site/cms/views/pages.php`): view-header
(title/subtitle/actions) → filter-bar (All/Archives pills) → content-block
sections → `partials/table.php` fed `$columns` + `$rows` (row = `href` +
`cells[]`, each cell `html`/`class`). Pages list also shows the row-actions
hover pattern, archived-item restore/delete flow, and `rel_time_html` for
relative timestamps — all directly reusable for a Resumes list (Name / Draft
saved / Last published / actions, mirroring Pages' columns almost exactly).
Redirects list (`redirects.php`) is the other reference for inline-editable
cells if needed later, but Pages is the closer structural match here since
résumés are full documents like Pages, not tabular metadata rows.

### Open questions to resolve with Alex before writing a Pre-Build Brief

- Exact `resumes` table shape: add `name`, `slug` (nullable/blank = master?
  or explicit `is_master` boolean + slug always required for non-master?),
  and how "the one master" is enforced/identified.
- Master résumé slug handling: is master allowed a custom slug later, or is
  `/resume/` permanently tied to whichever record is flagged master?
- Duplication: copy draft+published content only, or also snapshots/PDFs?
  New record starts unpublished regardless, presumably.
- Route shape for variants: `/cms/resumes/:slug/edit` vs `?slug=`, matching
  whichever convention Pages/Articles use (Pages uses `?slug=` query param,
  e.g. `/cms/pages/edit?slug=...`).
- Whether List view is genuinely the new landing screen (replacing "click
  Resumes → straight to editor") — confirmed by RESUME-SYSTEM.md §9 intent,
  but worth confirming the sidebar entry point should now route to the list.

### Timeline
- Attempting: initial repo scan (schema, routes, editor, list-view pattern)
  → SUCCEEDED — read-only, no commit; findings above.

### Outstanding (as of 2026-08-31)
- Full plan/schema design not yet written; Pre-Build Brief never produced —
  DROPPED (Alex has no intention of building this; closing without further
  action).

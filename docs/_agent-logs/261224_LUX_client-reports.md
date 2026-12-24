NAME: LUX
PURPOSE: Password-protected client reports at /reports/
STATUS: active
LAST TOUCHED: 2026-12-24

---

## Objective: Client reports section (started 2026-12-24)

**Intent:** Host packaged single-file HTML reports for clients (Outwitly first) behind a customizable password screen, hidden from search, with a file-driven index inspired by labs.alexmchong.ca. Another agent supplies one HTML file plus one JSON file per report and may later style the index card.

### Timeline
- Attempting: gate, index, `bin/reports.sh`, migration 0042, staging deploy
  → SUCCEEDED — on staging with a placeholder report; not committed, not on production
- Attempting: test the lock on staging with a throwaway client (locked pages, forged cookie, traversal, throttle, password change)
  → SUCCEEDED — all blocked as intended; throwaway client removed
- Attempting: rebuild the index from Alex's reference (cards with the password form inside), add the first real report
  → SUCCEEDED — on staging, checked in a browser on desktop and mobile. The index is now visible without a password, as in the reference; only the reports are locked
- Attempting: fix squat lone cards, open `/reports/` to everyone as a list of client folders
  → SUCCEEDED — on staging. Alex confirmed: indexes open, only the reports locked, revisit later
- Attempting: client logo on the `/reports/` card, production release
  → SUCCEEDED — `4cb2176`, live 2026-12-24. Migration 0042 applied; `setup.php` removed from the live webroot again after the deploy re-shipped it
- Attempting: client page redesign (Labs fonts, cards/rows toggle), all content read from `_config/meta.json`, corrected Outwitly card sizes from Alex
  → SUCCEEDED — approved on staging, released to production 2026-12-24

### Outstanding (as of 2026-12-24)
- Alex to set the production password: `bin/reports.sh password prod outwitly`
- labs.alexmchong.ca/Archive.zip is public and contains the Labs password file: remove it and change that password

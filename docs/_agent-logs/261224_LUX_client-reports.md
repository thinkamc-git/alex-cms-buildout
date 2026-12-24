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

### Outstanding (as of 2026-12-24)
- Alex to set the Outwitly password: `bin/reports.sh password staging outwitly`
- Replace the placeholder with the real report, then production (deploy, migrate, push, password)
- Index card styling
- labs.alexmchong.ca/Archive.zip is public and contains the Labs password file: remove it and change that password

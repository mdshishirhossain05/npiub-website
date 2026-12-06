# Evidence directory

`tools/inspect-site.mjs` writes its output here: one full-page screenshot per
page per viewport, named `<page>-<width>.png`, plus `findings.json`.

```bash
node tools/inspect-site.mjs https://staging.npiub.edu.bd
node tools/inspect-site.mjs http://127.0.0.1:8000
```

**It is empty as of 28 October 2026, and that is the single most important fact
in the current round of work.** The rendered site has never been inspected.
`staging.npiub.edu.bd:443` and `npiub.edu.bd:443` are both refused by this
container's egress policy (403 to CONNECT), and the application cannot be
served locally either, because `vendor/` holds 171 empty directories and
Composer cannot authenticate against the GitHub hosts its archives come from.
`docs/NPIUB_Visual_UX_Remediation_Report.md` §1 has the evidence and the two
ways to unblock it.

Nothing is ever written here by hand. A screenshot in this directory means a
browser took it. If this directory is empty, no page of this site has been
looked at — and no claim about how the site looks should be believed.

Everything here except this README is gitignored: the files are large, binary,
and wholly replaced by the next run, so they are worth keeping on disk and not
worth keeping in the history.

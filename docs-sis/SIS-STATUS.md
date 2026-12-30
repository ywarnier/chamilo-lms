# Chamilo SIS – status and handoff notes

Last updated: 2026-12-30. Read this first when resuming the SIS work.

## Goal
A student information system inside Chamilo for school / training-company administration.
Target URL `/sis`. Core integration, enabled only by `config/packages/sis.yaml`.
Audience: schools and training companies, schools first.

## Decisions (2026-12-30, Yannick)
- Not a plugin. Invisible unless `sis.yaml` has `enabled: true`. No Administration toggle.
- SIS tables always created by regular Doctrine migrations, regardless of `sis.enabled`.
- Path `/sis`, data `/sis-data`. Login route `sis` is reserved.
- Roles: `ROLE_SIS_MANAGER`; salaries later need `ROLE_SIS_SALARIES`. Admins keep full access. Roles hidden in the UI while SIS is disabled.
- Reuse user / usergroup / session / course / room / branch. Dedicated `sis_*` tables only for missing data, always referencing `user.id`.
- Guardians are Chamilo users. `user_rel_user` is not suitable (social/HR/boss; no payer share), so `sis_guardian` stores the link.
- One SIS for the whole installation; people lists may filter by URL.
- First real country pack: Belgium / Fédération Wallonie-Bruxelles. Neutral default stays.
- Salaries later: full payroll calculation delegated to country packs.
- Dolibarr: ignore for now; removed from near-term roadmap.
- Creating a person or linking a guardian: pick an existing user or create a new one. The picker hides users who already have that SIS role.
- SIS managers who are not admins get a main sidebar entry when the SIS is on. Admins keep the Administration block.
- First reports: FWB pupil headcount and attendance summaries. Rules and sources: `docs-sis/FWB-REPORTS.md`. Attendance reuses course sheets. CSV export.
- Training companies: `sis_organisation`, because the extra field `company` and BuyCourses company are free-text, not a shared organisation.

## Status
- People section is live: students, staff, guardians, classes, picker, organisations.
- Reports section is live: headcount and attendance, CSV.
- Tables: `sis_person`, `sis_guardian`, `sis_organisation`. Classes reuse `usergroup`. Attendance reuses `c_attendance_*`.
- `be` pack validates the national register number.
- Salaries, costs and planning remain placeholders.

## Open questions
See `docs-sis/DESIGN.md` and `docs-sis/FWB-REPORTS.md`.

## Next steps
- Planning, then costs, then payroll in country packs.
- User documentation in the docs repository under `3.x/en/`.
- Decide the open headcount questions before treating the report as an official FWB filing.

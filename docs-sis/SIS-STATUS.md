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

## Status
- People section is live: students, staff, guardians, classes.
- Tables: `sis_person`, `sis_guardian`. Classes reuse `usergroup`.
- `be` pack validates the national register number.
- Salaries, costs and planning remain placeholders.

## Open questions
1. Attach existing users from a picker, or only create new accounts?
2. Menu entry for a SIS manager who is not an admin?
3. First FWB reports?
4. Training-company person fields?

## Next steps
- Planning, then costs, then payroll in country packs.
- User documentation in the docs repository under `3.x/en/`.

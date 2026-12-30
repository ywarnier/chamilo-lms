# DESIGN — Chamilo SIS: the /sis area (core, gated by sis.yaml)

Status: People section implemented on branch `sis` (2026-12-30). The earlier proof of concept was a plugin; that approach is abandoned.

## 1. Goals and scope

Add a **Student Information System (SIS)** to Chamilo for school and training-company administration: staff, salaries, training costs and training planning, under `/sis`. The default feature set is **country-neutral**; **country packs** add country-specific fields, rules and reports.

Audience (2026-12-30): **both schools and training companies, schools first**.

Decisions:
- **Core integration**, not a plugin. Enabled only by copying `config/packages/sis.yaml.dist` to `config/packages/sis.yaml` and setting `enabled: true`. No Administration toggle.
- When the file is missing or `enabled` is not true, the SIS is invisible to everyone, including platform administrators. The new SIS roles do not appear in role pickers while the SIS is disabled.
- **SIS tables are always created by regular Doctrine migrations**, whether or not `sis.enabled` is true.
- Storage: reuse `user`, `usergroup` / `usergroup_rel_user`, `session`, `course`, `room`, `branch`, and extra fields where they fit. Add `sis_*` tables only for what is missing. Every SIS row that is about a person references `user.id`.
- One SIS for the **whole installation**, not per access URL. People lists can filter by URL when that filter is cheap (`access_url_rel_user`).
- Guardians are always Chamilo users. `user_rel_user` is the social / HR / student-boss graph; its parent type is commented out and it has no payer share. Guardian links therefore live in `sis_guardian`.
- Access: platform admins and the new `ROLE_SIS_MANAGER`. Salaries need `ROLE_SIS_SALARIES` on top of SIS manager. Admins keep full access through the role hierarchy.
- Salaries (later): full payroll calculation (gross to net, contributions), delegated to country packs.
- Dolibarr is ignored for now and is not a near-term roadmap step.
- First real country pack: Belgium, French-speaking community (Fédération Wallonie-Bruxelles). The neutral pack stays usable everywhere.
- The login route name `sis` is reserved. `authentication.yaml` cannot use it; the helper throws a clear error.

## 2. Roles and permissions

Chamilo 3 gates administration with Symfony roles (`ROLE_HR`, `ROLE_QUESTION_MANAGER`, …), assignable on the user add/edit forms. The `permission` / `permission_rel_role` tables exist, but they are a separate RBAC overlay and are not how those admin roles are granted.

Chosen design:
- `ROLE_SIS_MANAGER` — People and the other non-salary SIS sections.
- `ROLE_SIS_SALARIES` — salary screens later; implies `ROLE_SIS_MANAGER`.
- `ROLE_ADMIN` implies both.

Both roles are rows in `role` (`SIS_MANAGER`, `SIS_SALARIES`) so they appear in the same pickers as the other extra roles, but only while `sis.enabled` is true.

## 3. People data model

Reused tables:
- `user` — students, staff, guardians
- `usergroup`, `usergroup_rel_user` — classes
- `access_url_rel_user` — optional URL filter

New tables (migration `V310/Version20261230120000`):
- `sis_person` — one row per user: student/staff/guardian flags, student number, staff number, job title, contract type, national register number, CFWB identifier, created/updated at/by
- `sis_guardian` — guardian user ↔ student user, relationship type, payer flag, payer share, created/updated at/by

## 4. FWB people fields

See `docs-sis/FWB-PEOPLE.md`. Implemented now:
- Belgian national register / BIS number, 11 digits, modulo 97 checksum (with the post-2000 prefix rule)
- CFWB identifier (`cfwb_id`), stored as an opaque string; SIEL uses it as `ScolarisableId` / identifiant CFWB. No invented checksum.

## 5. Screens and API

Vue under `/sis/people`: list/search, create, edit, view for students, staff and guardians; classes reuse usergroups.

API under `/sis-data/people`, `/sis-data/guardians`, `/sis-data/classes`. Writes are POST/PUT/PATCH/DELETE and go through `CsrfProtectionListener`. Access: 404 if SIS disabled; admin or SIS manager otherwise.

## 6. Neutral default and country packs

Unchanged: `default` and `be` packs, allowlisted, fallback to neutral. Pack labels go through the core catalogs. The `be` pack now drives national-register validation.

## 7. Roadmap

1. Plugin PoC (done, superseded).
2. Core skeleton: `/sis`, `sis.yaml` gate, country packs.
3. **People (this iteration)**: students, staff, guardians, classes.
4. Training planning: rooms, occurrences, teacher assignment.
5. Training costs and fees.
6. Staff salaries: full payroll (gross to net, contributions) in country packs.
7. FWB reports once the legal list is confirmed.
8. Roles refinement if a dedicated salaries UI needs more than `ROLE_SIS_SALARIES`.

## 8. Security and privacy

- Disabled: `/sis*` and `/sis-data*` answer 404. SIS roles hidden in pickers.
- Enabled: People requires admin or `ROLE_SIS_MANAGER`. Salaries placeholder requires admin or `ROLE_SIS_SALARIES`.
- National register numbers are personal data: restrict to SIS managers, minimise display, support later GDPR export/erasure.

## 9. Open questions

1. Should creating a SIS person always create a new Chamilo user, or also attach an existing account from a picker?
2. Should a SIS manager who is not an admin get a menu entry outside Administration?
3. Which FWB reports are required in the first reporting iteration?
4. Training companies: which person fields replace the FWB school identifiers?

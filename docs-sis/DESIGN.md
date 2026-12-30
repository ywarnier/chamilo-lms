# DESIGN — Chamilo SIS: the /sis area (core, gated by sis.yaml)

Status: People, organisations, user picker, main-menu entry and first reports implemented on branch `sis` (2026-12-30). The earlier proof of concept was a plugin; that approach is abandoned.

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

Decisions recorded on 2026-12-30 after the People iteration:
- Creating a SIS person can **attach an existing Chamilo user** (searchable picker) or **create a new user**. The picker excludes users who already have a `sis_person` row for that role. Linking a guardian to a student uses the same two paths.
- A SIS manager who is not an admin gets a **main sidebar entry**. It is visible only when `sis.enabled` is true and the user has `ROLE_SIS_MANAGER` or `ROLE_ADMIN`. Admins also keep the Administration block.
- First reports: pupil headcount and attendance / absence summaries, under `/sis/reports`, gated like the rest of the SIS. Official FWB rules and sources are in `docs-sis/FWB-REPORTS.md`. Attendance reuses Chamilo course attendance sheets.
- Training companies: the optional extra field `company` and BuyCourses `buycourses_company` are free-text user values, not a shared organisation. The SIS adds `sis_organisation` and links it from `sis_person`. The table is country-neutral.

## 2. Roles and permissions

Chamilo 3 gates administration with Symfony roles (`ROLE_HR`, `ROLE_QUESTION_MANAGER`, …), assignable on the user add/edit forms. The `permission` / `permission_rel_role` tables exist, but they are a separate RBAC overlay and are not how those admin roles are granted.

Chosen design:
- `ROLE_SIS_MANAGER` — People, reports and the other non-salary SIS sections.
- `ROLE_SIS_SALARIES` — salary screens later; implies `ROLE_SIS_MANAGER`.
- `ROLE_ADMIN` implies both.

Both roles are rows in `role` (`SIS_MANAGER`, `SIS_SALARIES`) so they appear in the same pickers as the other extra roles, but only while `sis.enabled` is true.

The SPA reads `platform-config` key `sis.enabled`, which the server emits only when the SIS is on and the current user is an admin or SIS manager. The sidebar entry uses that flag.

## 3. People data model

Reused tables:
- `user` — students, staff, guardians
- `usergroup`, `usergroup_rel_user` — classes
- `access_url_rel_user` — optional URL filter
- `c_attendance`, `c_attendance_calendar`, `c_attendance_sheet` — attendance reports

New tables:
- `sis_person` — one row per user: student/staff/guardian flags, student number, staff number, job title, contract type, national register number, CFWB identifier, organisation, enrollment and leaving dates, pupil status, education level, implantation, created/updated at/by (`V310/Version20261230120000`, extended by `V310/Version20261230180000`)
- `sis_guardian` — guardian user ↔ student user, relationship type, payer flag, payer share, created/updated at/by
- `sis_organisation` — employer or client company: name, optional code, created/updated at/by (`V310/Version20261230180000`)

## 4. FWB people fields

See `docs-sis/FWB-PEOPLE.md`. Implemented now:
- Belgian national register / BIS number, 11 digits, modulo 97 checksum (with the post-2000 prefix rule)
- CFWB identifier (`cfwb_id`), stored as an opaque string; SIEL uses it as `ScolarisableId` / identifiant CFWB. No invented checksum.

## 5. Screens and API

Vue under `/sis/people`: list/search, create (existing user or new user), edit, view for students, staff and guardians; classes reuse usergroups. A student view can link a guardian by picker or by creating a user.

Vue under `/sis/reports`: headcount and attendance summary, with CSV export.

API under `/sis-data/people`, `/sis-data/users`, `/sis-data/guardians`, `/sis-data/classes`, `/sis-data/organisations`, `/sis-data/reports/headcount`, `/sis-data/reports/attendance`. Writes are POST/PUT/PATCH/DELETE and go through `CsrfProtectionListener`. Access: 404 if SIS disabled; admin or SIS manager otherwise.

## 6. Neutral default and country packs

Unchanged: `default` and `be` packs, allowlisted, fallback to neutral. Pack labels go through the core catalogs. The `be` pack now drives national-register validation and names the headcount and attendance reports.

## 7. Reports

See `docs-sis/FWB-REPORTS.md`. The headcount report lists pupils enrolled on a reference date from stored enrollment facts. It does not decide Cour des comptes or NTPP eligibility. The attendance report aggregates existing Chamilo sheets per student, class and period.

## 8. Roadmap

1. Plugin PoC (done, superseded).
2. Core skeleton: `/sis`, `sis.yaml` gate, country packs.
3. People: students, staff, guardians, classes, existing-user picker, organisations.
4. First reports: headcount and attendance summaries.
5. Training planning: rooms, occurrences, teacher assignment.
6. Training costs and fees.
7. Staff salaries: full payroll (gross to net, contributions) in country packs.
8. Further FWB reports once the open questions in `FWB-REPORTS.md` are decided.
9. Roles refinement if a dedicated salaries UI needs more than `ROLE_SIS_SALARIES`.

## 9. Security and privacy

- Disabled: `/sis*` and `/sis-data*` answer 404. SIS roles hidden in pickers. No sidebar entry and no `sis` key in platform config.
- Enabled: People and reports require admin or `ROLE_SIS_MANAGER`. Salaries placeholder requires admin or `ROLE_SIS_SALARIES`.
- National register numbers are personal data: restrict to SIS managers, minimise display, support later GDPR export/erasure.
- The user picker is limited to SIS managers and returns only id, name, username and email.

## 10. Open questions

1. Default headcount date: always 15 January, or 30 September / 1 October by level?
2. Should free pupils be removed from the enrolled total?
3. Should implantation become a FASE site record?
4. Should 15 January move to the next school working day when it is not a school day?
5. Can course attendance later map to FWB half-days?

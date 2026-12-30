# Chamilo SIS – status and handoff notes

Last updated: 2026-12-30. Read this first when resuming the SIS work.

## Goal
A student information system inside Chamilo for school / training-company administration:
people (staff, students, guardians), staff salaries, training costs, training planning.
Target URL `/manage` (like `/admin`). **Core integration**, enabled only by `config/packages/sis.yaml`.
No Dolibarr runtime dependency. Country packs on top of a neutral default.

## Decisions so far
- 2026-12-26: plugin PoC with placeholder pages, country packs, admin-only.
- 2026-12-30 (Yannick): **not a plugin**. Integrate in core, invisible unless `config/packages/sis.yaml` contains `enabled: true`.
- First core iteration keeps PoC parity: dashboard + four placeholder pages, packs `default` and `be`, admin-only.

## Where things are
- Branch: `sis` on `ywarnier/chamilo-lms`, based on `chamilo/chamilo-lms` `master`.
- Enable example: `config/packages/sis.yaml.dist` (copy to `sis.yaml`, gitignored).
- Code: `src/CoreBundle/Sis/`, `src/CoreBundle/Controller/SisManageController.php`, Vue under `assets/vue/views/sis/`.
- Design and research: `docs-sis/DESIGN.md`, `docs-sis/RESEARCH.md`.
- User doc draft: written outside this repository for the docs `3.x/en/` space.

## Status
- Disabled by default. `/manage` answers 404. No admin block.
- Enabled: admin 200, other roles 403. Country pack from `sis.country_pack`, fallback to neutral.
- No SIS database tables yet.

## Open questions for Yannick
1. Roles besides admins (`ROLE_HR`? new role?) and who may see salaries?
2. Target: schools, training companies, or both?
3. Salaries: payroll calculation, or record contracts/payments and export?
4. Replace Dolibarr, or sync with it for invoicing/accounting?
5. First country packs, and which Belgian legal fields/reports?
6. SIS tables: always migrated, or created only when enabled?
7. `/manage` top-level vs `/admin/manage`?
8. One SIS per access URL, or one for the installation?

## Next steps once answered
- Doctrine entities referencing Chamilo users/courses/sessions/usergroups.
- Real forms, validation, per-permission access (salary data restricted).
- User documentation in the docs repository under `3.x/en/`.

# DESIGN — Chamilo SIS: the /sis area (core, gated by sis.yaml)

Status: first core implementation on branch `sis`. The earlier proof of concept was a plugin (`public/plugin/SisManage/`); that approach is abandoned.

## 1. Goals and scope

Add a **Student Information System (SIS)** to Chamilo for school and training-company administration: staff, salaries, training costs and training planning, under a top-level path `/sis` (analogous to `/admin`). The default feature set is **country-neutral**; **country packs** add country-specific fields, rules and reports.

Decisions:
- **Core integration**, not a plugin. The SIS ships with Chamilo but stays off until an administrator copies `config/packages/sis.yaml.dist` to `config/packages/sis.yaml` and sets `enabled: true`.
- Enabling stays **only** in that server file. There is no Administration toggle.
- When the file is missing or `enabled` is not true, the SIS is invisible to everyone, platform administrators included.
- **SIS tables are always created by regular Doctrine migrations**, whether or not `sis.enabled` is true. The rest of Chamilo must keep working with those tables present. This first iteration has no SIS tables yet.
- **No Dolibarr runtime dependency**. `ywarnier/dolibarr-chamilo` is reference material only.
- Platform administrators only for now. `ROLE_HR` can be added later without changing the enable flag.

## 2. What this iteration implements

Parity with the plugin PoC, no new business features:

| Item | Location |
| --- | --- |
| Enable flag and country pack | `config/packages/sis.yaml` (`sis.enabled`, `sis.country_pack`); example in `sis.yaml.dist` |
| Symfony configuration tree | `src/CoreBundle/DependencyInjection/SisConfiguration.php`, `SisExtension.php` |
| Runtime config | `src/CoreBundle/Sis/SisConfig.php` |
| 404 while disabled | `src/CoreBundle/Sis/SisRequestSubscriber.php` |
| SPA shell + data endpoint | `src/CoreBundle/Controller/SisManageController.php` |
| Vue pages | `assets/vue/views/sis/`, `assets/vue/router/sis.js` |
| Country packs | `src/CoreBundle/Sis/Country/packs/default.php`, `be.php` |
| Admin entry | Administration index block, only when enabled |

Pages (placeholders):

| Page | URL |
| --- | --- |
| Manage dashboard | `/sis` |
| People management | `/sis/people` |
| Staff salaries | `/sis/salaries` |
| Training costs | `/sis/costs` |
| Training planning | `/sis/planning` |
| Dashboard data | `/sis-data` |

`/sis-data` follows the repository convention of a `-data` suffix next to the SPA path (same shape as the former `/manage-data`).

### Enable

1. Copy `config/packages/sis.yaml.dist` to `config/packages/sis.yaml`.
2. Set `sis.enabled: true`. Optionally set `sis.country_pack` (`default` or `be`).
3. Clear the Symfony cache.
4. Sign in as a platform administrator. **Administration** shows a **Manage** block; `/sis` opens the dashboard.

`config/packages/sis.yaml` is gitignored so a local enablement is not committed. There is no setting in Administration > Settings, and no switch on the admin index, to turn the SIS on or off.

### Why Vue, not Twig

New administration areas in Chamilo 3 are Vue SPA pages: `/admin` is a Vue shell, admin lists use `Base*` components, and every new Vue route declares a breadcrumb. Twig is not used for core admin screens. These first SIS pages follow that pattern. The SPA HTML is served by `SisManageController` rather than `IndexController` so a disabled SIS, or a non-admin visitor, never receives the Vue shell.

### Why the `sis:` root

A dedicated Symfony configuration tree (`sis.enabled`, `sis.country_pack`) matches the request for `config/packages/sis.yaml`, validates types, and supplies defaults when the file is absent. Parameters-only YAML would work but would not reject unknown keys or coerce types. The tree is registered from `Kernel::build()` so the SIS stays inside CoreBundle.

## 3. Neutral default feature set

Derived from the comparison in `RESEARCH.md` (RosarioSIS as main functional inspiration, OpenSIS for academic structure, AlekSIS for modularity):

| Area | Neutral default | Reuse in Chamilo |
| --- | --- | --- |
| People / staff records | Staff number, job title, contract type; students/trainees; guardians | `src/CoreBundle/Entity/User.php`, extra fields (`ExtraField.php`) |
| Contracts & salaries | Contracts, salary amount, pay period, payments, staff balances | new SIS tables (later) |
| Training costs & budgets | Income/expenses per course or session, fees, payments, balances | `Course.php`, `Session.php`, BuyCourses payments as reference |
| Training planning | Rooms, occurrences (date/time, room, teacher), calendar | `Room.php`, `Session.php`, attendance calendars |
| Rooms / resources | Rooms and branches | `Room.php`, `Branch.php` |
| Students / trainees admin | Enrolment status, guardians, classes | `Usergroup.php` (classes), `SessionRelUser.php` |
| Enrolments & fees | Enrolments linked to fees | `SessionRelCourseRelUser.php`, `CourseRelUser` |
| Reporting | Lists and CSV/PDF exports, monthly stats | existing export helpers |

## 4. Country-specific customization

- A **country pack** is a PHP file returning an array in `src/CoreBundle/Sis/Country/packs/`: `default.php` (neutral) plus `be.php`. Packs are not web-accessible.
- Pack labels and field names are English source strings, translated through the core catalogs (`messages.*.po`, `assets/locales/*.json`), like the other SIS UI strings.
- The active pack is `sis.country_pack` in `sis.yaml`.
- Loading: the selected code must match `/^[a-z][a-z0-9_]{0,15}$/` and be one of the packs discovered on disk; otherwise the neutral pack is used. The selected pack overrides the neutral pack one level deep.
- Later evolution: packs can ship field definitions, validators, payroll calculators as tagged services, and report templates.

## 5. Architecture in Chamilo 3

- **Now**: core Vue placeholders, admin-only, gated by `sis.yaml`. No SIS tables.
- **Next**: Doctrine entities for staff records, contracts, salary payments, cost entries, planning occurrences. **Migrations always run**, including on platforms where the SIS stays disabled. Tables may exist unused; they must not break the rest of Chamilo.
- **Roles**: `ROLE_HR` already exists. Proposal: SIS read for `ROLE_HR`, salary data only for a dedicated permission, configuration for `ROLE_ADMIN`.
- **UI**: Vue, base components, breadcrumbs.
- **Reuse**: users, courses, sessions, usergroups (classes), rooms, branches, extra fields. SIS tables reference `user.id`.

## 6. Reuse plan

- **Dolibarr module** (`ywarnier/dolibarr-chamilo`): data model (student/guardian with payer share, enrolment, class membership with dates, occurrences with rooms, attendance presence, teacher assignments), pure rules in `lib/schoollogic.lib.php`, sync/reconciliation design. Salaries and training costs are not implemented there.
- **RosarioSIS**: staff salaries and payments, income/expenses, student fees and balances, scheduling with course periods, plugin action hooks.
- **OpenSIS**: student records, staff records, scheduling, report cards.
- **AlekSIS**: core + optional apps model, which maps to neutral core + country/feature packs.

## 7. Integration with Dolibarr

- **Replace**: SIS inside Chamilo becomes the administration tool; Dolibarr stays optional for accounting.
- **Sync**: keep Dolibarr as the accounting/invoicing system and exchange enrolments, fees and payments through the REST API.
- Recommendation: build the SIS natively, add an optional Dolibarr export/sync later.

## 8. Roadmap

1. **Plugin PoC (done, superseded)**: plugin pages, country packs, admin-only.
2. **Core skeleton (this branch)**: `/sis` in core, `sis.yaml` gate, country packs, placeholder Vue pages.
3. **MVP**: entities and list/create/edit screens for people, salaries, costs, planning. Tables added by regular migrations.
4. **Fees & enrolments**: link enrolments to fees and payments; guardian payer shares.
5. **Country packs**: Belgium pack with real fields and reports; pack API for third parties.
6. **Roles & reporting**: HR role permissions, dashboards, exports, optional Dolibarr sync.

## 9. Security and privacy

- Disabled: `/sis*` and `/sis-data` answer 404 before authentication. No admin block, no `sis` key in `/platform-config/list`.
- Enabled: platform administrator required, checked server-side. Other roles receive 403.
- GET only in this iteration. Future writes are POST/PUT/PATCH/DELETE and are covered by `CsrfProtectionListener`.
- Country pack selection is allowlisted; pack files live outside `public/`.
- Vue templates escape interpolated values; no `v-html` of pack or user data.
- Salary and national ID data: restrict to dedicated roles, audit changes, minimise retention, support GDPR export/erasure.

## 10. Open questions

1. Which roles besides admins: existing `ROLE_HR`, session managers, a new SIS manager role? Who may see salaries?
2. Target users: schools (students, parents, classes) or training companies (trainees, corporate clients), or both?
3. Should salaries include payroll calculation, or only record contracts and payments and export to payroll software?
4. Dolibarr: replace it, or keep it for invoicing/accounting with sync?
5. Which country packs first (Belgium?), and which legal fields/reports are required?
6. Multi-URL: one SIS per portal, or one SIS for the whole installation?

# RESEARCH — Chamilo SIS / Manage

Research notes for the Student Information System (SIS) in Chamilo 3.

## 1. Existing Dolibarr work

The repo is **not** under the `ybtbeez` account (that account only has the forks `chamilo-lms`, `docs`, `SellYourSaas`). It lives under Yannick's personal account:

- **ywarnier/dolibarr-chamilo** — https://github.com/ywarnier/dolibarr-chamilo (public, branch `main`, last commit `ffaf79f` on 2026-12-07 "Create and edit courses from Dolibarr"). Cloned to `/workspace/sis-research/dolibarr-chamilo`.
- No repo named "Dolibarr School" / "dolibarr-school" exists on `ywarnier`, `ybtbeez` or `beeznest`. The module was renamed from `school` to `chamilo` (commit `8ca504c`, 2026-11-18), which explains the older name.

What it is: a **Dolibarr module** ("Chamilo for Dolibarr", module no. 104802, GPL v3, Dolibarr ≥ 24) where Dolibarr is the place where school data is created and edited, and changes are pushed to Chamilo through Chamilo's REST API with an external admin API key, via a retry queue (`llx_chamilo_syncqueue`).

### Inventory

| Area | Implemented | Tables / files |
| --- | --- | --- |
| Connection & sync | API key, connection test, queue with retries/backoff, cron, sync log, reconciliation report | `llx_chamilo_syncqueue`, `class/syncqueue.class.php`, `class/schoolreconcile.class.php` |
| Catalogue | Courses and sessions imported from Chamilo as Dolibarr service products; create/edit course (label, price, visibility); create session in both | `llx_chamilo_course`, `llx_chamilo_session`, `llx_chamilo_session_course` |
| Students & parents | Students, parents (Dolibarr third parties), parent/child relation with payer share, parents following children | `llx_chamilo_student`, `llx_chamilo_guardian`, `llx_chamilo_student_parent` |
| Enrolments & billing | Enrolment in courses/sessions; draft invoices or draft orders to paying parents, split by share; class extra activities billed | `llx_chamilo_enrolment`, `llx_chamilo_enrolment_invoice`, `llx_chamilo_class_activity*`, `class/schoolbilling.class.php` |
| Teachers / staff | Teachers = Dolibarr employees linked to Chamilo accounts, assigned to courses/sessions | `llx_chamilo_teacher`, `llx_chamilo_course_teacher`, `llx_chamilo_session_teacher` |
| Classes | Classes of students mirrored as Chamilo usergroups, announcements to parents of a class | `llx_chamilo_class`, `llx_chamilo_class_student`, `llx_chamilo_class_session` |
| Branches, rooms, planning | Branches, rooms (Dolibarr Resources), attendance dates/occurrences mirrored as Chamilo rooms and attendance calendars; attendance pulled back | `llx_chamilo_branch`, `llx_chamilo_room`, `llx_chamilo_attendance`, `llx_chamilo_occurrence`, `llx_chamilo_presence` |
| Stats | Monthly counts | `llx_chamilo_stat` |
| Automation | 46 MCP tools | `class/mcp/*`, `doc/MCP.md` |
| **Staff salaries / payroll** | **Not implemented** (no salary tables or screens) | — |
| **Training costs / budgets** | Only prices and parent cost shares; no cost/budget tracking | — |
| Country-specific bits | None found; multi-entity support via Dolibarr `entity` column | — |

### Reusable for the Chamilo SIS

- **Data model**: student ↔ guardian (relation, payer share), enrolment (student, session, course), class membership with date range, occurrence (session/course, room, start/end), presence, teacher assignment per course/session, branch → room.
- **Business rules** in `lib/schoollogic.lib.php` (pure functions: price handling, payer shares adding up to 100, username mapping, URL handling) — portable as specifications.
- **Sync design** if Dolibarr stays in the loop: id mapping on both sides, idempotent retries, reconciliation report.
- Not reusable as-is: Dolibarr UI pages, Dolibarr rights, MCP layer. The plugin has **no Dolibarr runtime dependency**.

## 2. The FOSDEM SIS: AlekSIS

- Talk: **"AlekSIS - What are the needs of a free school information system?"**, Jonathan Weth, FOSDEM 2024, Sat 3 Feb 2024, BOF track. https://fosdem.org/2024/schedule/event/fosdem-2024-3698-aleksis-what-are-the-needs-of-a-free-school-information-system-/
- The abstract says AlekSIS is "a free school information system helping with digitisation of school organisation", mainly used by German schools, and asks which legal or organisational requirements other countries have — the same country-customization question as this project.
- Project: https://aleksis.org/ — source https://edugit.org/AlekSIS/official/AlekSIS — licence **EUPL-1.2-or-later** (Teckids e.V.) — stack **Python / Django**, latest release on PyPI **2025.1.1**.
- Architecture: a **core platform plus separately maintained apps**. Official apps include Chronos (timetables), Lesrooster (timetable creation), Cursus (subjects and courses), Alsijil (class register), Kolego (absences), CSVImport, LDAP import, Untis import/export, Matrix.
- Country/localization: modular apps are the extension point; the FOSDEM session was explicitly about internationalising beyond German schools. No country-pack mechanism was identified.
- Borrow: the core + optional modules idea (neutral core, optional country/feature packs), timetable/absence/class-register concepts. Code cannot be copied directly (Python vs PHP, EUPL vs GPL), so only ideas.

## 3. Feature comparison: OpenSIS vs RosarioSIS vs AlekSIS

| | **OpenSIS Classic (Community Edition)** | **RosarioSIS** | **AlekSIS** (FOSDEM 2024) |
| --- | --- | --- | --- |
| License & edition model | GPL v2 community edition, free and self-hosted; paid hosted tiers (Core/Essential/Advanced/Enterprise) add billing, admissions, API, integrations ([README](https://github.com/OS4ED/openSIS-Classic), [pricing overview](https://eztoolset.com/tools/opensis/)) | GPL-2.0, fully open source; hosted plans on rosariosis.com, some accounting features premium there ([LICENSE](https://github.com/francoisjacquet/rosariosis), [apps](https://www.rosariosis.com/apps)) | EUPL-1.2-or-later, fully open source ([PyPI](https://pypi.org/project/AlekSIS/)) |
| Stack / DB | PHP, MySQL-compatible | PHP; PostgreSQL or MySQL/MariaDB | Python, Django |
| Maturity & activity | Release V9.2 (2025-10-30), README badge 9.3; last push 2026-12-22; 14 contributors; 355 stars | v13.0.4 (2026-11-09), frequent releases; last push 2026-12-24; 9 contributors; 661 stars | 2025.1.1 (2025); maintained by Teckids e.V. |
| Students / admissions | Student profiles, demographics, enrolment records; online admissions only in paid tiers | Students module, online user and student registration | Core person management |
| Staff / HR | Staff profiles and institutional records | Users module (staff accounts, profiles) | Core users/persons |
| Payroll / salaries | Not in the community edition | **Accounting module: staff salaries and payments, staff balances** | Not a focus |
| Fees / billing / costs | Billing only in paid tiers | **Student Billing (fees, payments, balances, statements) and Accounting (income, expenses)** | Not a focus |
| Scheduling / timetable / planning | Courses, course periods, student scheduling, calendars, marking periods | Scheduling: subjects, courses, course periods, requests and scheduler | Chronos, Lesrooster, Untis import |
| Attendance | Yes, recording and reporting | Yes, Attendance module | Kolego (absences), Alsijil (class register) |
| Grades / report cards | Gradebook, progress reports, report cards, transcripts | Grades module | Via apps |
| Parent / student portal | Yes | Yes | Yes (dashboard) |
| Reporting | Academic reports; BI/state reporting in enterprise tier | Reports per module, PDF, Excel export | Via apps |
| Localization / country customization | 4 UI languages (ar, en, es, fr); no country packs | ~50 locales; translation SQL per locale for plugins; no country packs | German-school oriented; modular apps as extension point |
| Extensibility | Modules directory, no formal plugin API found | **Plugins and add-on modules with action hooks** (`plugins/README.md`), add-ons catalogue | **Core + apps** architecture |
| API | Small `api/` folder (school, staff, enrolment info); full API in paid tiers | No public REST API documented | Django-based |
| Relevance for our Chamilo SIS | Reference for student records, staff records, scheduling and academic structure | **Closest match**: salaries, fees, income/expenses, scheduling, plugin hooks — main functional inspiration | Inspiration for modular core + optional packs and the country-requirements question |

Sources: https://github.com/OS4ED/openSIS-Classic · https://www.opensis.com/ · https://github.com/francoisjacquet/rosariosis · https://www.rosariosis.org/ · https://www.rosariosis.org/RosarioSIS_presentation/ · https://aleksis.org/ · FOSDEM talk link above.

Other open-source SIS for comparison: Gibbon (https://gibbonedu.org/), OpenEduCat (https://openeducat.org/), Frappe Education (https://frappe.io/education), SchoolTool (https://www.schooltool.org/).

## 4. Proposed feature basis for the Chamilo SIS

**Neutral default (country pack `default`)** — inspired mainly by RosarioSIS, with OpenSIS for academic structure:
1. People management: staff records (staff number, job title, contract type), students/trainees, guardians — linked to existing Chamilo users.
2. Staff salaries: contracts, salary payments, staff balances (RosarioSIS Accounting model), without country tax rules.
3. Training costs: income and expenses per course/session, fees assigned to students, payments and balances (RosarioSIS Student Billing + Accounting).
4. Training planning: rooms, course periods/occurrences, teacher assignment, calendar view (RosarioSIS/OpenSIS scheduling, AlekSIS timetables).
5. Attendance and reporting: reuse Chamilo attendance; exports (CSV/PDF).

**Country packs** (e.g. `be`): extra legal staff/student fields and ID formats (Belgian national register number), payroll specifics (employer contributions, social security office), statutory reports (DmfA, tax form 281.10), date/currency formats. Packs only add or override; the neutral default stays usable everywhere.

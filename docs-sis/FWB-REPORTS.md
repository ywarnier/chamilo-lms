# FWB headcount and attendance reports

Research notes for the first SIS reports. Only rules that official FWB texts state are recorded. The SIS implements the facts it can store; it does not invent eligibility.

## Two different “comptages”

The Fédération Wallonie-Bruxelles uses more than one reference date.

1. **Cour des comptes / community funding count — 15 January.**  
   Circular 9632 of 18 December 2025 (*Comptage des élèves pour la Cour des Comptes et ramassage concurrentiel du 15 janvier 2026*) asks every school, all levels and networks, to list pupils **regularly enrolled** on 15 January at the last lesson hour. The list excludes:
   - pupils who were enrolled but never attended, unless the absence is covered by a long-term medical certificate or another document that validly justifies it;
   - pupils who left the school for good before 15 January.

   Schools transfer the list between 15 and 23 January through SIEL Web, Creos or ProEco. The administration, then the Cour des comptes, decides which of those pupils actually count for the split of funding between the French and Flemish Communities.  
   Source: https://gallilex.cfwb.be/circulaires/53132 and the PDF https://gallilex.cfwb.be/sites/default/files/circulaires/2025-12/53132_0000.pdf

2. **Staffing and operating grants (encadrement, NTPP, dotations).**  
   SIEL circular 9781 of 21 August 2026 lists the transfer dates:
   - 30 September in ordinary and specialised fondamental, and in specialised secondaire;
   - 1 October in ordinary secondaire;
   - 15 January for every level, for the following year’s staffing.

   Source: https://gallilex.cfwb.be/sites/default/files/circulaires/2026-08/53281_0000.pdf

## Who counts for secondary staffing

The 2025-2026 ordinary secondary organisation circular (9566) states:

- Counts use pupils **régulièrement inscrits** on the reference date (Code de l’enseignement, article 1.7.1-9).
- For NTPP of a given school year, the population is pupils regularly enrolled on **15 January at 16:00 of the previous school year**. If 15 January is not a school working day, the reference moves to the next school working day, at the end of the first lesson.
- For operating grants, the count is 15 January of the **current** year.
- A **regular pupil** meets the admission conditions and attends effectively and regularly.
- A **pupil regularly enrolled** meets the admission conditions.
- A **free pupil** (*élève libre*) does not meet the admission conditions and is **not** counted for staffing or operating grants.

Source: https://gallilex.cfwb.be/sites/default/files/circulaires/2025-09/53066_0001.pdf (tome 1, chapter 6) and the 2025-08 edition of the same circular.

Older circular 1039 states the same regular / free distinction for 15 January and notes that, from the second stage of secondary education, more than 30 half-days of unjustified absence can make a pupil free. The 2025-2026 circular 9566 uses **20 half-days** for continued regular enrollment from the second stage, and **9½ days** of unreported unjustified absence for a minor. Those thresholds changed over time; the SIS does **not** compute them.

## Nursery and primary — 30 September

The 2026-2027 ordinary fondamental circular (9754) counts regularly enrolled pupils at the last lesson hour on **30 September**, per school or implantation with a separate count. A pupil counts only in the school and implantation where they are enrolled that day.

- Nursery pupils not yet of compulsory-school age (M1–M2) are regularly enrolled if they are at least 2 years 6 months on 30 September **and** have been present at least 8 half-days on 8 distinct days since the start of the year. A medical certificate does **not** count as presence.
- Pupils of compulsory-school age (M3) must attend regularly; unjustified absences must have been followed as the rules require.
- A pupil kept in M3 without a derogation cannot be counted.

Source: https://gallilex.cfwb.be/sites/default/files/circulaires/2026-06/53254_0000.pdf (part 4, populations scolaires).

The SIS stores level and implantation so a later report can group by them. It does **not** apply the 8-half-day rule: Chamilo attendance is course-sheet presence, not FWB half-days.

## Competitive pickup (*ramassage concurrentiel*)

Circular 9632 also requires some schools to declare pupils aged 6 to 18, in primary or secondary, living in the Flemish Region, and brought by a vehicle of 9 seats or more. Those pupils are excluded from the Cour des comptes count. The SIS has no residence or transport data, so this declaration is out of scope.

## What the SIS implements

- Default reference date: the most recent 15 January that has already occurred. The user can pick another date (30 September, 1 October, or any other day).
- A pupil is listed as enrolled on that date when `enrolled_at` is on or before the date and `left_at` is empty or on or after the date.
- Pupils with no enrollment date are listed separately and are **not** added to the enrolled total.
- Regular / free is a stored status, not a computed legal classification. Free pupils stay on the enrolled list (circular 9632 asks for regularly enrolled pupils) and are counted apart.
- Grouping by class (Chamilo `usergroup`), education level and implantation.
- A “never present” flag when the pupil has at least one Chamilo attendance sheet on or before the date and no present or late mark. Missing attendance data is not treated as never present. Medical justification is not stored, so the flag is a review aid, not an automatic exclusion.
- Attendance summaries reuse `c_attendance_sheet` / `c_attendance_calendar`. Late marks count as present. CSV export is provided. PDF is not: existing PDF helpers are tool-specific, not a cheap generic table export.

## Open questions

1. Should the official default date stay 15 January, or should fondamental default to 30 September and ordinary secondary to 1 October?
2. Should a free pupil be removed from the enrolled total, or only shown apart as now?
3. Who records regular / free status, and from which SIEL field?
4. Should implantation be a first-class school site (FASE implantation number) rather than a free-text label on the pupil?
5. Should the report move 15 January to the next school working day when it falls on a weekend or holiday?
6. Can Chamilo attendance later be mapped to FWB half-days, including justified versus unjustified absence?

# FWB people identifiers

Research notes for the Belgium / Fédération Wallonie-Bruxelles pack. Only documented identifiers are stored. Nothing here invents a legal obligation.

## National register number (numéro national / NISS)

The identification number of the National Register has 11 digits: birth date `YYMMDD`, a 3-digit serial (even for women, odd for men), and a 2-digit control number. The control number is `97 − (n mod 97)`, or `97` when the remainder is 0. For people born on or after 1 January 2000, the 9-digit base is prefixed with `2` before the modulo 97 calculation.

BIS numbers (people not in the National Register) use the same 11-digit NISS shape. The month field may be increased by 20 or 40; the checksum still applies to the digits as issued.

Sources:
- Registre national, instruction T.I. 000, *Le numéro d’identification*: https://www.registrenational.fgov.be/sites/default/files/documents/fr/registre-national/instructions/liste-TI/TI000_Numero-identification.pdf
- Arrêté royal du 3 avril 1984 (Justel): https://www.ejustice.just.fgov.be/cgi_loi/change_lg.pl?cn=1984040333&la=N&language=nl&table_name=wet
- Arrêté royal du 8 février 1991 (BIS), BCSS: https://www.ksz-bcss.fgov.be/fr/page/arrete-royal-du-8-fevier-1991
- BCSS, format des NISS: https://www.ksz-bcss.fgov.be/fr/project/registre-national-registres-bcss

FWB school circular 9565 (21 August 2025) lists the national register number among the SIEL inscription data, and states it is required for Belgian pupils up to 18: https://gallilex.cfwb.be/sites/default/files/circulaires/2025-08/53065_0000.pdf

The SIS stores the number and, when the `be` pack is active, rejects a value that fails the checksum. It does not decide whether a given school must collect the number.

## CFWB / SIEL identifier

ETNIC’s SIEL web-service manual identifies a schoolable person by `ScolarisableId` / identifiant CFWB, by national register number, or by name + first name + birth date + sex. The SIS stores the CFWB identifier as an opaque string (`sis_person.cfwb_id`). The public manual does not document a checksum for that identifier, so none is applied.

Source:
- ETNIC, *Services Web SIEL — Manuel d’utilisation*: https://extra.etnic.be/fileadmin/Soa/ETNIC_Services_Web_SIEL_-_Manuel_d_utilisation_rev2.11.pdf

## What was not added

- School software “matricule” formats (for example a year plus a sequence) are product-specific, not a FWB identifier.
- FASE establishment numbers identify schools, not people.

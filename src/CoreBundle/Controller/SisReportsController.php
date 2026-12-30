<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Controller;

use Chamilo\CoreBundle\Helpers\CsvFormulaEscaper;
use Chamilo\CoreBundle\Sis\SisAccess;
use Chamilo\CoreBundle\Sis\SisAttendanceReport;
use Chamilo\CoreBundle\Sis\SisHeadcountReport;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * SIS reports: FWB-oriented headcount and attendance summaries.
 */
final class SisReportsController extends BaseController
{
    public function __construct(
        private readonly SisAccess $sisAccess,
        private readonly SisHeadcountReport $headcountReport,
        private readonly SisAttendanceReport $attendanceReport,
    ) {}

    #[Route('/sis-data/reports/headcount', name: 'sis_reports_headcount', methods: ['GET'])]
    public function headcount(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        return $this->json($this->headcountReport->build(
            $request->query->get('asOf'),
            $this->optionalInt($request->query->get('class')),
        ));
    }

    #[Route('/sis-data/reports/headcount.csv', name: 'sis_reports_headcount_csv', methods: ['GET'])]
    public function headcountCsv(Request $request): StreamedResponse
    {
        $this->sisAccess->denyUnlessManager();
        $report = $this->headcountReport->build(
            $request->query->get('asOf'),
            $this->optionalInt($request->query->get('class')),
        );
        session_write_close();

        $rows = [['Last name', 'First name', 'Student number', 'Classes', 'Level', 'Implantation', 'Pupil status', 'Enrolled at', 'Left at', 'Never present']];
        foreach ($report['enrolled'] as $row) {
            $rows[] = [
                $row['lastname'],
                $row['firstname'],
                $row['studentNumber'],
                implode(', ', $row['classes']),
                $row['educationLevel'],
                $row['implantation'],
                $row['pupilStatus'],
                $row['enrolledAt'],
                $row['leftAt'],
                $row['neverPresent'] ? 'yes' : 'no',
            ];
        }

        return $this->csv('sis-headcount-'.$report['asOf'].'.csv', $rows);
    }

    #[Route('/sis-data/reports/attendance', name: 'sis_reports_attendance', methods: ['GET'])]
    public function attendance(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        return $this->json($this->attendanceReport->build(
            $request->query->get('from'),
            $request->query->get('to'),
            $this->optionalInt($request->query->get('class')),
        ));
    }

    #[Route('/sis-data/reports/attendance.csv', name: 'sis_reports_attendance_csv', methods: ['GET'])]
    public function attendanceCsv(Request $request): StreamedResponse
    {
        $this->sisAccess->denyUnlessManager();
        $report = $this->attendanceReport->build(
            $request->query->get('from'),
            $request->query->get('to'),
            $this->optionalInt($request->query->get('class')),
        );
        session_write_close();

        $rows = [['Last name', 'First name', 'Student number', 'Classes', 'Present', 'Absent', 'Justified', 'Late', 'Sheets']];
        foreach ($report['students'] as $row) {
            $rows[] = [
                $row['lastname'],
                $row['firstname'],
                $row['studentNumber'],
                implode(', ', $row['classes']),
                $row['present'],
                $row['absent'],
                $row['justified'],
                $row['late'],
                $row['sheets'],
            ];
        }

        return $this->csv('sis-attendance-'.$report['from'].'-'.$report['to'].'.csv', $rows);
    }

    /**
     * @param list<list<mixed>> $rows
     */
    private function csv(string $filename, array $rows): StreamedResponse
    {
        $response = new StreamedResponse(static function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            if (!\is_resource($handle)) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($handle, CsvFormulaEscaper::escapeRow($row));
            }
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function optionalInt(mixed $value): ?int
    {
        $id = (int) $value;

        return $id > 0 ? $id : null;
    }
}

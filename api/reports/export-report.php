<?php
/**
 * Export Report to Excel (.xlsx)
 * 3 Distinct Templates: Residents, Blotter, Clearances.
 * Sheet 1: Data Report | Sheet 2: Graphical Analysis.
 */

require_once '../../vendor/autoload.php';
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/session.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend as ChartLegend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;

// Ensure user is logged in
requireLogin();
$currentUser = isset($_SESSION['first_name']) ? ($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) : 'Authorized Official';

// 1. Get Parameters
$type = $_GET['type'] ?? 'residents';
$reportTitle = $_GET['title'] ?? 'Barangay Report';
$search = $_GET['search'] ?? '';
$purok = $_GET['purok'] ?? $_GET['rpt_purok'] ?? '';
$status = $_GET['status'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$incident = $_GET['incident'] ?? $_GET['type_filter'] ?? $_GET['doc_type'] ?? '';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;
    $data = [];
    $chartData = [];

    // 2. Fetch Data based on filters
    switch ($type) {
        case 'residents':
            $sql = "SELECT resident_code, full_name, computed_age as age, sex, civil_status, purok, street_address, occupation, contact_number, resident_status FROM vw_resident_demographics WHERE 1=1";
            $params = [];
            if ($search) { $sql .= " AND (full_name LIKE ? OR resident_code LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
            if ($purok) { $sql .= " AND purok = ?"; $params[] = $purok; }
            if ($status) { $sql .= " AND resident_status = ?"; $params[] = $status; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Chart Data: Resident Status breakdown
            $cStmt = $conn->query("SELECT resident_status as label, COUNT(*) as value FROM residents GROUP BY resident_status");
            $chartData = $cStmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'blotter':
            $sql = "SELECT blotter_code, incident_date, complaint_type, complainant_name, respondent_name, incident_location, case_status, filed_by_name FROM vw_blotter_case_summary WHERE 1=1";
            $params = [];
            if ($search) { $sql .= " AND (complainant_name LIKE ? OR respondent_name LIKE ? OR blotter_code LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
            if ($incident) { $sql .= " AND complaint_type = ?"; $params[] = $incident; }
            if ($status) { $sql .= " AND case_status = ?"; $params[] = $status; }
            if ($from && $to) { $sql .= " AND incident_date BETWEEN ? AND ?"; $params[] = $from; $params[] = $to; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Chart Data: Case Status
            $cStmt = $conn->query("SELECT case_status as label, COUNT(*) as value FROM blotter_records GROUP BY case_status");
            $chartData = $cStmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'clearance':
            $sql = "SELECT control_number, date_issued, requestor_name, resident_code, requestor_purok as purok, document_type, purpose, fee_amount, clearance_status FROM vw_clearance_issuance_report WHERE 1=1";
            $params = [];
            if ($search) { $sql .= " AND (requestor_name LIKE ? OR control_number LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
            if ($incident) { $sql .= " AND document_type = ?"; $params[] = $incident; }
            if ($from && $to) { $sql .= " AND date_issued BETWEEN ? AND ?"; $params[] = $from; $params[] = $to; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Chart Data: Document Type
            $cStmt = $conn->query("SELECT document_type as label, COUNT(*) as value FROM clearances GROUP BY document_type");
            $chartData = $cStmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'emergency':
        case 'curfew':
            $tbl = ($type === 'curfew') ? 'curfew_records' : 'emergency_records';
            $dateCol = ($type === 'curfew') ? 'apprehension_datetime' : 'incident_datetime';
            
            $sql = "SELECT * FROM $tbl WHERE 1=1";
            $params = [];
            if ($from && $to) { $sql .= " AND DATE($dateCol) BETWEEN ? AND ?"; $params[] = $from; $params[] = $to; }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $cLabel = ($type === 'curfew') ? 'guardian_notified' : 'incident_type';
            $cStmt = $conn->query("SELECT $cLabel as label, COUNT(*) as value FROM $tbl GROUP BY $cLabel");
            $chartData = $cStmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        default:
            die("Invalid report type");
    }

    // 3. Create Spreadsheet
    $spreadsheet = new Spreadsheet();
    
    // --- SHEET 1: DATA REPORT ---
    $sheet1 = $spreadsheet->getActiveSheet();
    $sheet1->setTitle('Data Report');

    // Logo & Header
    $logoPath = '../../city-hall.png';
    if (file_exists($logoPath)) {
        $drawing = new Drawing();
        $drawing->setName('Logo');
        $drawing->setPath($logoPath);
        $drawing->setHeight(60);
        $drawing->setCoordinates('A1');
        $drawing->setWorksheet($sheet1);
    }

    $sheet1->setCellValue('C1', 'BarangayHub – Information & Services Management System');
    $sheet1->getStyle('C1')->getFont()->setBold(true)->setSize(16);
    $sheet1->setCellValue('C2', 'Victory Village North, Legazpi City, Philippines');
    $sheet1->setCellValue('C3', strtoupper($reportTitle));
    $sheet1->getStyle('C3')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1E4BA0');
    $sheet1->setCellValue('C4', 'Generated By: ' . $currentUser . ' | Date: ' . date('F d, Y h:i A'));

    // Table
    $startRow = 7;
    if (!empty($data)) {
        $headers = array_keys($data[0]);
        $col = 'A';
        foreach ($headers as $header) {
            $sheet1->setCellValue($col . $startRow, ucwords(str_replace('_', ' ', $header)));
            $sheet1->getStyle($col . $startRow)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet1->getStyle($col . $startRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E4BA0');
            $col++;
        }

        $currentRow = $startRow + 1;
        foreach ($data as $row) {
            $col = 'A';
            foreach ($row as $value) {
                $sheet1->setCellValue($col . $currentRow, $value);
                $col++;
            }
            $currentRow++;
        }
        
        // Auto-size columns
        foreach (range('A', $sheet1->getHighestColumn()) as $c) {
            $sheet1->getColumnDimension($c)->setAutoSize(true);
        }
        
        $tableEndRow = $currentRow;
    } else {
        $sheet1->setCellValue('A7', 'No records found for the selected filters.');
        $tableEndRow = 8;
    }

    // Signature Section on Sheet 1
    $sigRow = $tableEndRow + 3;
    $sheet1->setCellValue('A' . $sigRow, 'Prepared By:');
    $sheet1->setCellValue('A' . ($sigRow + 2), strtoupper($currentUser));
    $sheet1->getStyle('A' . ($sigRow + 2))->getFont()->setBold(true)->setUnderline(true);
    $sheet1->setCellValue('A' . ($sigRow + 3), 'System Administrator / Authorized Staff');

    $sheet1->setCellValue('E' . $sigRow, 'Approved By:');
    $sheet1->setCellValue('E' . ($sigRow + 2), '__________________________');
    $sheet1->setCellValue('E' . ($sigRow + 3), 'Barangay Captain / Secretary');

    // --- SHEET 2: GRAPHICAL ANALYSIS ---
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('Graphical Analysis');

    if (!empty($chartData)) {
        // 1. Write Chart Data (Source)
        $sheet2->setCellValue('A1', 'Category');
        $sheet2->setCellValue('B1', 'Count');
        $sheet2->getStyle('A1:B1')->getFont()->setBold(true);
        $i = 2;
        foreach ($chartData as $cd) {
            $sheet2->setCellValue('A' . $i, $cd['label']);
            $sheet2->setCellValue('B' . $i, $cd['value']);
            $i++;
        }

        // 2. Build Chart
        $dataSeriesLabels = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Graphical Analysis'!$B$1", null, 1)];
        $xAxisTickValues = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Graphical Analysis'!$A$2:$A$" . ($i-1), null, $i-1)];
        $dataSeriesValues = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "'Graphical Analysis'!$B$2:$B$" . ($i-1), null, $i-1)];

        $series = new DataSeries(
            DataSeries::TYPE_PIECHART,
            null,
            range(0, count($dataSeriesValues) - 1),
            $dataSeriesLabels,
            $xAxisTickValues,
            $dataSeriesValues
        );

        $layout = new Layout();
        $layout->setShowVal(true);
        $layout->setShowPercent(true);

        $plotArea = new PlotArea($layout, [$series]);
        $legend = new ChartLegend(ChartLegend::POSITION_RIGHT, null, false);
        $title = new Title($reportTitle . ' - Analytics Distribution');

        $chart = new Chart('analytics_chart', $title, $legend, $plotArea);
        $chart->setTopLeftCell('D2');
        $chart->setBottomRightCell('L20');
        $sheet2->addChart($chart);
    } else {
        $sheet2->setCellValue('A1', 'Not enough data to generate analytics.');
    }

    // 4. Output
    $filename = "BISMS_Report_" . str_replace(' ', '_', $reportTitle) . "_" . date('Ymd_His') . ".xlsx";
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->setIncludeCharts(true);
    $writer->save('php://output');
    exit;

} catch (Exception $e) {
    // FALLBACK TO CSV
    $filename = "BISMS_Fallback_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        foreach ($data as $row) fputcsv($output, $row);
    } else {
        fputcsv($output, ['Error: ' . $e->getMessage()]);
    }
    fclose($output);
    exit;
}

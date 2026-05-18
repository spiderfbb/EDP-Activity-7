<?php
ob_start();
/**
 * Professional Excel Export (XLSX) using PhpSpreadsheet
 * Features: Branded Header, Logo, Signature, and Data Analytics (Chart)
 */

require_once '../../vendor/autoload.php';
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/session.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;

// 1. Authentication
requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    $pdo = $db->conn;

    // Get current user for signature
    $user_id = $_SESSION['user_id'];
    $stmtUser = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM users WHERE user_id = ?");
    $stmtUser->execute([$user_id]);
    $current_user = $stmtUser->fetch(PDO::FETCH_ASSOC)['full_name'] ?? 'Authorized Official';

    // 2. Parameters
    $type = $_GET['type'] ?? 'residents';
    $search = $_GET['search'] ?? '';
    $purok = $_GET['purok'] ?? '';
    $status = $_GET['status'] ?? '';
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    $incident = $_GET['incident'] ?? $_GET['type_filter'] ?? $_GET['doc_type'] ?? '';

    // 3. Define Query & Configuration
    $config = [
        'residents' => [
            'title' => 'RESIDENT DEMOGRAPHICS REPORT',
            'headers' => ['Resident Code', 'Full Name', 'Age', 'Sex', 'Civil Status', 'Purok', 'Street Address', 'Occupation', 'Contact', 'Status'],
            'sql' => "SELECT resident_code, full_name, computed_age, sex, civil_status, purok, street_address, occupation, contact_number, resident_status FROM vw_resident_demographics WHERE 1=1",
            'chart_title' => 'Resident Distribution by Purok',
            'analytics_sql' => "SELECT purok as label, COUNT(*) as value FROM vw_resident_demographics GROUP BY purok"
        ],
        'blotter' => [
            'title' => 'Blotter Summary Report',
            'headers' => ['Code', 'Type', 'Complainant', 'Person Reported', 'Date/Time', 'Location', 'Status'],
            'sql' => "SELECT blotter_code as Code, complaint_type as Type, complainant_name as Complainant, respondent_name as `Person Reported`, DATE_FORMAT(incident_datetime, '%Y-%m-%d %h:%i %p') as `Date/Time`, incident_location as Location, case_status as Status FROM blotter_records WHERE 1=1",
            'filters' => ['from' => 'incident_datetime', 'to' => 'incident_datetime', 'incident' => 'complaint_type'],
            'chart_title' => 'Incidents by Type',
            'analytics_sql' => "SELECT complaint_type as label, COUNT(*) as value FROM blotter_records GROUP BY complaint_type"
        ],
        'clearance' => [
            'title' => 'CLEARANCE & CERTIFICATE ISSUANCE REPORT',
            'headers' => ['Control #', 'Date', 'Requestor', 'Res. Code', 'Purok', 'Type', 'Purpose', 'Fee', 'Status'],
            'sql' => "SELECT control_number, date_issued, requestor_name, resident_code, requestor_purok, document_type, purpose, fee_amount, clearance_status FROM vw_clearance_issuance_report WHERE 1=1",
            'chart_title' => 'Issuance by Document Type',
            'analytics_sql' => "SELECT document_type as label, COUNT(*) as value FROM vw_clearance_issuance_report GROUP BY document_type"
        ],
        'emergency' => [
            'title' => 'EMERGENCY INCIDENT REPORT',
            'headers' => ['ID', 'Code', 'Type', 'Date/Time', 'Location', 'Description', 'Responders', 'Status'],
            'sql' => "SELECT emergency_id, incident_code, incident_type, incident_datetime, location, description, responders, incident_status FROM emergency_records WHERE 1=1",
            'chart_title' => 'Emergency Records by Type',
            'analytics_sql' => "SELECT incident_type as label, COUNT(*) as value FROM emergency_records GROUP BY incident_type"
        ],
        'curfew' => [
            'title' => 'CURFEW VIOLATIONS REPORT',
            'headers' => ['Record #', 'Violator', 'Age', 'Date/Time', 'Location', 'Action Taken', 'Guardian Notified'],
            'sql' => "SELECT record_code, violator_name, violator_age, apprehension_datetime, location, action_taken, guardian_notified FROM curfew_records WHERE 1=1",
            'chart_title' => 'Curfew Violations Distribution',
            'analytics_sql' => "SELECT location as label, COUNT(*) as value FROM curfew_records GROUP BY location"
        ]
    ];

    $cfg = $config[$type] ?? $config['residents'];
    $sql = $cfg['sql'];
    $params = [];

    // Apply filters (simplified for demo, should match your logic)
    if ($search && ($type === 'residents')) { $sql .= " AND (full_name LIKE ? OR resident_code LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($purok) { $sql .= " AND purok = ?"; $params[] = $purok; }
    if ($status && $type === 'residents') { $sql .= " AND resident_status = ?"; $params[] = $status; }
    if ($from && $to) { 
        $dateCol = 'incident_datetime';
        if ($type === 'blotter') $dateCol = 'incident_datetime';
        if ($type === 'clearance') $dateCol = 'date_issued';
        if ($type === 'curfew') $dateCol = 'apprehension_datetime';
        
        $sql .= " AND $dateCol BETWEEN ? AND ?"; $params[] = $from; $params[] = $to; 
    }

    // 4. Initialize Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Data Report');

    // --- HEADER SECTION ---
    // Logo
    if (file_exists('../../city-hall.png')) {
        $drawing = new Drawing();
        $drawing->setName('Logo');
        $drawing->setPath('../../city-hall.png');
        $drawing->setHeight(60);
        $drawing->setCoordinates('A1');
        $drawing->setOffsetX(10);
        $drawing->setOffsetY(10);
        $drawing->setWorksheet($sheet);
    }

    // Company/Branding
    $sheet->mergeCells('B1:J1');
    $sheet->setCellValue('B1', 'REPUBLIC OF THE PHILIPPINES');
    $sheet->mergeCells('B2:J2');
    $sheet->setCellValue('B2', 'VICTORY VILLAGE NORTH, LEGAZPI CITY');
    $sheet->mergeCells('B3:J3');
    $sheet->setCellValue('B3', 'BARANGAY INFORMATION & SERVICES MANAGEMENT SYSTEM');
    
    $sheet->getStyle('B1:B3')->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('B1:B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Report Title
    $sheet->mergeCells('A5:J5');
    $sheet->setCellValue('A5', $cfg['title']);
    $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('2563EB'));
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Date Generated
    $sheet->setCellValue('A6', 'Date Generated: ' . date('F d, Y h:i A'));
    $sheet->mergeCells('A6:J6');
    $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // --- DATA SECTION ---
    $row = 8;
    $startCol = 'A';
    foreach ($cfg['headers'] as $i => $header) {
        $col = chr(ord($startCol) + $i);
        $sheet->setCellValue($col . $row, $header);
        $sheet->getStyle($col . $row)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($col . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E293B');
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $dataRow = $row + 1;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($data as $record) {
        $col = ord($startCol);
        foreach ($record as $val) {
            $sheet->setCellValue(chr($col) . $dataRow, $val);
            $col++;
        }
        $dataRow++;
    }

    // Border for data table
    $lastCol = chr(ord($startCol) + count($cfg['headers']) - 1);
    $styleArray = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => 'E2E8F0'],
            ],
        ],
    ];
    $sheet->getStyle('A8:' . $lastCol . ($dataRow - 1))->applyFromArray($styleArray);

    // --- SIGNATURE SECTION ---
    $sigRow = $dataRow + 3;
    $sheet->setCellValue('A' . $sigRow, 'Prepared By:');
    $sheet->setCellValue('A' . ($sigRow + 2), strtoupper($current_user));
    $sheet->getStyle('A' . ($sigRow + 2))->getFont()->setBold(true)->setUnderline(true);
    $sheet->setCellValue('A' . ($sigRow + 3), 'Barangay Staff / System User');

    // 5. SHEET 2: ANALYTICS & GRAPH
    $spreadsheet->createSheet();
    $spreadsheet->setActiveSheetIndex(1);
    $analyticsSheet = $spreadsheet->getActiveSheet();
    $analyticsSheet->setTitle('Analytics');

    $stmtAnly = $pdo->prepare($cfg['analytics_sql']);
    $stmtAnly->execute();
    $analyticsData = $stmtAnly->fetchAll(PDO::FETCH_ASSOC);

    $aRow = 3;
    $analyticsSheet->setCellValue('N2', 'Category');
    $analyticsSheet->setCellValue('O2', 'Count');
    $analyticsSheet->getStyle('N2:O2')->getFont()->setBold(true);
    
    foreach ($analyticsData as $ad) {
        $analyticsSheet->setCellValue('N' . $aRow, $ad['label']);
        $analyticsSheet->setCellValue('O' . $aRow, $ad['value']);
        $aRow++;
    }

    // --- CHART GENERATION ---
    if (count($analyticsData) > 0) {
        $dataCount = count($analyticsData);
        $labels = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Analytics!$N$3:$N$' . ($aRow - 1), null, $dataCount)];
        $values = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, 'Analytics!$O$3:$O$' . ($aRow - 1), null, $dataCount)];
        
        // Give the series a proper name
        $seriesTitle = [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Analytics!$O$2', null, 1)];

        $series = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_STANDARD,
            range(0, count($values) - 1),
            $seriesTitle, 
            $labels,
            $values
        );
        $series->setPlotDirection(DataSeries::DIRECTION_COL);

        $plotArea = new PlotArea(null, [$series]);
        $legend = new Legend(Legend::POSITION_RIGHT, null, false);
        $title = new Title($cfg['chart_title']);

        $chart = new Chart('chart1', $title, $legend, $plotArea);

        $chart->setTopLeftPosition('B2');
        $chart->setBottomRightPosition('L25');
        $analyticsSheet->addChart($chart);
        $analyticsSheet->setShowGridlines(false);
    }

    // 6. Output
    $filename = str_replace(' ', '_', $cfg['title']) . "_" . date('Y-m-d') . ".xlsx";
    
    // Clear any previous output to prevent corruption
    if (ob_get_length()) ob_end_clean();
    
    // 6. Output - Save to temp file first to isolate output issues
    $filename = str_replace(' ', '_', $cfg['title']) . "_" . date('Y-m-d') . ".xlsx";
    $tempFile = tempnam(sys_get_temp_dir(), 'xls');
    
    $writer = new Xlsx($spreadsheet);
    $writer->setIncludeCharts(true); 
    $writer->save($tempFile);

    // Clear buffer completely
    if (ob_get_length()) ob_end_clean();
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Content-Length: ' . filesize($tempFile));
    header('Pragma: public');

    readfile($tempFile);
    unlink($tempFile); // Delete temp file
    exit;

} catch (Exception $e) {
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

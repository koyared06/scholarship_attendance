<?php
require_once '../includes/session.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

checkAdminAccess();

// Create new spreadsheet
$spreadsheet = new Spreadsheet();

// Rename first sheet to "Student Data"
$dataSheet = $spreadsheet->getActiveSheet();
$dataSheet->setTitle('Student Data');

// Set headers
$headers = [
    'A1' => 'Student ID',
    'B1' => 'First Name',
    'C1' => 'Middle Name',
    'D1' => 'Last Name',
    'E1' => 'Date of Birth',
    'F1' => 'Course',
    'G1' => 'Year Level',
    'H1' => 'Email',
    'I1' => 'Department'
];

// Set header style
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4A90E2']
    ]
];

// Apply headers and styles
foreach ($headers as $cell => $value) {
    $dataSheet->setCellValue($cell, $value);
    $dataSheet->getStyle($cell)->applyFromArray($headerStyle);
}

// Add sample data
$sampleData = [
    ['2023-0001', 'John', 'Middle', 'Doe', '2000-01-01', 'BSIT', '1st Year', 'john.doe@email.com', ''],
    ['2023-0002', 'Jane', 'Middle', 'Smith', '2000-02-02', 'BSCS', '2nd Year', 'jane.smith@email.com', 'Library']
];

// Add sample data with different color
$sampleRowStyle = [
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E8F5E9']
    ]
];

foreach ($sampleData as $index => $row) {
    $rowNum = $index + 2;
    $dataSheet->fromArray($row, null, "A{$rowNum}");
    $dataSheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray($sampleRowStyle);
}

// Auto-size columns in data sheet
foreach (range('A', 'I') as $column) {
    $dataSheet->getColumnDimension($column)->setAutoSize(true);
}

// Create Instructions sheet
$instructionSheet = $spreadsheet->createSheet();
$instructionSheet->setTitle('Instructions');

// Add instructions
$instructions = [
    ['Field', 'Format', 'Example', 'Notes'],
    ['Student ID', 'Text', '2023-0001', 'Required. Use your institution\'s ID format'],
    ['First Name', 'Text', 'John', 'Required'],
    ['Middle Name', 'Text', 'Middle', 'Optional'],
    ['Last Name', 'Text', 'Doe', 'Required'],
    ['Date of Birth', 'YYYY-MM-DD', '2000-01-01', 'Optional. Must be in this exact format'],
    ['Course', 'Text', 'BSIT', 'Required. Use official course codes'],
    ['Year Level', 'Text', '1st Year', 'Required. Use format: 1st Year, 2nd Year, etc.'],
    ['Email', 'Text', 'student@email.com', 'Optional. Must be a valid email address'],
    ['Department', 'Text', 'Library', 'Optional. Leave blank if not duty on library']
];

// Set instruction sheet styles
$instructionSheet->getStyle('A1:D1')->applyFromArray([
    'font' => ['bold' => true],
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4A90E2']
    ],
    'font' => ['color' => ['rgb' => 'FFFFFF']]
]);

// Add instructions data
$instructionSheet->fromArray($instructions, null, 'A1');

// Auto-size columns in instruction sheet
foreach (range('A', 'D') as $column) {
    $instructionSheet->getColumnDimension($column)->setAutoSize(true);
}

// Activate the Student Data sheet
$spreadsheet->setActiveSheetIndex(0);

// Set content type
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="student_upload_template.xlsx"');
header('Cache-Control: max-age=0');

// Save file
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;

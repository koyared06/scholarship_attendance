<?php
require_once '../includes/session.php';
require_once '../includes/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

checkAdminAccess();
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_FILES['studentFile']) || $_FILES['studentFile']['error'] !== UPLOAD_ERR_OK) {
    $error = isset($_FILES['studentFile']) ? upload_error_message($_FILES['studentFile']['error']) : 'No file uploaded';
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$file = $_FILES['studentFile'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
    echo json_encode(['success' => false, 'message' => 'Please upload an Excel (.xlsx, .xls) or CSV file']);
    exit;
}

try {
    $spreadsheet = IOFactory::load($file['tmp_name']);
    
    // Try to get the "Student Data" sheet first
    $worksheet = null;
    foreach ($spreadsheet->getAllSheets() as $sheet) {
        if ($sheet->getTitle() === 'Student Data') {
            $worksheet = $sheet;
            break;
        }
    }
    
    // If "Student Data" sheet not found, use active sheet as fallback
    if (!$worksheet) {
        $worksheet = $spreadsheet->getActiveSheet();
    }
    
    $rows = $worksheet->toArray();
    
    // Validate header row
    $expectedHeaders = ['Student ID', 'First Name', 'Middle Name', 'Last Name', 'Date of Birth', 'Course', 'Year Level', 'Email', 'Department'];
    $headers = array_map('trim', $rows[0]);
    
    if ($headers !== $expectedHeaders) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid file format. Please use the template provided.'
        ]);
        exit;
    }
    
    // Remove header row
    array_shift($rows);
    
    $inserted = 0;
    $duplicates = 0;
    $errors = 0;
    $errorMessages = [];

    foreach ($rows as $index => $row) {
        // Skip empty rows
        if (empty(array_filter($row))) {
            continue;
        }

        $student_id = trim($row[0]);
        $first_name = ucwords(strtolower(trim($row[1])));
        $middle_name = ucwords(strtolower(trim($row[2])));
        $last_name = ucwords(strtolower(trim($row[3])));
        $dob = trim($row[4]); // optional now
        $course = trim($row[5]);
        $year_level = trim($row[6]);
        $email = trim($row[7]);
        $department = trim($row[8]);

        // Validate required fields (DOB no longer required)
        if (empty($student_id) || empty($first_name) || empty($last_name)) {
            $errors++;
            $errorMessages[] = "Row " . ($index + 2) . ": Missing required fields (Student ID, First Name, Last Name)";
            continue;
        }

        // If DOB is provided, validate format
        $formatted_dob = null;
        if (!empty($dob)) {
            try {
                $dob_obj = new DateTime($dob);
                $formatted_dob = $dob_obj->format('Y-m-d');
            } catch (Exception $e) {
                $errors++;
                $errorMessages[] = "Row " . ($index + 2) . ": Invalid date format for DOB";
                continue;
            }
        }

        // Validate email
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors++;
            $errorMessages[] = "Row " . ($index + 2) . ": Invalid email format";
            continue;
        }

        // Generate password (Lastname + StudentID without dashes)
        $clean_student_id = str_replace('-', '', $student_id);
        $last_name_no_space = str_replace(' ', '', $last_name);
        $password = $last_name_no_space . $clean_student_id;
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (
                student_id, username, password, first_name, middle_name, last_name,
                dob, course, year_level, email, role, department
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'student', ?)");

            $stmt->execute([
                $student_id, $student_id, $hashed_password, $first_name, $middle_name,
                $last_name, $formatted_dob, $course, $year_level, $email, $department
            ]);
            $inserted++;
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) { // Duplicate entry
                $duplicates++;
            } else {
                $errors++;
                $errorMessages[] = "Row " . ($index + 2) . ": Database error - " . $e->getMessage();
            }
        }
    }

    $response = [
        'success' => true,
        'inserted' => $inserted,
        'duplicates' => $duplicates,
        'errors' => $errors
    ];

    if (!empty($errorMessages)) {
        $response['errorDetails'] = $errorMessages;
    }

    echo json_encode($response);
    exit;

} catch (Exception $e) {
    error_log("File Upload Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error processing file: ' . $e->getMessage()
    ]);
    exit;
}

function upload_error_message($code) {
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
            return "The uploaded file exceeds the upload_max_filesize directive in php.ini";
        case UPLOAD_ERR_FORM_SIZE:
            return "The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form";
        case UPLOAD_ERR_PARTIAL:
            return "The uploaded file was only partially uploaded";
        case UPLOAD_ERR_NO_FILE:
            return "No file was uploaded";
        case UPLOAD_ERR_NO_TMP_DIR:
            return "Missing a temporary folder";
        case UPLOAD_ERR_CANT_WRITE:
            return "Failed to write file to disk";
        case UPLOAD_ERR_EXTENSION:
            return "File upload stopped by extension";
        default:
            return "Unknown upload error";
    }
}
?>

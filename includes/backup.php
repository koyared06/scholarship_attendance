<?php
// Set timezone to Manila, Philippines
date_default_timezone_set('Asia/Manila');

// Database credentials
$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "attendance_db"; // Change to your actual database name

// Backup directory
$backupDir = "E:/xampp/htdocs/attendance/backups"; // Fixed path to avoid issues
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

// Backup file name
$date = date("Y-m-d_H-i-s");
$backupFile = "$backupDir/v2_attendance_backup_$date.sql";

// Run mysqldump command with --events to include database events
if ($dbPass === "") {
    $command = "E:/xampp/mysql/bin/mysqldump --events -u$dbUser $dbName > \"$backupFile\"";
} else {
    $command = "E:/xampp/mysql/bin/mysqldump --events -u$dbUser -p'$dbPass' $dbName > \"$backupFile\"";
}

// Execute the command and capture errors
exec($command . " 2>&1", $output, $returnVar);

// Check if backup was successful
if ($returnVar === 0) {
    echo "✅ Backup completed: $backupFile";
} else {
    echo "❌ Backup failed!";
    echo "<pre>";
    print_r($output); // Show error details
    echo "</pre>";
}

// Optional: Delete backups older than 7 days
$files = glob("$backupDir/*.sql");
foreach ($files as $file) {
    if (filemtime($file) < time() - (7 * 24 * 60 * 60)) {
        unlink($file);
    }
}
?>

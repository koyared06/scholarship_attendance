<?php
require_once '../includes/session.php';
require_once '../includes/config.php';

checkAdminAccess();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$student_id = $_POST['student_id'] ?? '';

if (empty($student_id)) {
    echo json_encode(['success' => false, 'message' => 'Student ID is required']);
    exit;
}

try {
    // First check if this is the last superadmin
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'superadmin'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT role FROM users WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] <= 1 && $user['role'] === 'superadmin') {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete the last superadmin account'
        ]);
        exit;
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // First delete attendance records
        $stmt = $pdo->prepare("DELETE FROM attendance_logs WHERE student_id = ?");
        $stmt->execute([$student_id]);
        
        // Then delete the user
        $stmt = $pdo->prepare("DELETE FROM users WHERE student_id = ?");
        $stmt->execute([$student_id]);
        
        // Commit the transaction
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    } catch (PDOException $deleteError) {
        // Rollback on error
        $pdo->rollBack();
        error_log("Error deleting user: " . $deleteError->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error deleting user: ' . $deleteError->getMessage()
        ]);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred: ' . $e->getMessage()
    ]);
}

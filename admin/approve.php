<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database
require_once(__DIR__ . '/../config/database.php');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header('Location: ../auth/login.php'); 
    exit; 
}

$success = false;
$error = '';

// Get loan ID
$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        // Start transaction
        $conn->begin_transaction();
        
        // Get loan details first
        $loan_stmt = $conn->prepare("
            SELECT l.*, u.firstname, u.lastname, u.email, lt.type_name
            FROM loans l 
            JOIN users u ON l.user_id = u.id
            JOIN loan_types lt ON l.loan_type_id = lt.id
            WHERE l.id = ?
        ");
        $loan_stmt->bind_param('i', $id);
        $loan_stmt->execute();
        $loan = $loan_stmt->get_result()->fetch_assoc();
        $loan_stmt->close();
        
        if (!$loan) {
            throw new Exception("Loan not found");
        }
        
        if ($loan['status'] !== 'Pending') {
            throw new Exception("This loan has already been processed");
        }
        
        // Update loan status to Approved
        $update_stmt = $conn->prepare("UPDATE loans SET status='Approved' WHERE id=?");
        $update_stmt->bind_param('i', $id);
        
        if (!$update_stmt->execute()) {
            throw new Exception("Failed to update loan status");
        }
        $update_stmt->close();
        
        // Create notification for the borrower
        $notif_msg = "Great news! Your loan application #" . $id . " for ₱" . number_format($loan['loan_amount'], 2) . 
                     " (" . $loan['type_name'] . ") has been APPROVED! You can now start making payments.";
        
        $notif_stmt = $conn->prepare("
            INSERT INTO notifications (user_id, message, type, is_read, created_at) 
            VALUES (?, ?, 'approval', 0, NOW())
        ");
        $notif_stmt->bind_param('is', $loan['user_id'], $notif_msg);
        
        if (!$notif_stmt->execute()) {
            // Don't fail the approval if notification fails
            error_log("Failed to create notification: " . $notif_stmt->error);
        }
        $notif_stmt->close();
        
        // Commit transaction
        $conn->commit();
        $success = true;
        
        // Log the approval (optional)
        error_log("Loan #$id approved by admin user_id: " . $_SESSION['user_id']);
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $error = $e->getMessage();
        error_log("Loan approval error: " . $error);
    }
}

// Redirect back to loans page
if ($success) {
    header('Location: loans.php?approved=' . $id);
} else {
    header('Location: loans.php?error=' . urlencode($error ?: 'Invalid loan ID'));
}
exit;
?>


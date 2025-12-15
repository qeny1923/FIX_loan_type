<?php
/**
 * Helper Functions for LoanShark System
 * All functions include error handling and return safe defaults
 */

// Get loan details with calculated fields
function getLoanDetails($conn, $loan_id = null, $user_id = null, $status = null, $order = 'l.applied_at DESC') {
    $where = [];
    $params = [];
    $types = '';
    
    if ($loan_id !== null) {
        $where[] = "l.id = ?";
        $params[] = $loan_id;
        $types .= 'i';
    }
    
    if ($user_id !== null) {
        $where[] = "l.user_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }
    
    if ($status !== null) {
        $where[] = "l.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "
        SELECT 
            l.id,
            l.user_id,
            u.firstname,
            u.lastname,
            u.email,
            lt.type_name as loan_type,
            lt.interest_rate,
            lt.penalty_rate,
            l.loan_amount,
            l.tenor,
            ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
            ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
            ROUND(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
                2
            ) as remaining_balance,
            l.due_date,
            l.status,
            l.applied_at
        FROM loans l
        JOIN loan_types lt ON l.loan_type_id = lt.id
        JOIN users u ON l.user_id = u.id
        $whereClause
        ORDER BY $order
    ";
    
    try {
        if (count($params) > 0) {
            $stmt = $conn->prepare($sql);
            if (!$stmt) return false;
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            return $stmt->get_result();
        } else {
            return $conn->query($sql);
        }
    } catch (Exception $e) {
        error_log("getLoanDetails error: " . $e->getMessage());
        return false;
    }
}

// Get single loan details
function getSingleLoanDetails($conn, $loan_id, $user_id = null) {
    $result = getLoanDetails($conn, $loan_id, $user_id);
    return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
}

// Get admin statistics
function getAdminStatistics($conn) {
    $defaults = [
        'total_loans' => 0,
        'total_borrowers' => 0,
        'total_payable' => 0,
        'total_outstanding' => 0,
        'total_collected' => 0
    ];
    
    try {
        $sql = "
            SELECT 
                COUNT(DISTINCT l.id) as total_loans,
                COUNT(DISTINCT l.user_id) as total_borrowers,
                COALESCE(SUM(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))), 0) as total_payable,
                COALESCE(SUM(
                    (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                    COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)
                ), 0) as total_outstanding,
                COALESCE((SELECT SUM(amount) FROM payments), 0) as total_collected
            FROM loans l
            JOIN loan_types lt ON l.loan_type_id = lt.id
        ";
        
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
    } catch (Exception $e) {
        error_log("getAdminStatistics error: " . $e->getMessage());
    }
    
    return $defaults;
}

// Get borrower summary
function getBorrowerSummary($conn, $user_id) {
    $defaults = [
        'total_loans' => 0,
        'total_borrowed' => 0,
        'total_balance' => 0,
        'total_paid' => 0
    ];
    
    try {
        $sql = "
            SELECT 
                COUNT(l.id) as total_loans,
                COALESCE(SUM(l.loan_amount), 0) as total_borrowed,
                COALESCE(SUM(
                    (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                    COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)
                ), 0) as total_balance,
                COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id IN (SELECT id FROM loans WHERE user_id = ?)), 0) as total_paid
            FROM loans l
            JOIN loan_types lt ON l.loan_type_id = lt.id
            WHERE l.user_id = ?
        ";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ii', $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                return $result->fetch_assoc();
            }
        }
    } catch (Exception $e) {
        error_log("getBorrowerSummary error: " . $e->getMessage());
    }
    
    return $defaults;
}

// Get payment details
function getPaymentDetails($conn, $payment_id = null, $loan_id = null, $order = 'p.paid_at DESC') {
    $where = [];
    $params = [];
    $types = '';
    
    if ($payment_id !== null) {
        $where[] = "p.id = ?";
        $params[] = $payment_id;
        $types .= 'i';
    }
    
    if ($loan_id !== null) {
        $where[] = "p.loan_id = ?";
        $params[] = $loan_id;
        $types .= 'i';
    }
    
    $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "
        SELECT 
            p.*,
            p.amount as payment_amount,
            p.paid_at as payment_date,
            l.user_id,
            l.loan_amount,
            l.tenor,
            l.due_date,
            l.status,
            lt.type_name as loan_type,
            lt.interest_rate,
            lt.penalty_rate,
            u.firstname,
            u.lastname,
            u.email,
            ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
            ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
            ROUND(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
                2
            ) as remaining_balance
        FROM payments p
        JOIN loans l ON p.loan_id = l.id
        JOIN loan_types lt ON l.loan_type_id = lt.id
        JOIN users u ON l.user_id = u.id
        $whereClause
        ORDER BY $order
    ";
    
    try {
        if (count($params) > 0) {
            $stmt = $conn->prepare($sql);
            if (!$stmt) return false;
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            return $stmt->get_result();
        } else {
            return $conn->query($sql);
        }
    } catch (Exception $e) {
        error_log("getPaymentDetails error: " . $e->getMessage());
        return false;
    }
}

// Search loans
function searchLoans($conn, $search_term, $user_id = null) {
    $where = [];
    $params = [];
    $types = '';
    
    if ($user_id !== null) {
        $where[] = "l.user_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }
    
    $search_term = trim($search_term);
    if (ctype_digit($search_term)) {
        $where[] = "(l.id = ? OR u.firstname LIKE ? OR u.lastname LIKE ?)";
        $params[] = intval($search_term);
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $types .= 'iss';
    } else {
        $where[] = "(u.firstname LIKE ? OR u.lastname LIKE ? OR lt.type_name LIKE ?)";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $types .= 'sss';
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $where);
    
    $sql = "
        SELECT 
            l.id,
            l.user_id,
            u.firstname,
            u.lastname,
            u.email,
            lt.type_name as loan_type,
            lt.interest_rate,
            l.loan_amount,
            l.tenor,
            ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
            ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
            ROUND(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
                2
            ) as remaining_balance,
            l.due_date,
            l.status,
            l.applied_at
        FROM loans l
        JOIN loan_types lt ON l.loan_type_id = lt.id
        JOIN users u ON l.user_id = u.id
        $whereClause
        ORDER BY l.applied_at DESC
    ";
    
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result();
    } catch (Exception $e) {
        error_log("searchLoans error: " . $e->getMessage());
        return false;
    }
}
?>
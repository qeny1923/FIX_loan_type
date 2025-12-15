<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database
require_once(__DIR__ . '/../config/database.php');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'borrower') {
    header('Location: ../auth/login.php'); 
    exit;
}

$uid = $_SESSION['user_id'];

// Get borrower summary - inline query for reliability
$sql = "
    SELECT 
        COUNT(l.id) as total_loans,
        COALESCE(SUM(
            (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
            COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)
        ), 0) as total_balance
    FROM loans l
    JOIN loan_types lt ON l.loan_type_id = lt.id
    WHERE l.user_id = ?
";

$stmt = $conn->prepare($sql);
$cnt = 0;
$total = 0;

if ($stmt) {
    $stmt->bind_param('i', $uid);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $cnt = $row['total_loans'] ?? 0;
            $total = $row['total_balance'] ?? 0;
        }
    }
    $stmt->close();
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Welcome, <?= htmlspecialchars($_SESSION['firstname'] . ' ' . $_SESSION['lastname']) ?> 👋</h4>
  
  <div class="row mt-4">
    <div class="col-md-6 mb-3">
      <div class="card p-3" style="background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%); border-left: 4px solid #2E8B57;">
        <small class="text-muted">Total Loans</small>
        <h3 class="mb-0" style="color: #2E8B57;"><?= $cnt ?></h3>
      </div>
    </div>
    
    <div class="col-md-6 mb-3">
      <div class="card p-3" style="background: linear-gradient(135deg, #FFF9E6 0%, #FFF3CD 100%); border-left: 4px solid #FFC107;">
        <small class="text-muted">Total Balance</small>
        <h3 class="mb-0" style="color: #FF6F00;">₱<?= number_format($total, 2) ?></h3>
      </div>
    </div>
  </div>
  
  <div class="d-flex gap-2 mt-3">
    <a class="btn btn-ocean" href="apply_loan.php">Apply for Loan</a>
    <a class="btn btn-outline-ocean" href="my_loans.php">My Loans</a>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
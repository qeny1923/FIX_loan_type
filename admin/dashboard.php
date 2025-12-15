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

// Get statistics - inline queries for reliability
$stats = [
    'total_loans' => 0,
    'total_borrowers' => 0,
    'total_payable' => 0,
    'total_outstanding' => 0,
    'total_collected' => 0
];

// Query 1: Total loans and borrowers
$result1 = $conn->query("
    SELECT 
        COUNT(DISTINCT l.id) as total_loans,
        COUNT(DISTINCT l.user_id) as total_borrowers
    FROM loans l
");
if ($result1 && $result1->num_rows > 0) {
    $row = $result1->fetch_assoc();
    $stats['total_loans'] = $row['total_loans'] ?? 0;
    $stats['total_borrowers'] = $row['total_borrowers'] ?? 0;
}

// Query 2: Financial stats
$result2 = $conn->query("
    SELECT 
        COALESCE(SUM(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))), 0) as total_payable,
        COALESCE(SUM(
            (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
            COALESCE((SELECT SUM(amount) FROM payments p WHERE p.loan_id = l.id), 0)
        ), 0) as total_outstanding
    FROM loans l
    JOIN loan_types lt ON l.loan_type_id = lt.id
");
if ($result2 && $result2->num_rows > 0) {
    $row = $result2->fetch_assoc();
    $stats['total_payable'] = $row['total_payable'] ?? 0;
    $stats['total_outstanding'] = $row['total_outstanding'] ?? 0;
}

// Query 3: Total collected
$result3 = $conn->query("SELECT COALESCE(SUM(amount), 0) as total_collected FROM payments");
if ($result3 && $result3->num_rows > 0) {
    $row = $result3->fetch_assoc();
    $stats['total_collected'] = $row['total_collected'] ?? 0;
}

// Get status counts
$pending = 0;
$approved = 0;
$declined = 0;

$status_result = $conn->query("
    SELECT 
        SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status='Declined' THEN 1 ELSE 0 END) as declined
    FROM loans
");
if ($status_result && $status_result->num_rows > 0) {
    $row = $status_result->fetch_assoc();
    $pending = $row['pending'] ?? 0;
    $approved = $row['approved'] ?? 0;
    $declined = $row['declined'] ?? 0;
}

// Get loan type breakdown
$type_breakdown = $conn->query("
    SELECT 
        lt.type_name,
        COUNT(l.id) as count,
        SUM(l.loan_amount) as total_amount,
        SUM(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) as total_payable
    FROM loans l
    JOIN loan_types lt ON l.loan_type_id = lt.id
    GROUP BY lt.type_name
    ORDER BY count DESC
");

// Handle Excel Export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="LoanShark_Report_' . date('Y-m-d') . '.xls"');
    
    echo "<html><head><meta charset='utf-8'></head><body>";
    echo "<h2>LoanShark - KPI Report</h2>";
    echo "<p>Generated: " . date('F d, Y h:i A') . "</p><br>";
    
    echo "<h3>Summary Statistics</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Metric</th><th>Value</th></tr>";
    echo "<tr><td>Total Loans</td><td>" . $stats['total_loans'] . "</td></tr>";
    echo "<tr><td>Total Borrowers</td><td>" . $stats['total_borrowers'] . "</td></tr>";
    echo "<tr><td>Pending Loans</td><td>" . $pending . "</td></tr>";
    echo "<tr><td>Approved Loans</td><td>" . $approved . "</td></tr>";
    echo "<tr><td>Declined Loans</td><td>" . $declined . "</td></tr>";
    echo "<tr><td>Total Payable</td><td>₱" . number_format($stats['total_payable'], 2) . "</td></tr>";
    echo "<tr><td>Total Collected</td><td>₱" . number_format($stats['total_collected'], 2) . "</td></tr>";
    echo "<tr><td>Total Outstanding</td><td>₱" . number_format($stats['total_outstanding'], 2) . "</td></tr>";
    echo "</table></body></html>";
    exit;
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0">Admin Dashboard</h4>
  <div class="d-flex gap-2">
    <button class="btn btn-success" onclick="window.location.href='?export=excel'">📊 Export Excel</button>
    <button class="btn btn-outline-ocean" onclick="window.print()">🖨️ Print</button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card p-3 text-center">
      <h2 class="mb-1"><?= $stats['total_loans'] ?></h2>
      <small class="text-muted">Total Loans</small>
    </div>
  </div>
  
  <div class="col-md-3">
    <div class="card p-3 text-center">
      <h2 class="mb-1 text-warning"><?= $pending ?></h2>
      <small class="text-muted">Pending</small>
    </div>
  </div>
  
  <div class="col-md-3">
    <div class="card p-3 text-center">
      <h2 class="mb-1 text-danger">₱<?= number_format($stats['total_outstanding'], 0) ?></h2>
      <small class="text-muted">Outstanding</small>
    </div>
  </div>
  
  <div class="col-md-3">
    <div class="card p-3 text-center">
      <h2 class="mb-1 text-success">₱<?= number_format($stats['total_collected'], 0) ?></h2>
      <small class="text-muted">Collected</small>
    </div>
  </div>
</div>

<div class="card p-4 mb-4">
  <h5 class="mb-4" style="color: #2E8B57;">📊 Summary Statistics</h5>
  <table class="table table-bordered">
    <thead>
      <tr>
        <th style="width: 50%;">Metric</th>
        <th style="width: 50%;">Value</th>
      </tr>
    </thead>
    <tbody>
      <tr><td><strong>Total Loans</strong></td><td><?= $stats['total_loans'] ?></td></tr>
      <tr><td><strong>Total Borrowers</strong></td><td><?= $stats['total_borrowers'] ?></td></tr>
      <tr><td><strong>Pending Loans</strong></td><td class="text-warning"><?= $pending ?></td></tr>
      <tr><td><strong>Approved Loans</strong></td><td class="text-success"><?= $approved ?></td></tr>
      <tr><td><strong>Declined Loans</strong></td><td class="text-danger"><?= $declined ?></td></tr>
      <tr><td><strong>Total Payable</strong></td><td>₱<?= number_format($stats['total_payable'], 2) ?></td></tr>
      <tr><td><strong>Total Collected</strong></td><td class="text-success">₱<?= number_format($stats['total_collected'], 2) ?></td></tr>
      <tr><td><strong>Outstanding Balance</strong></td><td class="text-danger">₱<?= number_format($stats['total_outstanding'], 2) ?></td></tr>
      <tr style="background: #E3F2FD;">
        <td><strong>Collection Rate</strong></td>
        <td><strong>
          <?php 
          $rate = $stats['total_payable'] > 0 ? round(($stats['total_collected'] / $stats['total_payable']) * 100, 2) : 0;
          echo $rate;
          ?>%
        </strong></td>
      </tr>
    </tbody>
  </table>
</div>

<?php if ($type_breakdown && $type_breakdown->num_rows > 0): ?>
<div class="card p-4 mb-4">
  <h5 class="mb-4" style="color: #2E8B57;">📋 Loan Type Breakdown</h5>
  <table class="table table-bordered">
    <thead>
      <tr>
        <th>Loan Type</th>
        <th>Count</th>
        <th>Total Amount</th>
        <th>Total Payable</th>
      </tr>
    </thead>
    <tbody>
      <?php while($row = $type_breakdown->fetch_assoc()): ?>
      <tr>
        <td><strong><?= htmlspecialchars($row['type_name']) ?></strong></td>
        <td><?= $row['count'] ?></td>
        <td>₱<?= number_format($row['total_amount'] ?? 0, 2) ?></td>
        <td>₱<?= number_format($row['total_payable'] ?? 0, 2) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="card p-4">
  <div class="d-flex gap-2">
    <a class="btn btn-ocean" href="loans.php">Manage Loans</a>
    <a class="btn btn-outline-ocean" href="payments.php">View Payments</a>
    <a class="btn btn-outline-ocean" href="loan_types.php">Loan Types</a>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
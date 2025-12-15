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

// Get status messages
$success_msg = '';
$error_msg = '';

if (isset($_GET['approved'])) {
    $success_msg = "Loan #" . intval($_GET['approved']) . " has been approved successfully!";
}
if (isset($_GET['declined'])) {
    $success_msg = "Loan #" . intval($_GET['declined']) . " has been declined.";
}
if (isset($_GET['error'])) {
    $error_msg = htmlspecialchars($_GET['error']);
}

// Search functionality
$search = trim($_GET['q'] ?? '');
$where_conditions = [];
$params = [];
$types = '';

if ($search !== '') {
    if (ctype_digit($search)) {
        // Search by ID
        $where_conditions[] = "(l.id = ? OR u.firstname LIKE ? OR u.lastname LIKE ?)";
        $params[] = intval($search);
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= 'iss';
    } else {
        // Search by name or loan type
        $where_conditions[] = "(u.firstname LIKE ? OR u.lastname LIKE ? OR lt.type_name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= 'sss';
    }
}

$where_clause = count($where_conditions) > 0 ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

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
        l.status,
        l.applied_at
    FROM loans l
    JOIN loan_types lt ON l.loan_type_id = lt.id
    JOIN users u ON l.user_id = u.id
    $where_clause
    ORDER BY l.applied_at DESC
";

if (count($params) > 0) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query($sql);
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Loan Applications</h4>

  <?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <strong>✅ Success!</strong> <?= $success_msg ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($error_msg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <strong>❌ Error!</strong> <?= $error_msg ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <form class="row g-2 mb-3" method="GET">
    <div class="col-md-8">
      <input class="form-control" name="q" placeholder="Search by name, loan ID, or type"
             value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-2">
      <button class="btn btn-outline-ocean w-100">🔍 Search</button>
    </div>
    <div class="col-md-2">
      <a href="loans.php" class="btn btn-outline-ocean w-100">Clear</a>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>ID</th>
          <th>Borrower</th>
          <th>Type</th>
          <th>Amount</th>
          <th>Interest</th>
          <th>Term</th>
          <th>Monthly</th>
          <th>Remaining</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$res || $res->num_rows === 0): ?>
          <tr>
            <td colspan="10" class="text-center text-muted py-4">
              <?= $search ? "No loans found matching '$search'" : "No loans found" ?>
            </td>
          </tr>
        <?php else: ?>
          <?php while ($r = $res->fetch_assoc()): ?>
            <tr>
              <td><span class="badge bg-secondary">#<?= $r['id'] ?></span></td>
              <td>
                <strong><?= htmlspecialchars($r['firstname'] . ' ' . $r['lastname']) ?></strong><br>
                <small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
              </td>
              <td><?= htmlspecialchars($r['loan_type']) ?></td>
              <td>₱<?= number_format($r['loan_amount'], 2) ?></td>
              <td><?= $r['interest_rate'] ?>%</td>
              <td><?= $r['tenor'] ?> mo</td>
              <td>₱<?= number_format($r['monthly_payment'], 2) ?></td>
              <td>
                <strong class="<?= $r['remaining_balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                  ₱<?= number_format($r['remaining_balance'], 2) ?>
                </strong>
              </td>
              <td>
                <?php if ($r['status'] === 'Pending'): ?>
                  <span class="badge bg-warning">⏳ Pending</span>
                <?php elseif ($r['status'] === 'Approved'): ?>
                  <span class="badge bg-success">✅ Approved</span>
                <?php else: ?>
                  <span class="badge bg-danger">❌ Declined</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($r['status'] === 'Pending'): ?>
                  <div class="btn-group btn-group-sm">
                    <a class="btn btn-success" 
                       href="approve.php?id=<?= $r['id'] ?>"
                       onclick="return confirm('Approve loan #<?= $r['id'] ?> for <?= htmlspecialchars($r['firstname']) ?>?')">
                      ✓ Approve
                    </a>
                    <a class="btn btn-danger" 
                       href="decline.php?id=<?= $r['id'] ?>"
                       onclick="return confirm('Decline loan #<?= $r['id'] ?>?')">
                      ✗ Decline
                    </a>
                  </div>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    <button class="back-btn" onclick="window.location.href='dashboard.php'">← Go Back</button>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
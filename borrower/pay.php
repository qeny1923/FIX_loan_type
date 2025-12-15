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

$msg = '';
$err = '';
$loan_id = intval($_GET['loan_id'] ?? 0);

// Get loan details
$loan_query = "
    SELECT 
        l.*,
        lt.type_name as loan_type,
        lt.interest_rate,
        lt.penalty_rate,
        ROUND(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12)), 2) as total_payable,
        ROUND((l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) / l.tenor, 2) as monthly_payment,
        ROUND(
            (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
            COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
            2
        ) as remaining_balance
    FROM loans l
    JOIN loan_types lt ON l.loan_type_id = lt.id
    WHERE l.id = ? AND l.user_id = ?
";

$loan_stmt = $conn->prepare($loan_query);
$loan_stmt->bind_param('ii', $loan_id, $_SESSION['user_id']);
$loan_stmt->execute();
$loan = $loan_stmt->get_result()->fetch_assoc();
$loan_stmt->close();

if (!$loan || $loan['status'] !== 'Approved') { 
    header('Location: my_loans.php'); 
    exit; 
}

// Process payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $amount = floatval($_POST['amount'] ?? 0);
        $payment_mode = trim($_POST['payment_mode'] ?? '');
        
        // Validation
        if ($amount <= 0) {
            throw new Exception("Please enter a valid payment amount.");
        }
        
        if ($amount > $loan['remaining_balance']) {
            throw new Exception("Payment amount (₱" . number_format($amount, 2) . 
                              ") cannot exceed remaining balance (₱" . number_format($loan['remaining_balance'], 2) . ")");
        }
        
        if (empty($payment_mode)) {
            throw new Exception("Please select a payment mode.");
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        // Calculate penalty if payment is late
        $penalty = 0;
        $due_date = strtotime($loan['due_date']);
        $today = strtotime(date('Y-m-d'));
        
        if ($today > $due_date) {
            $days_late = floor(($today - $due_date) / 86400);
            $penalty = $loan['monthly_payment'] * ($loan['penalty_rate'] / 100) * $days_late;
            $amount += $penalty; // Add penalty to payment
        }
        
        // Determine payment month
        $payment_month = date('F Y', strtotime($loan['due_date']));
        
        // Insert payment
        $insert_stmt = $conn->prepare("
            INSERT INTO payments (loan_id, amount, payment_mode, payment_month, paid_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $insert_stmt->bind_param('idss', $loan_id, $amount, $payment_mode, $payment_month);
        
        if (!$insert_stmt->execute()) {
            throw new Exception("Failed to record payment: " . $insert_stmt->error);
        }
        $payment_id = $insert_stmt->insert_id;
        $insert_stmt->close();
        
        // Update next due date (add 1 month)
        $next_due = date('Y-m-d', strtotime('+1 month', strtotime($loan['due_date'])));
        $update_due = $conn->prepare("UPDATE loans SET due_date = ? WHERE id = ?");
        $update_due->bind_param('si', $next_due, $loan_id);
        $update_due->execute();
        $update_due->close();
        
        // Get updated remaining balance
        $balance_query = "
            SELECT ROUND(
                (l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) - 
                COALESCE((SELECT SUM(amount) FROM payments WHERE loan_id = l.id), 0), 
                2
            ) as new_balance
            FROM loans l
            JOIN loan_types lt ON l.loan_type_id = lt.id
            WHERE l.id = ?
        ";
        $balance_stmt = $conn->prepare($balance_query);
        $balance_stmt->bind_param('i', $loan_id);
        $balance_stmt->execute();
        $new_balance = $balance_stmt->get_result()->fetch_assoc()['new_balance'];
        $balance_stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        // Success message
        $msg = "Payment recorded successfully!<br>";
        $msg .= "<div style='background: #E8F5E9; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
        $msg .= "<strong>💰 Payment Details:</strong><br><br>";
        $msg .= "Payment ID: <strong>#" . $payment_id . "</strong><br>";
        $msg .= "Amount Paid: <strong>₱" . number_format($amount, 2) . "</strong><br>";
        if ($penalty > 0) {
            $msg .= "Late Penalty: <strong>₱" . number_format($penalty, 2) . "</strong><br>";
        }
        $msg .= "Payment Mode: <strong>" . htmlspecialchars($payment_mode) . "</strong><br>";
        $msg .= "New Balance: <strong>₱" . number_format($new_balance, 2) . "</strong><br>";
        $msg .= "Next Due Date: <strong>" . date('M d, Y', strtotime($next_due)) . "</strong>";
        $msg .= "</div>";
        
        if ($new_balance <= 0) {
            $msg .= "<div class='alert alert-success mt-3'>";
            $msg .= "<strong>🎉 Congratulations!</strong> This loan has been fully paid!";
            $msg .= "</div>";
        }
        
        // Refresh loan data
        $loan_stmt = $conn->prepare($loan_query);
        $loan_stmt->bind_param('ii', $loan_id, $_SESSION['user_id']);
        $loan_stmt->execute();
        $loan = $loan_stmt->get_result()->fetch_assoc();
        $loan_stmt->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        $err = $e->getMessage();
    }
}

// Get payment history
$payment_history = $conn->prepare("
    SELECT * FROM payments 
    WHERE loan_id = ? 
    ORDER BY paid_at DESC
");
$payment_history->bind_param('i', $loan_id);
$payment_history->execute();
$payments = $payment_history->get_result();
$payment_history->close();

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Pay Loan #<?= $loan_id ?> - <?= htmlspecialchars($loan['loan_type']) ?></h4>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
  <?php endif; ?>
  
  <?php if ($err): ?>
    <div class="alert alert-danger">
      <strong>❌ Error:</strong> <?= htmlspecialchars($err) ?>
    </div>
  <?php endif; ?>

  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card p-3" style="background: #FFF9E6; border-left: 4px solid #FFC107;">
        <small class="text-muted">Remaining Balance</small>
        <h4 class="mb-0" style="color: #FF6F00;">₱<?= number_format($loan['remaining_balance'], 2) ?></h4>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3" style="background: #E8F5E9; border-left: 4px solid #2E8B57;">
        <small class="text-muted">Monthly Payment</small>
        <h4 class="mb-0" style="color: #2E8B57;">₱<?= number_format($loan['monthly_payment'], 2) ?></h4>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3" style="background: #E3F2FD; border-left: 4px solid #2196F3;">
        <small class="text-muted">Due Date</small>
        <h4 class="mb-0" style="color: #1976D2;"><?= date('M d, Y', strtotime($loan['due_date'])) ?></h4>
        <?php
        $days_until_due = floor((strtotime($loan['due_date']) - time()) / 86400);
        if ($days_until_due < 0):
        ?>
          <small class="text-danger"><strong>⚠️ <?= abs($days_until_due) ?> days overdue</strong></small>
        <?php elseif ($days_until_due <= 7): ?>
          <small class="text-warning"><strong>⏰ <?= $days_until_due ?> days remaining</strong></small>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($loan['remaining_balance'] <= 0): ?>
    <div class="alert alert-success">
      <h5 class="mb-0">✓ Loan Fully Paid!</h5>
      <p class="mb-0 mt-2">This loan has been completely paid off. Thank you!</p>
    </div>
    <a href="my_loans.php" class="btn btn-ocean">← Back to My Loans</a>
  <?php else: ?>
    <form method="POST" onsubmit="return confirm('Confirm payment of ₱' + document.getElementById('amount').value + '?')">
      <div class="mb-3">
        <label>Amount to Pay (PHP) <span class="text-danger">*</span></label>
        <input 
          class="form-control form-control-lg" 
          name="amount" 
          id="amount"
          type="number" 
          step="0.01" 
          min="0.01" 
          max="<?= $loan['remaining_balance'] ?>"
          placeholder="Enter amount"
          required>
        <small class="text-muted">
          Recommended: ₱<?= number_format($loan['monthly_payment'], 2) ?> | 
          Maximum: ₱<?= number_format($loan['remaining_balance'], 2) ?>
        </small>
      </div>

      <div class="mb-3">
        <label>Mode of Payment <span class="text-danger">*</span></label>
        <select class="form-select" name="payment_mode" required>
          <option value="">Select Payment Method</option>
          <option value="GCash">GCash</option>
          <option value="Bank Transfer">Bank Transfer</option>
          <option value="PayMaya">PayMaya</option>
          <option value="Cash">Cash</option>
          <option value="Credit Card">Credit Card</option>
          <option value="Debit Card">Debit Card</option>
        </select>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-ocean">💰 Submit Payment</button>
        <button type="button" class="back-btn" onclick="window.location.href='my_loans.php'">← Back</button>
      </div>
    </form>
  <?php endif; ?>

  <h5 class="mt-5 mb-3">Payment History</h5>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>#</th>
          <th>Amount</th>
          <th>Mode</th>
          <th>Month</th>
          <th>Date</th>
          <th>Receipt</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$payments || $payments->num_rows === 0): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">No payments yet</td>
          </tr>
        <?php else: ?>
          <?php while ($p = $payments->fetch_assoc()): ?>
            <tr>
              <td><span class="badge bg-secondary">#<?= $p['id'] ?></span></td>
              <td><strong>₱<?= number_format($p['amount'], 2) ?></strong></td>
              <td><?= htmlspecialchars($p['payment_mode']) ?></td>
              <td><?= htmlspecialchars($p['payment_month']) ?></td>
              <td><?= date('M d, Y g:i A', strtotime($p['paid_at'])) ?></td>
              <td>
                <a href="print_receipt.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-ocean">
                  🖨️ Print
                </a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
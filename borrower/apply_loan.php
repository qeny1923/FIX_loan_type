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
$user_id = $_SESSION['user_id'];

// Get loan types that user DOESN'T have yet
$existing_types = $conn->query("
    SELECT loan_type_id 
    FROM loans 
    WHERE user_id = $user_id 
    AND status IN ('Pending', 'Approved')
");

$excluded_ids = [];
if ($existing_types) {
    while($row = $existing_types->fetch_assoc()) {
        $excluded_ids[] = $row['loan_type_id'];
    }
}

// Get the 3 specific loan types (Auto Loan 6%, Mortgage 8%, Personal Loan 10%)
// Only show types that the user doesn't already have pending/approved
if (count($excluded_ids) > 0) {
    $excluded_str = implode(',', $excluded_ids);
    $loan_types = $conn->query("
        SELECT * FROM loan_types 
        WHERE type_name IN ('Auto Loan', 'Mortgage', 'Personal Loan')
        AND id NOT IN ($excluded_str) 
        ORDER BY interest_rate ASC
    ");
} else {
    $loan_types = $conn->query("
        SELECT * FROM loan_types 
        WHERE type_name IN ('Auto Loan', 'Mortgage', 'Personal Loan')
        ORDER BY interest_rate ASC
    ");
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $loan_type_id = intval($_POST['loan_type_id'] ?? 0);
        $loan_amount = floatval($_POST['loan_amount'] ?? 0);
        $tenor = max(1, intval($_POST['tenor'] ?? 12));
        
        // Validation
        if ($loan_type_id <= 0) {
            throw new Exception("Please select a valid loan type.");
        }
        if ($loan_amount < 1000) {
            throw new Exception("Minimum loan amount is ₱1,000.");
        }
        if ($tenor < 1 || $tenor > 360) {
            throw new Exception("Loan term must be between 1 and 360 months.");
        }
        
        // Check if user already has this loan type
        $check = $conn->prepare("
            SELECT COUNT(*) as cnt 
            FROM loans 
            WHERE user_id = ? AND loan_type_id = ? AND status IN ('Pending', 'Approved')
        ");
        $check->bind_param('ii', $user_id, $loan_type_id);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc()['cnt'];
        $check->close();
        
        if ($exists > 0) {
            throw new Exception("You already have a pending or active loan of this type.");
        }
        
        // Get loan type details
        $lt_stmt = $conn->prepare("SELECT * FROM loan_types WHERE id = ?");
        $lt_stmt->bind_param('i', $loan_type_id);
        $lt_stmt->execute();
        $loan_type = $lt_stmt->get_result()->fetch_assoc();
        $lt_stmt->close();
        
        if (!$loan_type) {
            throw new Exception("Invalid loan type selected.");
        }
        
        // Calculate due date (1 month from now)
        $due_date = date('Y-m-d', strtotime('+1 month'));
        
        // Calculate loan details for display
        $interest_rate = $loan_type['interest_rate'];
        $total_interest = $loan_amount * ($interest_rate / 100) * ($tenor / 12);
        $total_payable = $loan_amount + $total_interest;
        $monthly_payment = $total_payable / $tenor;
        
        // Insert loan - FIXED: Only insert columns that exist in the table
        $stmt = $conn->prepare("
            INSERT INTO loans (user_id, loan_type_id, loan_amount, tenor, due_date, status, applied_at) 
            VALUES (?, ?, ?, ?, ?, 'Pending', NOW())
        ");
        
        $stmt->bind_param(
            'iidis', 
            $user_id, 
            $loan_type_id, 
            $loan_amount, 
            $tenor,
            $due_date
        );
        
        if ($stmt->execute()) {
            $loan_id = $stmt->insert_id;
            $stmt->close();
            
            // Create notification for borrower
            $notif_msg = "Your loan application #" . $loan_id . " for ₱" . number_format($loan_amount, 2) . 
                         " (" . $loan_type['type_name'] . ") has been submitted successfully and is pending approval.";
            
            $notif_stmt = $conn->prepare("
                INSERT INTO notifications (user_id, message, type, is_read, created_at) 
                VALUES (?, ?, 'approval', 0, NOW())
            ");
            $notif_stmt->bind_param('is', $user_id, $notif_msg);
            $notif_stmt->execute();
            $notif_stmt->close();
            
            $msg = "Loan application submitted successfully!<br>";
            $msg .= "<div style='background: #E8F5E9; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
            $msg .= "<strong>📋 Loan Details:</strong><br><br>";
            $msg .= "Loan ID: <strong>#" . $loan_id . "</strong><br>";
            $msg .= "Type: <strong>" . htmlspecialchars($loan_type['type_name']) . "</strong><br>";
            $msg .= "Amount: <strong>₱" . number_format($loan_amount, 2) . "</strong><br>";
            $msg .= "Interest Rate: <strong>" . $interest_rate . "%</strong><br>";
            $msg .= "Term: <strong>" . $tenor . " months</strong><br>";
            $msg .= "Total Interest: <strong>₱" . number_format($total_interest, 2) . "</strong><br>";
            $msg .= "Total Payable: <strong>₱" . number_format($total_payable, 2) . "</strong><br>";
            $msg .= "Monthly Payment: <strong>₱" . number_format($monthly_payment, 2) . "</strong><br>";
            $msg .= "First Payment Due: <strong>" . date('M d, Y', strtotime($due_date)) . "</strong>";
            $msg .= "</div>";
            $msg .= "<p class='text-muted'>Your application is now pending approval. You'll receive a notification once it's reviewed.</p>";
        } else {
            throw new Exception("Failed to submit application: " . $stmt->error);
        }
        
    } catch (Exception $e) {
        $err = $e->getMessage();
        error_log("Loan application error: " . $e->getMessage());
    }
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Apply for Loan</h4>
  
  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
    <div class="d-flex gap-2">
      <a href="my_loans.php" class="btn btn-ocean">View My Loans</a>
      <a href="dashboard.php" class="btn btn-outline-ocean">Go to Dashboard</a>
    </div>
  <?php endif; ?>
  
  <?php if ($err): ?>
    <div class="alert alert-danger">
      <strong>❌ Error:</strong> <?= htmlspecialchars($err) ?>
    </div>
  <?php endif; ?>

  <?php if (!$msg): ?>
    <?php if (!$loan_types || $loan_types->num_rows === 0): ?>
      <div class="alert alert-warning">
        <strong>⚠️ No loan types available.</strong><br>
        You already have pending or active loans for all available types. 
        Please complete your existing loans before applying for new ones.
      </div>
      <a href="my_loans.php" class="btn btn-outline-ocean">View My Loans</a>
    <?php else: ?>
      <form method="POST" id="loanForm">
        <div class="mb-3">
          <label>Loan Type <span class="text-danger">*</span></label>
          <select name="loan_type_id" id="loanType" class="form-select" required>
            <option value="">Select Loan Type</option>
            <?php 
            $loan_types->data_seek(0);
            while ($lt = $loan_types->fetch_assoc()): 
            ?>
              <option 
                value="<?= $lt['id'] ?>" 
                data-rate="<?= $lt['interest_rate'] ?>"
                data-description="<?= htmlspecialchars($lt['description']) ?>">
                <?= htmlspecialchars($lt['type_name']) ?> - <?= $lt['interest_rate'] ?>% interest
              </option>
            <?php endwhile; ?>
          </select>
          <small class="text-muted" id="loanDescription"></small>
        </div>

        <div class="mb-3">
          <label>Loan Amount (PHP) <span class="text-danger">*</span></label>
          <input 
            class="form-control" 
            name="loan_amount" 
            id="loanAmount" 
            type="number" 
            step="0.01" 
            min="1000" 
            placeholder="e.g. 50000"
            required>
          <small class="text-muted">Minimum: ₱1,000</small>
        </div>

        <div class="mb-3">
          <label>Term (months) <span class="text-danger">*</span></label>
          <input 
            class="form-control" 
            name="tenor" 
            id="tenor" 
            type="number" 
            value="12" 
            min="1" 
            max="360" 
            placeholder="e.g. 12"
            required>
          <small class="text-muted">Choose between 1-360 months</small>
        </div>

        <!-- Loan Calculator Preview -->
        <div id="calculatorPreview" class="card p-3 mb-3" style="background: #E8F5E9; display: none;">
          <h6 class="text-ocean mb-3">📊 Loan Preview</h6>
          <div class="row">
            <div class="col-md-3">
              <small class="text-muted">Principal</small>
              <div class="fw-bold" id="previewPrincipal">₱0.00</div>
            </div>
            <div class="col-md-3">
              <small class="text-muted">Total Interest</small>
              <div class="fw-bold" id="previewInterest">₱0.00</div>
            </div>
            <div class="col-md-3">
              <small class="text-muted">Total Payable</small>
              <div class="fw-bold text-danger" id="previewTotal">₱0.00</div>
            </div>
            <div class="col-md-3">
              <small class="text-muted">Monthly Payment</small>
              <div class="fw-bold text-success" id="previewMonthly">₱0.00</div>
            </div>
          </div>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-ocean" type="submit">
            ✓ Submit Application
          </button>
          <button type="button" class="back-btn" onclick="window.location.href='dashboard.php'">
            ← Cancel
          </button>
        </div>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script>
// Real-time loan calculator
function calculateLoan() {
  const loanType = document.getElementById('loanType');
  const amountInput = document.getElementById('loanAmount');
  const tenorInput = document.getElementById('tenor');
  
  const amount = parseFloat(amountInput.value) || 0;
  const tenor = parseInt(tenorInput.value) || 12;
  const rate = parseFloat(loanType.options[loanType.selectedIndex]?.dataset.rate) || 0;
  
  if (amount > 0 && rate > 0 && tenor > 0) {
    const interest = amount * (rate / 100) * (tenor / 12);
    const total = amount + interest;
    const monthly = total / tenor;
    
    document.getElementById('previewPrincipal').textContent = '₱' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('previewInterest').textContent = '₱' + interest.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('previewTotal').textContent = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('previewMonthly').textContent = '₱' + monthly.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('calculatorPreview').style.display = 'block';
  } else {
    document.getElementById('calculatorPreview').style.display = 'none';
  }
}

// Show loan type description
document.getElementById('loanType')?.addEventListener('change', function() {
  const description = this.options[this.selectedIndex]?.dataset.description || '';
  document.getElementById('loanDescription').textContent = description;
  calculateLoan();
});

document.getElementById('loanAmount')?.addEventListener('input', calculateLoan);
document.getElementById('tenor')?.addEventListener('input', calculateLoan);

// Form validation
document.getElementById('loanForm')?.addEventListener('submit', function(e) {
  const amount = parseFloat(document.getElementById('loanAmount').value);
  const loanType = document.getElementById('loanType').value;
  
  if (!loanType) {
    e.preventDefault();
    alert('Please select a loan type');
    return false;
  }
  
  if (amount < 1000) {
    e.preventDefault();
    alert('Minimum loan amount is ₱1,000');
    return false;
  }
  
  return true;
});
</script>

<?php include('../includes/footer.php'); ?>
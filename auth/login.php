<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database
require_once(__DIR__ . '/../config/database.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, firstname, lastname, password, role FROM users WHERE email = ? LIMIT 1");
        
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Check password (plaintext comparison for now)
                if ($password === $user['password']) {
                    // Login successful
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['firstname'] = $user['firstname'];
                    $_SESSION['lastname'] = $user['lastname'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header('Location: ../admin/dashboard.php');
                    } else {
                        header('Location: ../borrower/dashboard.php');
                    }
                    exit;
                } else {
                    $error = 'Invalid email or password.';
                }
            } else {
                $error = 'Invalid email or password.';
            }
            $stmt->close();
        } else {
            $error = 'System error. Please try again.';
        }
    }
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="row justify-content-center mt-5">
  <div class="col-md-5">
    <div class="card p-4">
      <div class="text-center mb-4">
        <div style="font-size: 48px;">🔐</div>
        <h4 class="mt-2">Welcome Back!</h4>
        <p class="text-muted">Login to your LoanShark account</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger">
          <strong>❌ Error!</strong> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>
      
      <form method="POST">
        <div class="mb-3">
          <label>Email Address</label>
          <input class="form-control" name="email" type="email" placeholder="your-email@example.com" required autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        
        <div class="mb-3">
          <label>Password</label>
          <input class="form-control" name="password" type="password" placeholder="Enter your password" required>
        </div>
        
        <button class="btn btn-ocean w-100 btn-lg">Login →</button>
      </form>
      
      <div class="mt-4 text-center">
        <p class="text-muted">Don't have an account? <a href="register.php" class="text-ocean fw-bold">Create one</a></p>
      </div>
    </div>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
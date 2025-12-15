<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get session variables safely
$role = $_SESSION['role'] ?? null;
$firstname = $_SESSION['firstname'] ?? '';
$lastname = $_SESSION['lastname'] ?? '';
$name = trim($firstname . ' ' . $lastname);
$user_id = $_SESSION['user_id'] ?? null;

// Get unread notifications count - with error handling
$unread_count = 0;
if ($user_id && isset($conn) && $conn instanceof mysqli) {
    try {
        $notif_stmt = @$conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id=? AND is_read=0");
        if ($notif_stmt) {
            $notif_stmt->bind_param('i', $user_id);
            if ($notif_stmt->execute()) {
                $result = $notif_stmt->get_result();
                if ($result) {
                    $row = $result->fetch_assoc();
                    $unread_count = $row['count'] ?? 0;
                }
            }
            $notif_stmt->close();
        }
    } catch (Exception $e) {
        // Silently fail
        $unread_count = 0;
    }
}

// Get base URL
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$base_path = str_replace('/index.php', '', $_SERVER['PHP_SELF']);
$base_path = preg_replace('#/(admin|borrower|auth|includes|config)/.*$#', '', $base_path);
$base = $protocol . "://" . $host . $base_path;
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-ocean mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= $base ?>/">🦈 LoanShark</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navmenu">
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if(!$role): ?>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/auth/login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/auth/register.php">Register</a></li>
        <?php elseif($role==='borrower'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/borrower/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/borrower/my_loans.php">My Loans</a></li>
          <li class="nav-item">
            <a class="nav-link notif-bell" href="<?= $base ?>/borrower/notifications.php">
              🔔
              <?php if ($unread_count > 0): ?>
                <span class="notification-badge"><?= $unread_count ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item"><span class="nav-link">Hi, <?= htmlspecialchars($name) ?></span></li>
          <li class="nav-item">
            <a class="btn btn-sm btn-light text-ocean fw-bold ms-2" href="<?= $base ?>/auth/logout.php">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/loans.php">Loans</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/payments.php">Payments</a></li>
          <li class="nav-item"><span class="nav-link">Hi, <?= htmlspecialchars($name) ?></span></li>
          <li class="nav-item">
            <a class="btn btn-sm btn-light text-ocean fw-bold ms-2" href="<?= $base ?>/auth/logout.php">Logout</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container mt-4">
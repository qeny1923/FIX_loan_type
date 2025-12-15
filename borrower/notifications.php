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

// Mark all as read when page is viewed
$update_stmt = @$conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0");
if ($update_stmt) {
    $update_stmt->bind_param('i', $uid);
    $update_stmt->execute();
    $update_stmt->close();
}

// Get all notifications
$notifications = false;
$stmt = @$conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
if ($stmt) {
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $notifications = $stmt->get_result();
    $stmt->close();
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<style>
.notif-card {
  border-left: 4px solid #667eea;
  transition: all 0.3s;
  margin-bottom: 15px;
  background: white;
  padding: 20px;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.notif-card:hover {
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  transform: translateX(5px);
}
.notif-icon {
  font-size: 1.8rem;
  margin-right: 15px;
  float: left;
}
.notif-approval { 
  border-left-color: #28a745; 
  background: linear-gradient(135deg, #f0fff4 0%, #e8f5e9 100%);
}
.notif-payment { 
  border-left-color: #17a2b8; 
  background: linear-gradient(135deg, #e8f9fc 0%, #d4f1f4 100%);
}
.notif-reminder { 
  border-left-color: #ffc107; 
  background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
}
.notif-content {
  overflow: hidden;
}
.notif-message {
  font-size: 1rem;
  color: #333;
  margin-bottom: 8px;
  line-height: 1.5;
}
.notif-time {
  font-size: 0.85rem;
  color: #666;
}
.empty-state {
  text-align: center;
  padding: 60px 20px;
}
.empty-state-icon {
  font-size: 4rem;
  margin-bottom: 20px;
  opacity: 0.5;
}
</style>

<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">📬 Notifications</h4>
    <button class="btn btn-sm btn-outline-ocean" onclick="window.location.reload()">
      🔄 Refresh
    </button>
  </div>
  
  <?php if (!$notifications || $notifications->num_rows === 0): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📭</div>
      <h5 class="text-muted">No notifications yet</h5>
      <p class="text-muted">When you receive updates about your loans, they'll appear here.</p>
      <a href="dashboard.php" class="btn btn-ocean mt-3">Go to Dashboard</a>
    </div>
  <?php else: ?>
    <div class="mt-3">
      <?php while ($notif = $notifications->fetch_assoc()): 
        $icon_map = [
          'approval' => '✅',
          'payment' => '💰',
          'reminder' => '⏰',
          'default' => '📢'
        ];
        $icon = $icon_map[$notif['type']] ?? $icon_map['default'];
        $card_class = 'notif-' . $notif['type'];
      ?>
        <div class="notif-card <?= $card_class ?>">
          <div class="d-flex align-items-start">
            <span class="notif-icon"><?= $icon ?></span>
            <div class="notif-content flex-grow-1">
              <p class="notif-message"><?= htmlspecialchars($notif['message']) ?></p>
              <small class="notif-time">
                <?php
                $time_ago = time() - strtotime($notif['created_at']);
                if ($time_ago < 60) {
                    echo "Just now";
                } elseif ($time_ago < 3600) {
                    echo floor($time_ago / 60) . " minutes ago";
                } elseif ($time_ago < 86400) {
                    echo floor($time_ago / 3600) . " hours ago";
                } else {
                    echo date('M d, Y h:i A', strtotime($notif['created_at']));
                }
                ?>
              </small>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>
  
  <div class="mt-4">
    <button class="back-btn" onclick="window.location.href='dashboard.php'">← Back to Dashboard</button>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
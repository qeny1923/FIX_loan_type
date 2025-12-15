<?php 
// Include database before header/navbar
require_once(__DIR__ . '/config/database.php');
include('includes/header.php'); 
include('includes/navbar.php'); 
?>

<style>
.hero-section {
  background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);
  border-radius: 16px;
  padding: 60px 40px;
  text-align: center;
  box-shadow: 0 8px 30px rgba(46, 139, 87, 0.15);
  margin-bottom: 40px;
  animation: fadeInUp 0.8s ease;
}

.hero-section h1 {
  color: #2E8B57;
  font-size: 3.5rem;
  font-weight: 700;
  margin-bottom: 20px;
}

.hero-section .lead {
  color: #1a5c3a;
  font-size: 1.4rem;
  margin-bottom: 30px;
  font-weight: 500;
}

.hero-buttons {
  display: flex;
  gap: 15px;
  justify-content: center;
  flex-wrap: wrap;
}

.hero-btn {
  padding: 15px 40px;
  font-size: 1.1rem;
  border-radius: 10px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.3s ease;
  display: inline-block;
}

.hero-btn-primary {
  background: linear-gradient(135deg, #2E8B57 0%, #3da96e 100%);
  color: white;
  box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
}

.hero-btn-primary:hover {
  background: linear-gradient(135deg, #1a5c3a 0%, #2E8B57 100%);
  transform: translateY(-3px);
  color: white;
}

.hero-btn-secondary {
  background: white;
  color: #2E8B57;
  border: 3px solid #2E8B57;
}

.hero-btn-secondary:hover {
  background: #2E8B57;
  color: white;
  transform: translateY(-3px);
}

.features-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 30px;
  margin-top: 40px;
}

.feature-card {
  background: white;
  padding: 30px;
  border-radius: 16px;
  box-shadow: 0 4px 20px rgba(46, 139, 87, 0.1);
  border: 2px solid #E8F5E9;
  transition: all 0.3s ease;
  text-align: center;
}

.feature-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 8px 30px rgba(46, 139, 87, 0.2);
  border-color: #2E8B57;
}

.feature-icon {
  font-size: 3.5rem;
  margin-bottom: 20px;
}

.feature-card h3 {
  color: #2E8B57;
  font-size: 1.5rem;
  margin-bottom: 15px;
  font-weight: 700;
}

.feature-card p {
  color: #6c757d;
  line-height: 1.6;
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (max-width: 768px) {
  .hero-section {
    padding: 40px 20px;
  }
  
  .hero-section h1 {
    font-size: 2.5rem;
  }
  
  .hero-buttons {
    flex-direction: column;
  }
  
  .hero-btn {
    width: 100%;
  }
}
</style>

<div class="hero-section">
  <h1>🦈 LoanShark</h1>
  <p class="lead">Your trusted partner for fast and secure loan management</p>
  <p style="color: #1a5c3a; margin-bottom: 30px;">Apply for loans, track payments, and manage your finances all in one place</p>
  
  <div class="hero-buttons">
    <a class="hero-btn hero-btn-primary" href="auth/login.php">Login →</a>
    <a class="hero-btn hero-btn-secondary" href="auth/register.php">Register</a>
  </div>
</div>

<div class="features-section">
  <div class="feature-card">
    <div class="feature-icon">⚡</div>
    <h3>Quick Application</h3>
    <p>Apply for loans in minutes with our streamlined process. Get instant approval notifications.</p>
  </div>
  
  <div class="feature-card">
    <div class="feature-icon">📊</div>
    <h3>Track Payments</h3>
    <p>Monitor your loan status, payment history, and upcoming due dates from your dashboard.</p>
  </div>
  
  <div class="feature-card">
    <div class="feature-icon">🔒</div>
    <h3>Secure & Safe</h3>
    <p>Your data is protected with bank-level encryption. We take your privacy seriously.</p>
  </div>
</div>

<?php include('includes/footer.php'); ?>
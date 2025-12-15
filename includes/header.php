<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>LoanShark - Loan Management System</title>
  
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Custom CSS - Inline for reliability -->
  <style>
    :root {
      --primary-green: #2E8B57;
      --primary-green-dark: #1a5c3a;
      --primary-green-light: #3da96e;
      --accent-green: #4CAF50;
      --light-green-bg: #E8F5E9;
      --pale-green: #F1F8F4;
      --text-dark: #1a1a1a;
      --text-muted: #6c757d;
      --success-green: #28a745;
      --warning-yellow: #ffc107;
      --danger-red: #dc3545;
      --white: #ffffff;
      --border-color: #d4edda;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, var(--pale-green) 0%, var(--light-green-bg) 100%);
      color: var(--text-dark);
      min-height: 100vh;
      line-height: 1.6;
    }

    /* Navbar */
    .navbar {
      box-shadow: 0 2px 8px rgba(46, 139, 87, 0.15);
    }

    .bg-ocean { 
      background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%) !important;
    }

    .navbar-brand {
      font-size: 1.5rem;
      font-weight: 700;
      letter-spacing: 0.5px;
    }

    /* Buttons */
    .btn {
      border-radius: 8px;
      padding: 10px 24px;
      font-weight: 600;
      transition: all 0.3s ease;
      border: none;
    }

    .btn-ocean {
      background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-light) 100%);
      color: var(--white);
      box-shadow: 0 4px 12px rgba(46, 139, 87, 0.3);
    }

    .btn-ocean:hover {
      background: linear-gradient(135deg, var(--primary-green-dark) 0%, var(--primary-green) 100%);
      transform: translateY(-2px);
      color: var(--white);
    }

    .btn-outline-ocean {
      border: 2px solid var(--primary-green);
      color: var(--primary-green);
      background: transparent;
    }

    .btn-outline-ocean:hover {
      background: var(--primary-green);
      color: var(--white);
    }

    /* Cards */
    .card {
      background: var(--white);
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(46, 139, 87, 0.1);
      border: 1px solid var(--border-color);
      transition: all 0.3s ease;
      margin-bottom: 20px;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 30px rgba(46, 139, 87, 0.15);
    }

    /* Forms */
    .form-control, .form-select {
      border-radius: 8px;
      border: 2px solid var(--border-color);
      padding: 12px 16px;
      transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
      border-color: var(--primary-green);
      box-shadow: 0 0 0 0.2rem rgba(46, 139, 87, 0.15);
    }

    /* Tables */
    .table {
      background: var(--white);
      border-radius: 12px;
    }

    .table thead {
      background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
      color: var(--white);
    }

    .table tbody tr:hover {
      background: var(--light-green-bg);
    }

    /* Alerts */
    .alert {
      border-radius: 10px;
      padding: 16px 20px;
      border: none;
    }

    .alert-success {
      background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
      color: #155724;
      border-left: 4px solid var(--success-green);
    }

    .alert-danger {
      background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
      color: #721c24;
      border-left: 4px solid var(--danger-red);
    }

    /* Utilities */
    .text-ocean {
      color: var(--primary-green) !important;
    }

    .back-btn {
      background: var(--primary-green);
      color: var(--white);
      border: none;
      padding: 10px 20px;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .back-btn:hover {
      background: var(--primary-green-dark);
      transform: translateX(-4px);
    }

    /* Notification badge */
    .notification-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      background: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 0.7rem;
      font-weight: bold;
    }

    .notif-bell {
      position: relative;
      display: inline-block;
    }

    @media (max-width: 768px) {
      .card {
        padding: 16px;
      }
      
      .btn {
        width: 100%;
        margin-bottom: 8px;
      }
    }
  </style>
</head>
<body>
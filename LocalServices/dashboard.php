<?php
require_once __DIR__ . '/auth_provider.php';
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/phpqrcode/qrlib.php';

// Flash helpers
function flash_success(?string $msg=null){ if($msg){ $_SESSION['success_message']=$msg; } return $_SESSION['success_message']??''; }
function flash_error(?string $msg=null){ if($msg){ $_SESSION['error_message']=$msg; } return $_SESSION['error_message']??''; }

// Route
$allowed = [
  'overview','mybusiness','services','availability','reviews',
  'deals','discounts','bookingrequests','payments','manage','addservice','newdeal','newdiscount'
];

$section = $_GET['section'] ?? 'overview';
if (!in_array($section, $allowed, true)) $section = 'overview';

// Fetch provider basic (shared)
$provider_id   = (int)$_SESSION['provider_id'];
$provider_name = (string)($_SESSION['provider_name'] ?? 'Provider');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Owner Portal</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
:root {
  --primary: #4F46E5;
  --primary-dark: #4338CA;
  --secondary: #10B981;
  --danger: #EF4444;
  --warning: #F59E0B;
  --dark: #1F2937;
  --light-bg: #F9FAFB;
  --sidebar-bg: #111827;
  --card-shadow: 0 1px 3px rgba(0,0,0,0.1);
  --text-primary: #1F2937;
  --text-secondary: #6B7280;
  --card-bg: #FFFFFF;
  --border-color: #E5E7EB;
  --table-header-bg: #F3F4F6;
  --table-row-hover: #F9FAFB;
  --table-text: #1F2937;
}

[data-theme="dark"] {
  --light-bg: #0F172A;
  --sidebar-bg: #1E293B;
  --text-primary: #F8FAFC;
  --text-secondary: #E2E8F0;
  --card-bg: #1E293B;
  --border-color: #334155;
  --card-shadow: 0 1px 3px rgba(0,0,0,0.3);
  --table-header-bg: #0F172A;
  --table-row-hover: #334155;
  --table-text: #F8FAFC;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body { 
  background: var(--light-bg);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  overflow: hidden;
  height: 100vh;
  color: var(--text-primary);
  transition: background-color 0.3s ease, color 0.3s ease;
}

.dashboard-container {
  display: flex;
  height: 100vh;
  overflow: hidden;
}

.sidebar { 
  width: 260px;
  background: var(--sidebar-bg);
  color: white;
  display: flex;
  flex-direction: column;
  box-shadow: 2px 0 10px rgba(0,0,0,0.1);
  z-index: 1000;
  transition: background-color 0.3s ease;
}

.sidebar-header {
  padding: 24px 20px;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header h4 {
  font-size: 20px;
  font-weight: 700;
  margin: 0;
  color: white;
}

.sidebar-header p {
  font-size: 13px;
  color: #9CA3AF;
  margin: 4px 0 0 0;
}

.theme-toggle {
  padding: 12px 20px;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}

.theme-toggle-btn {
  background: rgba(255,255,255,0.1);
  border: none;
  color: white;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 14px;
  transition: all 0.2s;
}

.theme-toggle-btn:hover {
  background: rgba(255,255,255,0.2);
}

.nav-menu {
  flex-grow: 1;
  overflow-y: auto;
  padding: 12px 0;
}

.sidebar a { 
  color: #D1D5DB;
  text-decoration: none;
  display: flex;
  align-items: center;
  padding: 12px 20px;
  transition: all 0.2s;
  border-left: 3px solid transparent;
  font-size: 14px;
  cursor: pointer;
}

.sidebar a:hover { 
  background: rgba(255,255,255,0.05);
  color: white;
  border-left-color: var(--primary);
}

.sidebar a.active {
  background: rgba(79, 70, 229, 0.1);
  color: white;
  border-left-color: var(--primary);
}

.sidebar a i {
  width: 20px;
  margin-right: 12px;
  font-size: 16px;
}

.sidebar .logout-link {
  border-top: 1px solid rgba(255,255,255,0.1);
  color: #EF4444;
}

.sidebar .logout-link:hover {
  background: rgba(239, 68, 68, 0.1);
  border-left-color: #EF4444;
}

.main-content {
  flex: 1;
  overflow-y: auto;
  padding: 30px;
}

.page-header {
  background: var(--card-bg);
  padding: 24px 30px;
  border-radius: 12px;
  margin-bottom: 30px;
  box-shadow: var(--card-shadow);
  transition: background-color 0.3s ease;
}

.page-header h2 {
  font-size: 28px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.stat-card {
  background: var(--card-bg);
  padding: 24px;
  border-radius: 12px;
  box-shadow: var(--card-shadow);
  transition: transform 0.2s, box-shadow 0.2s, background-color 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.stat-card .icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  margin-bottom: 16px;
}

.stat-card.primary .icon {
  background: rgba(79, 70, 229, 0.1);
  color: var(--primary);
}

.stat-card.success .icon {
  background: rgba(16, 185, 129, 0.1);
  color: var(--secondary);
}

.stat-card.warning .icon {
  background: rgba(245, 158, 11, 0.1);
  color: var(--warning);
}

.stat-card.info .icon {
  background: rgba(59, 130, 246, 0.1);
  color: #3B82F6;
}

.stat-card h3 {
  font-size: 32px;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0 0 4px 0;
}

.stat-card p {
  color: var(--text-secondary);
  font-size: 14px;
  margin: 0;
}

.section-card {
  background: var(--card-bg);
  padding: 30px;
  border-radius: 12px;
  box-shadow: var(--card-shadow);
  margin-bottom: 30px;
  transition: background-color 0.3s ease;
  color: var(--text-primary);
}

.section-card h3,
.section-card h4,
.section-card h5,
.section-card h6 {
  font-size: 20px;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 20px;
  display: flex;
  align-items: center;
}

.section-card h3 i,
.section-card h4 i {
  margin-right: 12px;
  color: var(--primary);
}

.section-card p,
.section-card div,
.section-card span,
.section-card label {
  color: var(--text-primary);
}

.table-responsive {
  border-radius: 8px;
  overflow: hidden;
}

.table {
  margin: 0;
}

.table thead {
  background: var(--table-header-bg);
}

.table thead th {
  border: none;
  padding: 16px;
  font-size: 13px;
  font-weight: 600;
  color: var(--table-text) !important;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.table tbody td {
  padding: 16px;
  vertical-align: middle;
  border-bottom: 1px solid var(--border-color);
  color: var(--table-text) !important;
}

.table tbody tr:last-child td {
  border-bottom: none;
}

.table tbody tr:hover {
  background: var(--table-row-hover);
}

.table tbody td strong {
  color: var(--table-text) !important;
}

.table .badge {
  opacity: 1 !important;
}

.form-label {
  font-weight: 600;
  color: var(--text-primary);
  font-size: 14px;
  margin-bottom: 8px;
  display: block;
}

.form-control,
.form-select {
  border: 2px solid var(--border-color);
  border-radius: 8px;
  padding: 12px 16px;
  font-size: 14px;
  transition: all 0.2s;
  background: var(--card-bg);
  color: var(--text-primary);
}

.form-control:focus,
.form-select:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
  background: var(--card-bg);
  color: var(--text-primary);
}

textarea.form-control {
  min-height: 100px;
}

.btn {
  padding: 12px 24px;
  font-weight: 600;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.2s;
  border: none;
}

.btn-primary {
  background: var(--primary);
  color: white;
}

.btn-primary:hover {
  background: var(--primary-dark);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
  color: white;
}

.btn-success {
  background: var(--secondary);
  color: white;
}

.btn-success:hover {
  background: #059669;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
  color: white;
}

.btn-danger {
  background: var(--danger);
  color: white;
}

.btn-danger:hover {
  background: #DC2626;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
  color: white;
}

.btn-warning {
  background: var(--warning);
  color: white;
}

.btn-warning:hover {
  background: #D97706;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
  color: white;
}

.btn-secondary {
  background: #6B7280;
  color: white;
}

.btn-secondary:hover {
  background: #4B5563;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(107, 114, 128, 0.3);
  color: white;
}

.btn-sm {
  padding: 8px 16px;
  font-size: 13px;
}

.rating-badge {
  background: #FEF3C7;
  color: #D97706;
  padding: 4px 12px;
  border-radius: 6px;
  font-weight: 600;
  font-size: 13px;
  display: inline-flex;
  align-items: center;
}

.rating-badge i {
  margin-right: 4px;
  font-size: 12px;
}

.deal-image, .service-image {
  width: 80px;
  height: 80px;
  object-fit: cover;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  background: #f3f4f6;
}

[data-theme="dark"] .deal-image,
[data-theme="dark"] .service-image {
  background: #1E293B !important;
  border: 1px solid #334155;
}

.profile-img {
  width: 120px;
  height: 120px;
  border-radius: 12px;
  object-fit: cover;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.qr-code-container {
  background: white;
  padding: 30px;
  border-radius: 16px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  text-align: center;
  max-width: 400px;
  margin: 0 auto;
}

.qr-code-img {
  width: 250px;
  height: 250px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  padding: 15px;
  background: white;
  margin: 0 auto 20px;
  display: block;
}

.qr-code-container h5 {
  color: #1F2937;
  font-weight: 700;
  margin-bottom: 10px;
}

.qr-code-container p {
  color: #6B7280;
  font-size: 14px;
  margin-bottom: 20px;
}

.qr-actions {
  display: flex;
  gap: 10px;
  justify-content: center;
  flex-wrap: wrap;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: var(--text-secondary);
}

.empty-state i {
  font-size: 64px;
  margin-bottom: 16px;
  opacity: 0.3;
  color: var(--text-secondary);
}

.empty-state p {
  font-size: 16px;
  margin: 0;
}

.alert {
  border-radius: 8px;
  padding: 16px 20px;
  margin-bottom: 20px;
  border: none;
  display: flex;
  align-items: center;
  font-size: 14px;
}

.alert i {
  margin-right: 12px;
  font-size: 18px;
}

.alert-success {
  background: #D1FAE5;
  color: #065F46;
}

.alert-danger {
  background: #FEE2E2;
  color: #991B1B;
}

.alert .btn-close {
  margin-left: auto;
}

.modal-content {
  border-radius: 12px;
  border: none;
  background: var(--card-bg);
  color: var(--text-primary);
}

.modal-header {
  border-bottom: 1px solid var(--border-color);
  padding: 20px 24px;
}

.modal-body {
  padding: 24px;
}

.modal-footer {
  border-top: 1px solid var(--border-color);
  padding: 16px 24px;
}

#map {
  height: 300px;
  margin-bottom: 15px;
  border-radius: 8px;
  z-index: 1;
}

.badge {
  padding: 6px 12px;
  font-weight: 600;
  font-size: 12px;
}

.badge-primary {
  background: var(--primary);
  color: white;
}

.badge-success {
  background: var(--secondary);
  color: white;
}

.badge-danger {
  background: var(--danger);
  color: white;
}

.badge-warning {
  background: var(--warning);
  color: white;
}

.badge-info {
  background: #3B82F6;
  color: white;
}

.badge-secondary {
  background: #6B7280;
  color: white;
}

.mobile-menu-btn {
  display: none;
}

.refresh-btn {
  position: fixed;
  bottom: 30px;
  right: 30px;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--primary);
  color: white;
  border: none;
  box-shadow: 0 4px 12px rgba(79, 70, 229, 0.4);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  transition: all 0.3s;
  z-index: 999;
}

.refresh-btn:hover {
  transform: scale(1.1);
  box-shadow: 0 6px 20px rgba(79, 70, 229, 0.6);
}

.refresh-btn.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.loading-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.loading-overlay.active {
  display: flex;
}

.loading-spinner {
  background: var(--card-bg);
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  text-align: center;
}

.loading-spinner i {
  font-size: 40px;
  color: var(--primary);
  animation: spin 1s linear infinite;
}

.loading-spinner p {
  margin-top: 15px;
  color: var(--text-primary);
  font-weight: 600;
}

.password-strength {
  margin-top: 5px;
  height: 4px;
  border-radius: 2px;
  background: #E5E7EB;
  overflow: hidden;
}

.password-strength-bar {
  height: 100%;
  width: 0;
  transition: all 0.3s;
}

.password-strength-weak {
  background: #EF4444;
  width: 33%;
}

.password-strength-medium {
  background: #F59E0B;
  width: 66%;
}

.password-strength-strong {
  background: #10B981;
  width: 100%;
}

.password-requirements {
  margin-top: 10px;
  padding: 10px;
  background: var(--light-bg);
  border-radius: 6px;
  font-size: 12px;
}

.password-requirements li {
  color: var(--text-secondary);
  margin-bottom: 4px;
}

.password-requirements li.met {
  color: var(--secondary);
}

.password-requirements li i {
  margin-right: 6px;
}

/* ✅✅✅ DARK MODE SPECIFIC STYLES ✅✅✅ */

[data-theme="dark"] .service-image,
[data-theme="dark"] .deal-image {
  background: #1E293B !important;
  border: 1px solid #334155;
}

[data-theme="dark"] .bg-light {
  background: #0F172A !important;
}

[data-theme="dark"] .text-muted {
  color: #94A3B8 !important;
}

[data-theme="dark"] .text-dark,
[data-theme="dark"] .text-body {
  color: var(--text-primary) !important;
}

[data-theme="dark"] h1,
[data-theme="dark"] h2,
[data-theme="dark"] h3,
[data-theme="dark"] h4,
[data-theme="dark"] h5,
[data-theme="dark"] h6 {
  color: var(--text-primary) !important;
}

[data-theme="dark"] p {
  color: var(--text-secondary);
}

[data-theme="dark"] .form-select,
[data-theme="dark"] .form-control {
  background-color: #0F172A;
  color: #F8FAFC;
  border-color: #334155;
}

[data-theme="dark"] .form-select:focus,
[data-theme="dark"] .form-control:focus {
  background-color: #0F172A;
  color: #F8FAFC;
  border-color: var(--primary);
}

[data-theme="dark"] .form-select option {
  background-color: #1E293B;
  color: #F8FAFC;
}

[data-theme="dark"] .form-label {
  color: #F8FAFC;
}

[data-theme="dark"] .qr-code-container {
  background: #1E293B;
}

[data-theme="dark"] .qr-code-container h5 {
  color: #F8FAFC;
}

[data-theme="dark"] .qr-code-container p {
  color: #CBD5E1;
}

[data-theme="dark"] .card {
  background: var(--card-bg);
  border-color: var(--border-color);
}

[data-theme="dark"] .card-body {
  color: var(--text-primary);
}

[data-theme="dark"] .card h5,
[data-theme="dark"] .card h4 {
  color: var(--text-primary);
}

[data-theme="dark"] .card .text-muted {
  color: var(--text-secondary) !important;
}

[data-theme="dark"] .badge {
  color: white !important;
}

[data-theme="dark"] strong,
[data-theme="dark"] .fw-bold {
  color: var(--text-primary) !important;
}

[data-theme="dark"] .section-card {
  background: var(--card-bg);
  color: var(--text-primary);
}

[data-theme="dark"] .section-card * {
  color: var(--text-primary);
}

[data-theme="dark"] .section-card .text-muted,
[data-theme="dark"] .section-card small {
  color: var(--text-secondary) !important;
}

[data-theme="dark"] input[type="datetime-local"],
[data-theme="dark"] input[type="date"],
[data-theme="dark"] input[type="time"],
[data-theme="dark"] input[type="number"],
[data-theme="dark"] input[type="email"],
[data-theme="dark"] input[type="tel"],
[data-theme="dark"] input[type="text"],
[data-theme="dark"] input[type="file"] {
  background: #0F172A;
  color: #F8FAFC;
  border-color: #334155;
  color-scheme: dark;
}

[data-theme="dark"] textarea {
  background: #0F172A;
  color: #F8FAFC;
  border-color: #334155;
}

[data-theme="dark"] input::placeholder,
[data-theme="dark"] textarea::placeholder {
  color: #94A3B8;
  opacity: 0.7;
}

[data-theme="dark"] .btn-close {
  filter: invert(1);
}

[data-theme="dark"] small,
[data-theme="dark"] .small {
  color: var(--text-secondary);
}

[data-theme="dark"] .list-group-item {
  background: var(--card-bg);
  color: var(--text-primary);
  border-color: var(--border-color);
}

[data-theme="dark"] .modal-content {
  background: var(--card-bg);
  color: var(--text-primary);
}

[data-theme="dark"] .modal-header,
[data-theme="dark"] .modal-footer {
  border-color: var(--border-color);
}

[data-theme="dark"] label,
[data-theme="dark"] span:not(.badge) {
  color: var(--text-primary);
}

[data-theme="dark"] div,
[data-theme="dark"] td div {
  color: inherit;
}

/* ✅ FIX: MAKE TABLES VISIBLE IN DARK MODE - DARK BACKGROUND */
[data-theme="dark"] table {
  background-color: transparent;
}

[data-theme="dark"] table * {
  color: #F8FAFC !important;
}

[data-theme="dark"] .table {
  --bs-table-bg: transparent;
  --bs-table-color: #F8FAFC;
}

[data-theme="dark"] thead th {
  background: #0F172A !important;
  color: #F8FAFC !important;
  border-color: #334155 !important;
}

[data-theme="dark"] tbody tr {
  background: transparent;
}

[data-theme="dark"] tbody tr:hover {
  background: rgba(51, 65, 85, 0.3) !important;
}

[data-theme="dark"] tbody td {
  border-color: #334155 !important;
  color: #F8FAFC !important;
  background: transparent;
}

[data-theme="dark"] tbody td strong {
  color: #F8FAFC !important;
}

[data-theme="dark"] .badge {
  color: white !important;
  opacity: 1 !important;
}

[data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) {
  background-color: rgba(255,255,255,0.02) !important;
}

[data-theme="dark"] .table tbody td .text-muted {
  color: #CBD5E1 !important;
}

/* ============================== RESPONSIVE ============================== */
@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    left: -260px;
    transition: left 0.3s ease;
    height: 100vh;
  }

  .sidebar.mobile-open {
    left: 0;
  }
  
  .main-content {
    width: 100%;
    padding: 20px;
    margin-left: 0;
  }

  .mobile-menu-btn {
    display: block !important;
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 999;
    background: var(--primary);
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 8px;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
  }

  .page-header h2 {
    font-size: 22px;
  }

  .qr-code-img {
    width: 200px;
    height: 200px;
  }

  .qr-code-container {
    padding: 20px;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }
}
</style>
</head>
<body>

<button class="mobile-menu-btn" onclick="toggleMobileMenu()">
  <i class="fas fa-bars"></i>
</button>

<div class="dashboard-container">
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <h4><i class="fas fa-store me-2"></i>Owner Portal</h4>
      <p>Welcome, <?=htmlspecialchars(explode(' ', $provider_name)[0])?>!</p>
    </div>

    <div class="theme-toggle">
      <button class="theme-toggle-btn" onclick="toggleTheme()">
        <i class="fas fa-moon"></i>
        <span id="theme-text">Dark Mode</span>
      </button>
    </div>

    <div class="nav-menu">
      <?php 
      $labelMap = [
        'overview'=>'Dashboard','mybusiness'=>'My Business','services'=>'My Services',
        'availability'=>'Availability','reviews'=>'Reviews','deals'=>'Active Deals',
        'discounts'=>'Active Discounts','payments'=>'Payments','manage'=>'Manage Info',
        'addservice'=>'Add Service','newdeal'=>'Post Deal','newdiscount'=>'Post Discount','bookingrequests'=>'Booking Requests',
      ];
      $iconMap = [
        'overview'=>'fa-tachometer-alt','mybusiness'=>'fa-building','services'=>'fa-briefcase',
        'availability'=>'fa-calendar-check','reviews'=>'fa-star','deals'=>'fa-tags',
        'discounts'=>'fa-percent','payments'=>'fa-credit-card','manage'=>'fa-cog',
        'addservice'=>'fa-plus','newdeal'=>'fa-plus-circle','newdiscount'=>'fa-plus-square','bookingrequests'=>'fa-calendar',

      ];
      foreach($allowed as $s): 
        $active = $section===$s ? 'active' : '';
      ?>
        <a class="<?=$active?>" href="dashboard.php?section=<?=$s?>">
          <i class="fas <?=$iconMap[$s]?>"></i>
          <?=$labelMap[$s]?>
        </a>
      <?php endforeach; ?>

      <a href="logout.php" class="logout-link">
        <i class="fas fa-sign-out-alt"></i>
        Logout
      </a>
    </div>
  </div>

  <div class="main-content">
    <?php if ($m = flash_success()): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <div><?=htmlspecialchars($m)?></div>
      </div>
      <?php unset($_SESSION['success_message']); endif; ?>

    <?php if ($m = flash_error()): ?>
      <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        <div><?=htmlspecialchars($m)?></div>
      </div>
      <?php unset($_SESSION['error_message']); endif; ?>

    <?php include __DIR__."/sections/{$section}.php"; ?>
  </div>
</div>

<script>
// Theme toggle
function toggleTheme() {
  const html = document.documentElement;
  const currentTheme = html.getAttribute('data-theme');
  const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
  
  html.setAttribute('data-theme', newTheme);
  localStorage.setItem('theme', newTheme);
  
  const themeText = document.getElementById('theme-text');
  const icon = document.querySelector('.theme-toggle-btn i');
  
  if (newTheme === 'dark') {
    themeText.textContent = 'Light Mode';
    icon.className = 'fas fa-sun';
  } else {
    themeText.textContent = 'Dark Mode';
    icon.className = 'fas fa-moon';
  }
}

// Mobile menu toggle
function toggleMobileMenu() {
  const sidebar = document.getElementById('sidebar');
  sidebar.classList.toggle('mobile-open');
}

// Load saved theme
document.addEventListener('DOMContentLoaded', function() {
  const savedTheme = localStorage.getItem('theme') || 'light';
  if (savedTheme === 'dark') {
    document.documentElement.setAttribute('data-theme', 'dark');
    document.getElementById('theme-text').textContent = 'Light Mode';
    document.querySelector('.theme-toggle-btn i').className = 'fas fa-sun';
  }
  
  // Close mobile menu when clicking outside
  document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.querySelector('.mobile-menu-btn');
    
    if (window.innerWidth <= 768 && 
        sidebar.classList.contains('mobile-open') && 
        !sidebar.contains(e.target) && 
        !menuBtn.contains(e.target)) {
      sidebar.classList.remove('mobile-open');
    }
  });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
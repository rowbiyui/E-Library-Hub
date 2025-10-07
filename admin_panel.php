<?php
session_start();
include 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['account_type']) || $_SESSION['account_type'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
// Handle user deletion
if (isset($_GET['delete_user'])) {
    $delete_id = intval($_GET['delete_user']);
    $conn->query("DELETE FROM users WHERE id = $delete_id");
    header("Location: admin_panel.php");
    exit;
}
// Get statistics
$users_count = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'];
$admin_count = $conn->query("SELECT COUNT(*) AS count FROM users WHERE account_type = 'admin'")->fetch_assoc()['count'];
$student_count = $conn->query("SELECT COUNT(*) AS count FROM users WHERE account_type = 'student'")->fetch_assoc()['count'];
$resources_count = $conn->query("SELECT COUNT(*) as count FROM resources")->fetch_assoc()['count'];
$categories_count = $conn->query("SELECT COUNT(DISTINCT category) as count FROM resources")->fetch_assoc()['count'];

// Get recent users
$recent_users = $conn->query("SELECT id, first_name, last_name, email, account_type, created_at FROM users ORDER BY created_at DESC LIMIT 50");

// Get recent resources
$recent_resources = $conn->query("SELECT id, title, category, created_at FROM resources ORDER BY created_at DESC LIMIT 50");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel - E-Library Hub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #3498db;
      --secondary-color: #2c3e50;
      --accent-color: #e74c3c;
    }
    
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8f9fa;
    }
    
    .navbar-admin {
      background-color: var(--secondary-color) !important;
    }
    
    .sidebar {
      background-color: var(--secondary-color);
      color: white;
      height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      padding-top: 60px;
      width: 250px;
      z-index: 1000;
    }
    
    .sidebar .nav-link {
      color: rgba(255, 255, 255, 0.8);
      padding: 12px 20px;
      border-left: 3px solid transparent;
    }
    
    .sidebar .nav-link:hover,
    .sidebar .nav-link.active {
      color: white;
      background-color: rgba(255, 255, 255, 0.1);
      border-left-color: var(--primary-color);
    }
    
    .sidebar .nav-link i {
      width: 24px;
      margin-right: 10px;
    }
    
    .main-content {
      margin-left: 250px;
      padding: 20px;
    }
    
    .admin-card {
      border: none;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.08);
      transition: transform 0.3s;
    }
    
    .admin-card:hover {
      transform: translateY(-5px);
    }
    
    .stat-card {
      text-align: center;
      padding: 25px;
    }
    
    .stat-icon {
      font-size: 2.5rem;
      margin-bottom: 15px;
    }
    
    .stat-number {
      font-size: 2rem;
      font-weight: bold;
    }
    
    .stat-label {
      font-size: 0.9rem;
      color: #6c757d;
    }
    
    .recent-table {
      font-size: 0.9rem;
    }
    
    .admin-header {
      background: linear-gradient(135deg, var(--secondary-color), #1a2530);
      color: white;
      padding: 20px;
      margin-bottom: 20px;
      border-radius: 10px;
    }
    
    .badge-admin {
      background-color: #dc3545;
    }
    
    .badge-student {
      background-color: #28a745;
    }
  </style>
</head>
<body>
  <!-- Navigation -->
  <nav class="navbar navbar-admin navbar-expand-lg sticky-top">
    <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar">
        <span class="navbar-toggler-icon"></span>
      </button>
      <span class="navbar-brand mb-0 h1 text-white">
        <i class="fas fa-shield-alt me-2"></i>Admin Panel
      </span>
      <div class="d-flex align-items-center">
        <div class="text-white me-3">Welcome, <?php echo $_SESSION['first_name']; ?></div>
        <a href="logout.php" class="btn btn-outline-light btn-sm">
          <i class="fas fa-sign-out-alt me-1"></i> Logout
        </a>
      </div>
    </div>
  </nav>

  <!-- Sidebar -->
  <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="sidebar">
    <div class="offcanvas-header">
      <h5 class="offcanvas-title">Admin Menu</h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
      <div class="sidebar">
        <div class="nav flex-column">
          <a href="admin_panel.php" class="nav-link active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
          </a>
          <a href="manage_resources.php" class="nav-link">
            <i class="fas fa-book"></i> Manage Resources
          </a>
          <a href="manage_categories.php" class="nav-link">
            <i class="fas fa-tags"></i> Manage Categories
          </a>
      
          <a href="view_reports.php" class="nav-link">
            <i class="fas fa-chart-bar"></i> Reports
          </a>
          <a href="index.html" class="nav-link mt-3">
            <i class="fas fa-external-link-alt"></i> View Main Site
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Desktop Sidebar -->
  <div class="d-none d-lg-block">
    <div class="sidebar">
      <div class="nav flex-column">
        <a href="admin_panel.php" class="nav-link active">
          <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
  
        <a href="manage_resources.php" class="nav-link">
          <i class="fas fa-book"></i> Manage Resources
        </a>
        <a href="manage_categories.php" class="nav-link">
          <i class="fas fa-tags"></i> Manage Categories
        </a>
      
        <a href="view_reports.php" class="nav-link">
          <i class="fas fa-chart-bar"></i> Reports
        </a>
        <a href="index.html" class="nav-link mt-3">
          <i class="fas fa-external-link-alt"></i> View Main Site
        </a>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="admin-header">
      <h2><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h2>
      <p class="mb-0">Overview of your E-Library system</p>
    </div>

    <!-- Stats Overview -->
    <div class="row mb-4">
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card admin-card">
          <div class="stat-card text-primary">
            <div class="stat-icon">
              <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?php echo $users_count; ?></div>
            <div class="stat-label">Total Users</div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card admin-card">
          <div class="stat-card text-success">
            <div class="stat-icon">
              <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-number"><?php echo $student_count; ?></div>
            <div class="stat-label">Students</div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card admin-card">
          <div class="stat-card text-danger">
            <div class="stat-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <div class="stat-number"><?php echo $admin_count; ?></div>
            <div class="stat-label">Administrators</div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-md-6 mb-4">
        <div class="card admin-card">
          <div class="stat-card text-info">
            <div class="stat-icon">
              <i class="fas fa-book"></i>
            </div>
            <div class="stat-number"><?php echo $resources_count; ?></div>
            <div class="stat-label">Resources</div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <!-- Recent Users -->
      <div class="col-lg-6 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Recent Users</h5>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table recent-table">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Type</th>
                    <th>Joined</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($user = $recent_users->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td>
                      <span class="badge <?php echo $user['account_type'] === 'admin' ? 'badge-admin' : 'badge-student'; ?>">
                        <?php echo ucfirst($user['account_type']); ?>
                      </span>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                    <td>
  <a href="?delete_user=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger">
  <i class="fas fa-trash-alt"></i> Delete
</a>
                    </td>

                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          
          </div>
        </div>
      </div>

      <!-- Recent Resources -->
      <div class="col-lg-6 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0"><i class="fas fa-book me-2"></i>Recent Resources</h5>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table recent-table">
                <thead>
                  <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Added</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($resource = $recent_resources->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($resource['title']); ?></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($resource['category']); ?></span></td>
                    <td><?php echo date('M j, Y', strtotime($resource['created_at'])); ?></td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
            <a href="manage_resources.php" class="btn btn-sm btn-outline-primary">View All Resources</a>
          </div>
        </div>
      </div>
    </div>

    

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
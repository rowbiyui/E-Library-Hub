
<?php
session_start();
include 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['account_type']) || $_SESSION['account_type'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Determine time period (default to daily)
$period = isset($_GET['period']) ? $_GET['period'] : 'daily';

// Get data for charts based on selected period
if ($period == 'daily') {
    // User registrations per day (last 30 days)
    $user_query = "
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ";
    
    // Resource uploads per day (last 30 days)
    $resource_query = "
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM resources 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ";
    
    $date_format = 'M j'; // Format for displaying dates
} 
elseif ($period == 'monthly') {
    // User registrations per month (last 12 months)
    $user_query = "
        SELECT DATE_FORMAT(created_at, '%Y-%m') as date, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY date
    ";
    
    // Resource uploads per month (last 12 months)
    $resource_query = "
        SELECT DATE_FORMAT(created_at, '%Y-%m') as date, COUNT(*) as count 
        FROM resources 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY date
    ";
    
    $date_format = 'M Y'; // Format for displaying dates
} 
else { // yearly
    // User registrations per year
    $user_query = "
        SELECT YEAR(created_at) as date, COUNT(*) as count 
        FROM users 
        GROUP BY YEAR(created_at)
        ORDER BY date
    ";
    
    // Resource uploads per year
    $resource_query = "
        SELECT YEAR(created_at) as date, COUNT(*) as count 
        FROM resources 
        GROUP BY YEAR(created_at)
        ORDER BY date
    ";
    
    $date_format = 'Y'; // Format for displaying dates
}

// Execute queries
$user_registrations = $conn->query($user_query);
$resource_uploads = $conn->query($resource_query);

// Process data
$user_dates = [];
$user_counts = [];
while ($row = $user_registrations->fetch_assoc()) {
    if ($period == 'monthly') {
        $date = DateTime::createFromFormat('Y-m', $row['date']);
        $user_dates[] = $date->format($date_format);
    } else {
        $user_dates[] = $row['date'];
    }
    $user_counts[] = $row['count'];
}

$resource_dates = [];
$resource_counts = [];
while ($row = $resource_uploads->fetch_assoc()) {
    if ($period == 'monthly') {
        $date = DateTime::createFromFormat('Y-m', $row['date']);
        $resource_dates[] = $date->format($date_format);
    } else {
        $resource_dates[] = $row['date'];
    }
    $resource_counts[] = $row['count'];
}

// Category distribution
$category_distribution = $conn->query("
    SELECT category, COUNT(*) as count 
    FROM resources 
    GROUP BY category
    ORDER BY count DESC
");

$categories = [];
$category_counts = [];
while ($row = $category_distribution->fetch_assoc()) {
    $categories[] = $row['category'];
    $category_counts[] = $row['count'];
}

// User type distribution
$user_types = $conn->query("
    SELECT account_type, COUNT(*) as count 
    FROM users 
    GROUP BY account_type
");

$user_types_labels = [];
$user_types_counts = [];
while ($row = $user_types->fetch_assoc()) {
    $user_types_labels[] = ucfirst($row['account_type']);
    $user_types_counts[] = $row['count'];
}

// Get top resources (now by view count instead of download count)
$top_resources = $conn->query("
    SELECT title, view_count 
    FROM resources 
    ORDER BY view_count DESC 
    LIMIT 5
");

// Group views by resource and day (NEW CODE)
$views_query = "
    SELECT r.title, DATE(v.viewed_at) AS view_date, COUNT(*) AS views
    FROM resources_views v
    JOIN resources r ON v.resource_id = r.id
    GROUP BY r.id, DATE(v.viewed_at)
    ORDER BY view_date DESC, views DESC
";
$views_result = $conn->query($views_query);

// NEW: Prepare data for daily views chart
$daily_views_chart_query = "
    SELECT DATE(viewed_at) as date, COUNT(*) as count 
    FROM resources_views 
    WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(viewed_at)
    ORDER BY date
";
$daily_views_result = $conn->query($daily_views_chart_query);

$daily_views_dates = [];
$daily_views_counts = [];
while ($row = $daily_views_result->fetch_assoc()) {
    $daily_views_dates[] = $row['date'];
    $daily_views_counts[] = $row['count'];
}

// NEW: Get top 5 resources for daily views chart
$top_resources_views_query = "
    SELECT r.title, COUNT(*) as views
    FROM resources_views v
    JOIN resources r ON v.resource_id = r.id
    WHERE v.viewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY r.id
    ORDER BY views DESC
    LIMIT 5
";
$top_resources_views_result = $conn->query($top_resources_views_query);

$top_resources_titles = [];
$top_resources_views = [];
while ($row = $top_resources_views_result->fetch_assoc()) {
    $top_resources_titles[] = $row['title'];
    $top_resources_views[] = $row['views'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports - E-Library Hub Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    
    .admin-header {
      background: linear-gradient(135deg, var(--secondary-color), #1a2530);
      color: white;
      padding: 20px;
      margin-bottom: 20px;
      border-radius: 10px;
    }
    
    .chart-container {
      position: relative;
      height: 300px;
      margin-bottom: 30px;
    }
    
    .report-controls {
      background-color: white;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
    }
    
    .period-selector .btn {
      border-radius: 20px;
      margin-right: 5px;
    }
    
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      margin-bottom: 20px;
    }
    
    .stat-box {
      background: white;
      padding: 15px;
      border-radius: 10px;
      text-align: center;
      box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    }
    
    .stat-box .number {
      font-size: 1.8rem;
      font-weight: bold;
      color: var(--primary-color);
    }
    
    .stat-box .label {
      font-size: 0.9rem;
      color: #6c757d;
    }
    
    @media (max-width: 992px) {
      .sidebar {
        display: none;
      }
      
      .main-content {
        margin-left: 0;
      }
    }

    /* Tabs styling for the new section */
    .nav-tabs .nav-link {
      border: none;
      border-bottom: 3px solid transparent;
      color: #6c757d;
      padding: 0.75rem 1.5rem;
      font-weight: 500;
    }
    
    .nav-tabs .nav-link.active {
      color: var(--primary-color);
      border-bottom-color: var(--primary-color);
      background: transparent;
    }
    
    .tab-content {
      padding: 20px 0;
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
        <i class="fas fa-chart-bar me-2"></i>Reports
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
          <a href="admin_panel.php" class="nav-link">
            <i class="fas fa-tachometer-alt"></i> Dashboard
          </a>
          
          <a href="manage_resources.php" class="nav-link">
            <i class="fas fa-book"></i> Manage Resources
          </a>
          <a href="manage_categories.php" class="nav-link">
            <i class="fas fa-tags"></i> Manage Categories
          </a>
          <a href="view_reports.php" class="nav-link active">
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
        <a href="admin_panel.php" class="nav-link">
          <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <a href="manage_resources.php" class="nav-link">
          <i class="fas fa-book"></i> Manage Resources
        </a>
        <a href="manage_categories.php" class="nav-link">
          <i class="fas fa-tags"></i> Manage Categories
        </a>
        <a href="view_reports.php" class="nav-link active">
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
      <h2><i class="fas fa-chart-bar me-2"></i>System Reports & Analytics</h2>
      <p class="mb-0">Track usage patterns and system statistics</p>
    </div>

    <!-- Time Period Selector -->
    <div class="report-controls mb-4">
      <div class="d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Viewing: 
          <span class="badge bg-primary">
            <?php 
            if ($period == 'daily') echo 'Daily View (Last 30 Days)';
            elseif ($period == 'monthly') echo 'Monthly View (Last 12 Months)';
            else echo 'Yearly View';
            ?>
          </span>
        </h5>
        <div class="period-selector">
          <a href="?period=daily" class="btn btn-sm <?php echo $period == 'daily' ? 'btn-primary' : 'btn-outline-primary'; ?>">
            <i class="fas fa-calendar-day me-1"></i> Daily
          </a>
          <a href="?period=monthly" class="btn btn-sm <?php echo $period == 'monthly' ? 'btn-primary' : 'btn-outline-primary'; ?>">
            <i class="fas fa-calendar-alt me-1"></i> Monthly
          </a>
          <a href="?period=yearly" class="btn btn-sm <?php echo $period == 'yearly' ? 'btn-primary' : 'btn-outline-primary'; ?>">
            <i class="fas fa-calendar me-1"></i> Yearly
          </a>
        </div>
      </div>
    </div>

    <!-- Quick Stats -->
    <div class="stats-grid mb-4">
      <div class="stat-box">
        <div class="number"><?php echo array_sum($user_counts); ?></div>
        <div class="label">Total Users</div>
      </div>
      <div class="stat-box">
        <div class="number"><?php echo array_sum($resource_counts); ?></div>
        <div class="label">Total Resources</div>
      </div>
      <div class="stat-box">
        <div class="number"><?php echo count($categories); ?></div>
        <div class="label">Categories</div>
      </div>
      <div class="stat-box">
        <div class="number">
          <?php 
          $avg_users = count($user_counts) > 0 ? array_sum($user_counts) / count($user_counts) : 0;
          echo round($avg_users, 1);
          ?>
        </div>
        <div class="label">Avg. Users per <?php echo $period; ?></div>
      </div>
    </div>

    <!-- Charts Section -->
    <div class="row">
      <!-- User Registrations Chart -->
      <div class="col-lg-6 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>User Registrations</h5>
            <span class="badge bg-primary">
              <?php 
              if ($period == 'daily') echo 'Last 30 Days';
              elseif ($period == 'monthly') echo 'Last 12 Months';
              else echo 'All Time';
              ?>
            </span>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="userRegistrationsChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Resource Uploads Chart -->
      <div class="col-lg-6 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-book me-2"></i>Resource Uploads</h5>
            <span class="badge bg-primary">
              <?php 
              if ($period == 'daily') echo 'Last 30 Days';
              elseif ($period == 'monthly') echo 'Last 12 Months';
              else echo 'All Time';
              ?>
            </span>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="resourceUploadsChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Category Distribution Chart -->
      <div class="col-lg-6 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0"><i class="fas fa-tags me-2"></i>Resources by Category</h5>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="categoryDistributionChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- User Types Chart -->
      <div class="col-lg-6 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>User Types Distribution</h5>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="userTypesChart"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Resources Section -->
    <div class="card admin-card mb-4">
      <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Most Viewed Resources</h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>Rank</th>
                <th>Resource Title</th>
                <th>Views</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $rank = 1;
              while ($resource = $top_resources->fetch_assoc()) {
                echo "<tr>
                        <td><span class='badge bg-primary'>$rank</span></td>
                        <td>{$resource['title']}</td>
                        <td><span class='badge bg-info'>{$resource['view_count']}</span></td>
                      </tr>";
                $rank++;
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- NEW SECTION: Daily Views Report -->
    <div class="card admin-card">
      <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Daily Resource Views</h5>
      </div>
      <div class="card-body">
        <ul class="nav nav-tabs" id="myTab" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="table-tab" data-bs-toggle="tab" data-bs-target="#table-tab-pane" type="button" role="tab" aria-controls="table-tab-pane" aria-selected="true">
              <i class="fas fa-table me-1"></i> Table View
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="chart-tab" data-bs-toggle="tab" data-bs-target="#chart-tab-pane" type="button" role="tab" aria-controls="chart-tab-pane" aria-selected="false">
              <i class="fas fa-chart-line me-1"></i> Chart View
            </button>
          </li>
        </ul>
        
        <div class="tab-content" id="myTabContent">
          <div class="tab-pane fade show active" id="table-tab-pane" role="tabpanel" aria-labelledby="table-tab" tabindex="0">
            <div class="table-responsive mt-3">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th>Date</th>
                    <th>Book Title</th>
                    <th>Views</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  // Reset the pointer for the views result
                  $views_result->data_seek(0);
                  while ($row = $views_result->fetch_assoc()): ?>
                    <tr>
                      <td><?= htmlspecialchars($row['view_date']) ?></td>
                      <td><?= htmlspecialchars($row['title']) ?></td>
                      <td><span class="badge bg-primary rounded-pill"><?= $row['views'] ?></span></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
          
          <div class="tab-pane fade" id="chart-tab-pane" role="tabpanel" aria-labelledby="chart-tab" tabindex="0">
            <div class="row mt-3">
              <div class="col-md-6">
                <div class="chart-container">
                  <canvas id="dailyViewsChart"></canvas>
                </div>
                <p class="text-center mt-2 fw-bold">Daily Views Trend (Last 30 Days)</p>
              </div>
              <div class="col-md-6">
                <div class="chart-container">
                  <canvas id="topResourcesChart"></canvas>
                </div>
                <p class="text-center mt-2 fw-bold">Top 5 Resources (Last 30 Days)</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- END NEW SECTION -->

  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- Chart Scripts -->
  <script>
    // User Registrations Chart
    const userCtx = document.getElementById('userRegistrationsChart').getContext('2d');
    const userRegistrationsChart = new Chart(userCtx, {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($user_dates); ?>,
        datasets: [{
          label: 'User Registrations',
          data: <?php echo json_encode($user_counts); ?>,
          backgroundColor: 'rgba(52, 152, 219, 0.7)',
          borderColor: 'rgba(52, 152, 219, 1)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              precision: 0
            }
          }
        }
      }
    });

    // Resource Uploads Chart
    const resourceCtx = document.getElementById('resourceUploadsChart').getContext('2d');
    const resourceUploadsChart = new Chart(resourceCtx, {
      type: 'line',
      data: {
        labels: <?php echo json_encode($resource_dates); ?>,
        datasets: [{
          label: 'Resource Uploads',
          data: <?php echo json_encode($resource_counts); ?>,
          backgroundColor: 'rgba(46, 204, 113, 0.2)',
          borderColor: 'rgba(46, 204, 113, 1)',
          borderWidth: 2,
          tension: 0.3,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              precision: 0
            }
          }
        }
      }
    });

    // Category Distribution Chart
    const categoryCtx = document.getElementById('categoryDistributionChart').getContext('2d');
    const categoryDistributionChart = new Chart(categoryCtx, {
      type: 'doughnut',
      data: {
        labels: <?php echo json_encode($categories); ?>,
        datasets: [{
          data: <?php echo json_encode($category_counts); ?>,
          backgroundColor: [
            'rgba(52, 152, 219, 0.8)',
            'rgba(46, 204, 113, 0.8)',
            'rgba(155, 89, 182, 0.8)',
            'rgba(241, 196, 15, 0.8)',
            'rgba(230, 126, 34, 0.8)',
            'rgba(231, 76, 60, 0.8)',
            'rgba(149, 165, 166, 0.8)'
          ],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'right',
          }
        }
      }
    });

    // User Types Chart
    const userTypesCtx = document.getElementById('userTypesChart').getContext('2d');
    const userTypesChart = new Chart(userTypesCtx, {
      type: 'pie',
      data: {
        labels: <?php echo json_encode($user_types_labels); ?>,
        datasets: [{
          data: <?php echo json_encode($user_types_counts); ?>,
          backgroundColor: [
            'rgba(52, 152, 219, 0.8)',
            'rgba(46, 204, 113, 0.8)',
            'rgba(241, 196, 15, 0.8)'
          ],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
          }
        }
      }
    });

    // NEW: Daily Views Chart
    const dailyViewsCtx = document.getElementById('dailyViewsChart').getContext('2d');
    const dailyViewsChart = new Chart(dailyViewsCtx, {
      type: 'line',
      data: {
        labels: <?php echo json_encode($daily_views_dates); ?>,
        datasets: [{
          label: 'Daily Views',
          data: <?php echo json_encode($daily_views_counts); ?>,
          backgroundColor: 'rgba(231, 76, 60, 0.2)',
          borderColor: 'rgba(231, 76, 60, 1)',
          borderWidth: 2,
          tension: 0.3,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              precision: 0
            }
          }
        }
      }
    });

    // NEW: Top Resources Chart
    const topResourcesCtx = document.getElementById('topResourcesChart').getContext('2d');
    const topResourcesChart = new Chart(topResourcesCtx, {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($top_resources_titles); ?>,
        datasets: [{
          label: 'Views',
          data: <?php echo json_encode($top_resources_views); ?>,
          backgroundColor: 'rgba(46, 204, 113, 0.7)',
          borderColor: 'rgba(46, 204, 113, 1)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        scales: {
          x: {
            beginAtZero: true,
            ticks: {
              precision: 0
            }
          }
        }
      }
    });
  </script>
</body>
</html>

<?php $conn->close(); ?>

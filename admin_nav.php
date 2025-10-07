<?php
// admin_nav.php
// Admin navigation sidebar component

// Get the current page filename to determine which nav item should be active
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="admin-sidebar">
  <div class="sidebar-header">
    <h3>E-Library Hub</h3>
    <p>Admin Panel</p>
  </div>
  
  <ul class="sidebar-nav">
    <li class="nav-item">
      <a href="admin_panel.php" class="nav-link <?php echo ($current_page == 'admin_dashboard.php') ? 'active' : ''; ?>">
        <i class="fas fa-tachometer-alt me-2"></i>
        Dashboard
      </a>
    </li>
    <li class="nav-item">
      <a href="manage_resources.php" class="nav-link <?php echo ($current_page == 'manage_resources.php') ? 'active' : ''; ?>">
        <i class="fas fa-book me-2"></i>
        Manage Resources
      </a>
    </li>
    <li class="nav-item">
      <a href="manage_categories.php" class="nav-link <?php echo ($current_page == 'manage_categories.php') ? 'active' : ''; ?>">
        <i class="fas fa-tags me-2"></i>
        Manage Categories
      </a>
    </li>
    
    
    <li class="nav-item">
      <a href="view_reports.php" class="nav-link <?php echo ($current_page == 'view_analytics.php') ? 'active' : ''; ?>">
        <i class="fas fa-chart-bar me-2"></i>
        Reports
      </a>
    </li>
    <li class="nav-divider"></li>
    <li class="nav-item">
      <a href="index.html" class="nav-link">
        <i class="fas fa-home me-2"></i>
        View Site
      </a>
    </li>
    <li class="nav-item">
      <a href="logout.php" class="nav-link">
        <i class="fas fa-sign-out-alt me-2"></i>
        Logout
      </a>
    </li>
  </ul>
  
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar">
        <i class="fas fa-user-circle"></i>
      </div>
      <div class="user-details">
        <span class="user-name">Admin User</span>
        <span class="user-role">Administrator</span>
      </div>
    </div>
  </div>
</nav>

<style>
.admin-sidebar {
  position: fixed;
  top: 0;
  left: 0;
  height: 100%;
  width: 250px;
  background: linear-gradient(180deg, #2c3e50, #1a2530);
  color: white;
  z-index: 1000;
  overflow-y: auto;
  box-shadow: 3px 0 10px rgba(0,0,0,0.1);
}

.sidebar-header {
  padding: 20px;
  text-align: center;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header h3 {
  margin: 0;
  font-weight: 700;
  color: white;
}

.sidebar-header p {
  margin: 5px 0 0;
  font-size: 0.85rem;
  opacity: 0.8;
}

.sidebar-nav {
  list-style: none;
  padding: 10px 0;
  margin: 0;
}

.nav-item {
  margin: 5px 10px;
}

.nav-link {
  display: flex;
  align-items: center;
  padding: 12px 15px;
  color: rgba(255,255,255,0.8);
  text-decoration: none;
  border-radius: 8px;
  transition: all 0.3s;
}

.nav-link:hover, .nav-link.active {
  background: rgba(255,255,255,0.1);
  color: white;
}

.nav-link.active {
  background: rgba(52, 152, 219, 0.2);
  border-left: 4px solid #3498db;
}

.nav-divider {
  height: 1px;
  background: rgba(255,255,255,0.1);
  margin: 15px 0;
}

.sidebar-footer {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  padding: 15px;
  border-top: 1px solid rgba(255,255,255,0.1);
}

.user-info {
  display: flex;
  align-items: center;
}

.user-avatar {
  font-size: 2.5rem;
  margin-right: 10px;
  color: rgba(255,255,255,0.9);
}

.user-details {
  display: flex;
  flex-direction: column;
}

.user-name {
  font-weight: 600;
  font-size: 0.9rem;
}

.user-role {
  font-size: 0.8rem;
  opacity: 0.8;
}

/* Responsive design */
@media (max-width: 992px) {
  .admin-sidebar {
    width: 70px;
    overflow: visible;
  }
  
  .sidebar-header, .user-details, .nav-link span {
    display: none;
  }
  
  .nav-link {
    justify-content: center;
    padding: 15px;
  }
  
  .nav-link i {
    margin-right: 0;
    font-size: 1.2rem;
  }
  
  .user-avatar {
    margin-right: 0;
  }
  
  .main-content {
    margin-left: 70px;
  }
}

@media (max-width: 576px) {
  .admin-sidebar {
    width: 0;
    display: none;
  }
  
  .main-content {
    margin-left: 0;
  }
  
  /* Mobile menu toggle button would be needed */
}
</style>
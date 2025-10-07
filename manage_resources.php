
<?php
session_start();
include 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['account_type']) || $_SESSION['account_type'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Handle resource deletion
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM resources WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success = "Resource deleted successfully!";
    } else {
        $error = "Error deleting resource: " . $conn->error;
    }
}

// Handle resource status toggle
if (isset($_GET['toggle_id'])) {
    $toggle_id = intval($_GET['toggle_id']);
    // First check if is_active column exists
    $check_column = $conn->query("SHOW COLUMNS FROM resources LIKE 'is_active'");
    if ($check_column->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE resources SET is_active = NOT is_active WHERE id = ?");
        $stmt->bind_param("i", $toggle_id);
        $stmt->execute();
    }
}

// Get all resources with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count
$total_resources = $conn->query("SELECT COUNT(*) as count FROM resources")->fetch_assoc()['count'];
$total_pages = ceil($total_resources / $per_page);

// Get resources
$resources = $conn->query("
    SELECT r.*, 'Admin' as uploaded_by_name
    FROM resources r 
    ORDER BY r.created_at DESC 
    LIMIT $per_page OFFSET $offset
");

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT category FROM resources ORDER BY category");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Resources - E-Library Hub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #3498db;
      --secondary-color: #2c3e50;
    }
    
    .main-content {
      margin-left: 250px;
      padding: 20px;
    }
    
    .admin-header {
      background: linear-gradient(135deg, var(--secondary-color), #1a2530);
      color: white;
      padding: 20px;
      margin-bottom: 20px;
      border-radius: 10px;
    }
    
    .admin-card {
      border: none;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    }
    
    .resource-table img {
      width: 50px;
      height: 50px;
      object-fit: cover;
      border-radius: 4px;
    }
    
    .status-badge {
      cursor: pointer;
    }
  </style>
</head>
<body>
  <?php include 'admin_nav.php'; ?>

  <div class="main-content">
    <div class="admin-header">
      <h2><i class="fas fa-book me-2"></i>Manage Resources</h2>
      <p class="mb-0">View, edit, and manage all library resources</p>
    </div>

    <div class="card admin-card mb-4">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Resources (<?php echo $total_resources; ?>)</h5>
        <a href="add_resources.php" class="btn btn-primary btn-sm">
          <i class="fas fa-plus me-1"></i> Add New Resource
        </a>
      </div>
      <div class="card-body">
        <?php if (isset($success)): ?>
          <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
          <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="row mb-4">
          <div class="col-md-6">
            <input type="text" class="form-control" placeholder="Search resources..." id="searchInput">
          </div>
          <div class="col-md-3">
            <select class="form-select" id="categoryFilter">
              <option value="">All Categories</option>
              <?php while ($cat = $categories->fetch_assoc()): ?>
                <option value="<?php echo $cat['category']; ?>"><?php echo $cat['category']; ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select" id="typeFilter">
              <option value="">All Types</option>
              <option value="pdf">PDF</option>
              <option value="video">Video</option>
              <option value="audio">Audio</option>
              <option value="image">Image</option>
            </select>
          </div>
        </div>

        <!-- Resources Table -->
        <div class="table-responsive">
          <table class="table table-hover resource-table">
            <thead>
              <tr>
                <th>Cover</th>
                <th>Title</th>
                <th>Category</th>
                <th>Type</th>
                <th>Views</th>
                <th>Date Added</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($resource = $resources->fetch_assoc()): ?>
              <tr>
                <td>
                  <?php if (!empty($resource['cover_image'])): ?>
                    <img src="<?php echo $resource['cover_image']; ?>" alt="Cover">
                  <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                      <i class="fas fa-book text-muted"></i>
                    </div>
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($resource['title']); ?></td>
                <td>
                  <span class="badge bg-secondary"><?php echo htmlspecialchars($resource['category']); ?></span>
                </td>
                <td>
                  <span class="badge bg-info"><?php echo strtoupper($resource['file_type']); ?></span>
                </td>
                <td><?php echo $resource['view_count'] ?? 0; ?></td>
                <td><?php echo date('M j, Y', strtotime($resource['created_at'])); ?></td>
                <td>
                  <div class="btn-group">
                    <a href="edit_resource.php?id=<?php echo $resource['id']; ?>" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-edit"></i>
                    </a>
                    <a href="?delete_id=<?php echo $resource['id']; ?>" class="btn btn-sm btn-outline-danger">
  <i class="fas fa-trash"></i>
</a>

                    </a>
                  </div>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav>
          <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
              <li class="page-item">
                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
              </li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
              </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
              <li class="page-item">
                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
              </li>
            <?php endif; ?>
          </ul>
        </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    // Simple filtering
    document.getElementById('searchInput').addEventListener('input', filterResources);
    document.getElementById('categoryFilter').addEventListener('change', filterResources);
    document.getElementById('typeFilter').addEventListener('change', filterResources);

    function filterResources() {
      const searchText = document.getElementById('searchInput').value.toLowerCase();
      const category = document.getElementById('categoryFilter').value;
      const fileType = document.getElementById('typeFilter').value;

      document.querySelectorAll('.resource-table tbody tr').forEach(row => {
        const title = row.cells[1].textContent.toLowerCase();
        const rowCategory = row.cells[2].textContent;
        const rowType = row.cells[3].textContent.toLowerCase();

        const matchesSearch = title.includes(searchText);
        const matchesCategory = !category || rowCategory === category;
        const matchesType = !fileType || rowType.includes(fileType);

        row.style.display = (matchesSearch && matchesCategory && matchesType) ? '' : 'none';
      });
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

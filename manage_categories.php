
<?php
session_start();
include 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['account_type']) || $_SESSION['account_type'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Handle category actions
if (isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);
    $category_description = trim($_POST['category_description']);
    if (!empty($category_name)) {
        // Check if category already exists
        $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->bind_param("s", $category_name);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $category_name, $category_description);
            if ($stmt->execute()) {
                $success = "Category added successfully!";
            } else {
                $error = "Error adding category: " . $conn->error;
            }
        } else {
            $error = "Category already exists!";
        }
    }
}

if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success = "Category deleted successfully!";
    } else {
        $error = "Error deleting category: " . $conn->error;
    }
}

// Get all categories
$categories = $conn->query("SELECT c.*, COUNT(r.id) as resource_count 
                           FROM categories c 
                           LEFT JOIN resources r ON c.name = r.category 
                           GROUP BY c.id 
                           ORDER BY c.name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Categories - E-Library Hub</title>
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
  </style>
</head>
<body>
  <?php include 'admin_nav.php'; ?>

  <div class="main-content">
    <div class="admin-header">
      <h2><i class="fas fa-tags me-2"></i>Manage Categories</h2>
      <p class="mb-0">Organize and manage resource categories</p>
    </div>

    <div class="row">
      <!-- Add Category Form -->
      <div class="col-md-4 mb-4">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0">Add New Category</h5>
          </div>
          <div class="card-body">
            <?php if (isset($success)): ?>
              <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
              <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
              <div class="mb-3">
                <label for="category_name" class="form-label">Category Name</label>
                <input type="text" class="form-control" id="category_name" name="category_name" required>
              </div>
              <div class="mb-3">
                <label for="category_description" class="form-label">Description</label>
                <textarea class="form-control" id="category_description" name="category_description" rows="3"></textarea>
              </div>
              <button type="submit" name="add_category" class="btn btn-primary w-100">
                <i class="fas fa-plus me-1"></i> Add Category
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Categories List -->
      <div class="col-md-8">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0">All Categories</h5>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover">
                <thead>
                  <tr>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Resources</th>
                    <th>Created</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($category = $categories->fetch_assoc()): ?>
                  <tr>
                    <td>
                      <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($category['name']); ?></span>
                    </td>
                    <td><?php echo htmlspecialchars($category['description']); ?></td>
                    <td><?php echo $category['resource_count']; ?> resources</td>
                    <td><?php echo date('M j, Y', strtotime($category['created_at'])); ?></td>
                    <td>
  <?php if ($category['resource_count'] == 0): ?>
    <a href="?delete_id=<?php echo $category['id']; ?>" class="btn btn-sm btn-outline-danger">
      <i class="fas fa-trash"></i>
    </a>
  <?php else: ?>
    <span class="text-muted" title="Cannot delete category with resources">
      <i class="fas fa-lock"></i>
    </span>
  <?php endif; ?>
</td>

                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

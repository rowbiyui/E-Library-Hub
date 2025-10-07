
<?php
// edit_resource.php
session_start();
include 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['account_type']) || $_SESSION['account_type'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Check if resource ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_resources.php");
    exit;
}

$resource_id = intval($_GET['id']);

// Initialize variables
$title = $description = $category = $current_file = $current_cover = '';
$error = $success = '';
$upload_dir = 'uploads/';
$cover_upload_dir = 'covers/';

// Get resource details
$stmt = $conn->prepare("SELECT * FROM resources WHERE id = ?");
$stmt->bind_param("i", $resource_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_resources.php");
    exit;
}

$resource = $result->fetch_assoc();
$title = $resource['title'];
$description = $resource['description'];
$category = $resource['category'];
$current_file = $resource['file_name'];
$current_cover = $resource['cover_image'];

// Get categories for dropdown
$categories_result = $conn->query("SELECT name FROM categories ORDER BY name");
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['name'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    
    // Validate inputs
    if (empty($title)) {
        $error = "Title is required!";
    } elseif (empty($category)) {
        $error = "Category is required!";
    } else {
        $update_fields = [];
        $update_params = [];
        $update_types = "";
        
        // Basic fields to update
        $update_fields[] = "title = ?";
        $update_params[] = $title;
        $update_types .= "s";
        
        $update_fields[] = "description = ?";
        $update_params[] = $description;
        $update_types .= "s";
        
        $update_fields[] = "category = ?";
        $update_params[] = $category;
        $update_types .= "s";
        
        // Handle PDF file upload if provided
        if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['pdf_file'];
            $file_name = basename($file['name']);
            $file_tmp = $file['tmp_name'];
            $file_size = $file['size'];
            $file_error = $file['error'];
            
            if ($file_error !== UPLOAD_ERR_OK) {
                $error = "PDF file upload failed with error code: $file_error";
            } elseif ($file_size > 50000000) {
                $error = "PDF file is too large. Maximum size is 50MB.";
            } else {
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                if ($file_ext !== 'pdf') {
                    $error = "Only PDF files are allowed.";
                } else {
                    // Generate unique filename
                    $new_file_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_name);
                    $destination = $upload_dir . $new_file_name;
                    
                    if (move_uploaded_file($file_tmp, $destination)) {
                        // Delete old file if it exists
                        if (!empty($resource['file_url']) && file_exists($resource['file_url'])) {
                            unlink($resource['file_url']);
                        }
                        
                        $update_fields[] = "file_url = ?";
                        $update_fields[] = "file_name = ?";
                        $update_params[] = $destination;
                        $update_params[] = $file_name;
                        $update_types .= "ss";
                    } else {
                        $error = "Failed to move uploaded PDF file.";
                    }
                }
            }
        }
        
        // Handle cover image upload if provided
        if (empty($error)){
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $cover_file = $_FILES['cover_image'];
                $cover_name = basename($cover_file['name']);
                $cover_tmp = $cover_file['tmp_name'];
                $cover_size = $cover_file['size'];
                $cover_error = $cover_file['error'];
                
                if ($cover_error !== UPLOAD_ERR_OK) {
                    $error = "Cover image upload failed with error code: $cover_error";
                } elseif ($cover_size > 5000000) {
                    $error = "Cover image is too large. Maximum size is 5MB.";
                } else {
                    $cover_ext = strtolower(pathinfo($cover_name, PATHINFO_EXTENSION));
                    $allowed_image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (!in_array($cover_ext, $allowed_image_exts)) {
                        $error = "Only JPG, JPEG, PNG, GIF, and WEBP images are allowed for cover photos.";
                    } else {
                        // Generate unique filename for cover image
                        $new_cover_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $cover_name);
                        $cover_destination = $cover_upload_dir . $new_cover_name;
                        
                        if (move_uploaded_file($cover_tmp, $cover_destination)) {
                            // Delete old cover if it exists
                            if (!empty($resource['cover_image']) && file_exists($resource['cover_image'])) {
                                unlink($resource['cover_image']);
                            }
                            
                            $update_fields[] = "cover_image = ?";
                            $update_params[] = $cover_destination;
                            $update_types .= "s";
                        } else {
                            $error = "Failed to move uploaded cover image.";
                        }
                    }
                }
            }
        }
        
        // Remove cover image if requested
        if (empty($error)) {
            if (isset($_POST['remove_cover']) && $_POST['remove_cover'] === '1') {
                if (!empty($resource['cover_image']) && file_exists($resource['cover_image'])) {
                    unlink($resource['cover_image']);
                }
                $update_fields[] = "cover_image = NULL";
            }
        }
        
        // Update database if no errors
        if (empty($error)) {
            $update_params[] = $resource_id;
            $update_types .= "i";
            
            $sql = "UPDATE resources SET " . implode(", ", $update_fields) . " WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($update_types, ...$update_params);
            
            if ($stmt->execute()) {
                $success = "Resource updated successfully!";
                // Refresh resource data
                $stmt = $conn->prepare("SELECT * FROM resources WHERE id = ?");
                $stmt->bind_param("i", $resource_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $resource = $result->fetch_assoc();
                $current_cover = $resource['cover_image'];
            } else {
                $error = "Error updating resource: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Resource - E-Library Hub</title>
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
    
    .preview-box {
      border: 2px dashed #dee2e6;
      border-radius: 8px;
      padding: 20px;
      text-align: center;
      min-height: 200px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-direction: column;
    }
    
    .upload-area {
      border: 2px dashed #3498db;
      border-radius: 8px;
      padding: 30px;
      text-align: center;
      background-color: #f8f9fa;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .upload-area:hover {
      background-color: #e9ecef;
      border-color: #2c3e50;
    }
    
    .upload-area i {
      font-size: 3rem;
      color: #3498db;
      margin-bottom: 15px;
    }
    
    .file-name {
      margin-top: 10px;
      font-weight: bold;
    }
    
    .cover-preview {
      max-width: 100%;
      max-height: 200px;
      margin-top: 10px;
      border-radius: 5px;
    }
    
    .current-file {
      background-color: #f8f9fa;
      padding: 10px;
      border-radius: 5px;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <?php include 'admin_nav.php'; ?>

  <div class="main-content">
    <div class="admin-header">
      <h2><i class="fas fa-edit me-2"></i>Edit Resource</h2>
      <p class="mb-0">Update resource details and files</p>
    </div>

    <div class="row">
      <div class="col-md-8">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0">Resource Details</h5>
          </div>
          <div class="card-body">
            <?php if ($success): ?>
              <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
              <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" id="resourceForm" enctype="multipart/form-data">
              <div class="mb-3">
                <label for="title" class="form-label">Resource Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
              </div>
              
              <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($description); ?></textarea>
              </div>
              
              <div class="row">
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                    <select class="form-select" id="category" name="category" required>
                      <option value="">Select a category</option>
                      <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                          <?php echo $cat; ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="mb-3">
                    <label class="form-label">File Type</label>
                    <div class="form-control bg-light">
                      <span class="badge bg-info fs-6">PDF</span>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Current PDF File -->
              <div class="mb-3">
                <label class="form-label">Current PDF File</label>
                <div class="current-file">
                  <i class="fas fa-file-pdf text-danger me-2"></i>
                  <?php echo htmlspecialchars($current_file); ?>
                </div>
              </div>
              
              <!-- PDF File Upload (Optional) -->
              <div class="mb-3">
                <label class="form-label">Replace PDF File (Optional)</label>
                <div class="upload-area" id="pdf-upload-area">
                  <input type="file" name="pdf_file" id="pdf_file" accept=".pdf" hidden>
                  <i class="fas fa-file-pdf"></i>
                  <p>Click to upload a new PDF file</p>
                  <p class="text-muted">PDF only (Max. 50MB)</p>
                  <div id="pdf-file-name" class="file-name text-success"></div>
                </div>
              </div>
              
              <!-- Current Cover Image -->
              <?php if (!empty($current_cover)): ?>
              <div class="mb-3">
                <label class="form-label">Current Cover Image</label>
                <div class="text-center">
                  <img src="<?php echo $current_cover; ?>" alt="Current cover" class="cover-preview mb-2">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remove_cover" id="remove_cover" value="1">
                    <label class="form-check-label text-danger" for="remove_cover">
                      Remove cover image
                    </label>
                  </div>
                </div>
              </div>
              <?php endif; ?>
              
              <!-- Cover Image Upload (Optional) -->
              <div class="mb-4">
                <label class="form-label"><?php echo empty($current_cover) ? 'Add' : 'Replace'; ?> Cover Image (Optional)</label>
                <div class="upload-area" id="cover-upload-area">
                  <input type="file" name="cover_image" id="cover_image" accept="image/*" hidden>
                  <i class="fas fa-image"></i>
                  <p>Click to upload a cover image</p>
                  <p class="text-muted">JPG, PNG, GIF, WEBP (Max. 5MB)</p>
                  <img id="cover-preview" class="cover-preview" style="display: none;">
                  <div id="cover-file-name" class="file-name text-success"></div>
                </div>
              </div>
              
              <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <a href="manage_resources.php" class="btn btn-secondary me-md-2">
                  <i class="fas fa-arrow-left me-1"></i> Back to Resources
                </a>
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save me-1"></i> Update Resource
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
      
      <div class="col-md-4">
        <div class="card admin-card">
          <div class="card-header bg-white">
            <h5 class="mb-0">Preview</h5>
          </div>
          <div class="card-body">
            <div class="preview-box">
              <?php if (!empty($current_cover)): ?>
                <img id="preview-cover-image" src="<?php echo $current_cover; ?>" alt="Cover preview" class="mb-3" style="max-width: 100px;">
              <?php else: ?>
                <i class="fas fa-file-pdf fa-3x text-danger mb-3" id="preview-pdf-icon"></i>
              <?php endif; ?>
              <p class="text-muted">PDF document preview</p>
            </div>
            
            <div class="mt-3">
              <h6>Current Details:</h6>
              <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  Title
                  <span id="previewTitle" class="text-muted"><?php echo htmlspecialchars($title); ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  Category
                  <span id="previewCategory" class="text-muted"><?php echo htmlspecialchars($category); ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  File Type
                  <span class="text-muted">PDF</span>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  File Name
                  <span class="text-muted small"><?php echo htmlspecialchars($current_file); ?></span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Handle cover image upload area click
    document.getElementById('cover-upload-area').addEventListener('click', function() {
      document.getElementById('cover_image').click();
    });
    
    // Handle PDF upload area click
    document.getElementById('pdf-upload-area').addEventListener('click', function() {
      document.getElementById('pdf_file').click();
    });
    
    // Show selected cover image name and preview
    document.getElementById('cover_image').addEventListener('change', function() {
      const file = this.files[0];
      const fileName = file?.name || '';
      document.getElementById('cover-file-name').textContent = fileName;
      
      // Show preview if it's an image
      if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function(e) {
          const preview = document.getElementById('cover-preview');
          preview.src = e.target.result;
          preview.style.display = 'block';
          
          // Update the preview in the right column
          document.getElementById('preview-cover-image').src = e.target.result;
          document.getElementById('preview-cover-image').style.display = 'block';
          document.getElementById('preview-pdf-icon').style.display = 'none';
        };
        reader.readAsDataURL(file);
      }
    });
    
    // Show selected PDF file name
    document.getElementById('pdf_file').addEventListener('change', function() {
      const fileName = this.files[0]?.name || '';
      document.getElementById('pdf-file-name').textContent = fileName;
    });
    
    // Update other preview fields
    document.getElementById('title').addEventListener('input', function() {
      document.getElementById('previewTitle').textContent = this.value || 'None';
    });
    
    document.getElementById('category').addEventListener('change', function() {
      document.getElementById('previewCategory').textContent = this.value || 'None';
    });
    
    // Handle remove cover checkbox
    document.getElementById('remove_cover')?.addEventListener('change', function() {
      if (this.checked) {
        document.getElementById('preview-cover-image').style.display = 'none';
        document.getElementById('preview-pdf-icon').style.display = 'block';
      } else {
        document.getElementById('preview-cover-image').style.display = 'block';
        document.getElementById('preview-pdf-icon').style.display = 'none';
      }
    });

    // Drag and drop functionality for cover image
    const coverUploadArea = document.getElementById('cover-upload-area');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
      coverUploadArea.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
      e.preventDefault();
      e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
      coverUploadArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
      coverUploadArea.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight() {
      coverUploadArea.classList.add('bg-light');
    }
    
    function unhighlight() {
      coverUploadArea.classList.remove('bg-light');
    }
    
    coverUploadArea.addEventListener('drop', handleCoverDrop, false);
    
    function handleCoverDrop(e) {
      const dt = e.dataTransfer;
      const files = dt.files;
      document.getElementById('cover_image').files = files;
      
      // Trigger change event
      const event = new Event('change');
      document.getElementById('cover_image').dispatchEvent(event);
    }
    
    // Drag and drop functionality for PDF
    const pdfUploadArea = document.getElementById('pdf-upload-area');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
      pdfUploadArea.addEventListener(eventName, preventDefaults, false);
    });
    
    ['dragenter', 'dragover'].forEach(eventName => {
      pdfUploadArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
      pdfUploadArea.addEventListener(eventName, unhighlight, false);
    });
    
    pdfUploadArea.addEventListener('drop', handlePdfDrop, false);
    
    function handlePdfDrop(e) {
      const dt = e.dataTransfer;
      const files = dt.files;
      document.getElementById('pdf_file').files = files;
      
      // Trigger change event
      const event = new Event('change');
      document.getElementById('pdf_file').dispatchEvent(event);
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

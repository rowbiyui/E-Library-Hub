
<?php
// add_resource.php
session_start();
include 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['account_type']) || $_SESSION['account_type'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

// Initialize variables
$title = $author = $description = $category = $cover_image_url = '';
$error = $success = '';
$upload_dir = 'uploads/'; // Directory to store uploaded files
$cover_upload_dir = 'covers/'; // Directory to store cover images

// Create uploads directory if it doesn't exist
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Create covers directory if it doesn't exist
if (!file_exists($cover_upload_dir)) {
    mkdir($cover_upload_dir, 0777, true);
}

// Get categories for dropdown
$categories_result = $conn->query("SELECT name FROM categories ORDER BY name");
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['name'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $cover_image_url = trim($_POST['cover_image_url']);
    
    // Validate inputs
    if (empty($title)) {
        $error = "Title is required!";
    } elseif (empty($category)) {
        $error = "Category is required!";
    } elseif (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = "PDF file is required!";
    } else {
        // Handle PDF file upload
        $file = $_FILES['pdf_file'];
        $file_name = basename($file['name']);
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_error = $file['error'];
        
        // Check for upload errors
        if ($file_error !== UPLOAD_ERR_OK) {
            $error = "PDF file upload failed with error code: $file_error";
        } elseif ($file_size > 50000000) { // 50MB limit
            $error = "PDF file is too large. Maximum size is 50MB.";
        } else {
            // Check if file is a PDF
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            if ($file_ext !== 'pdf') {
                $error = "Only PDF files are allowed.";
            } else {
                // Generate unique filename to prevent overwrites
                $new_file_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_name);
                $destination = $upload_dir . $new_file_name;
                
                // Handle cover image - either uploaded file or URL
                $cover_image = null;
                
                // Check if URL is provided
                if (!empty($cover_image_url)) {
                    // Validate URL format
                    if (filter_var($cover_image_url, FILTER_VALIDATE_URL)) {
                        $cover_image = $cover_image_url;
                    } else {
                        $error = "Please provide a valid URL for the cover image.";
                    }
                }
                // If no URL and file is uploaded, handle file upload
                elseif (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $cover_file = $_FILES['cover_image'];
                    $cover_name = basename($cover_file['name']);
                    $cover_tmp = $cover_file['tmp_name'];
                    $cover_size = $cover_file['size'];
                    $cover_error = $cover_file['error'];
                    
                    if ($cover_error !== UPLOAD_ERR_OK) {
                        $error = "Cover image upload failed with error code: $cover_error";
                    } elseif ($cover_size > 5000000) { // 5MB limit for images
                        $error = "Cover image is too large. Maximum size is 5MB.";
                    } else {
                        // Check if file is an image
                        $cover_ext = strtolower(pathinfo($cover_name, PATHINFO_EXTENSION));
                        $allowed_image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        
                        if (!in_array($cover_ext, $allowed_image_exts)) {
                            $error = "Only JPG, JPEG, PNG, GIF, and WEBP images are allowed for cover photos.";
                        } else {
                            // Generate unique filename for cover image
                            $new_cover_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $cover_name);
                            $cover_destination = $cover_upload_dir . $new_cover_name;
                            
                            if (move_uploaded_file($cover_tmp, $cover_destination)) {
                                $cover_image = $cover_destination;
                            } else {
                                $error = "Failed to move uploaded cover image.";
                            }
                        }
                    }
                }
                
                // If no errors with cover image, proceed with PDF upload
                if (empty($error)) {
                    // Move uploaded PDF file
                    if (move_uploaded_file($file_tmp, $destination)) {
                        // Insert into database
                        $file_url = $destination;
                        $file_type = 'pdf';
                        
                        $stmt = $conn->prepare("INSERT INTO resources 
(title, author, description, category, file_url, file_name, file_type, cover_image) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssssss", $title, $author, $description, $category, $file_url, $file_name, $file_type, $cover_image);


                        if ($stmt->execute()) {
                            $success = "Resource added successfully!";
                            // Reset form fields
                            $title = $author = $description = $category = $cover_image_url = '';
                        } else {
                            $error = "Error adding resource: " . $conn->error;
                            // Delete the uploaded files if DB insert failed
                            unlink($destination);
                            if ($cover_image && !filter_var($cover_image, FILTER_VALIDATE_URL)) {
                                unlink($cover_image);
                            }
                        }
                    } else {
                        $error = "Failed to move uploaded PDF file.";
                    }
                }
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
  <title>Add Resource - E-Library Hub</title>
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
    
    .file-type-badge {
      font-size: 1.2rem;
      padding: 10px 15px;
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
    
    #file-name {
      margin-top: 10px;
      font-weight: bold;
    }
    
    .cover-preview {
      max-width: 100%;
      max-height: 200px;
      display: none;
      margin-top: 10px;
      border-radius: 5px;
    }
    
    .tab-content {
      border: 1px solid #dee2e6;
      border-top: none;
      border-radius: 0 0 8px 8px;
      padding: 20px;
    }
    
    .nav-tabs .nav-link {
  color: #495057;
  background-color: #f8f9fa;
  border: 1px solid #dee2e6;
  border-bottom: none;
}

.nav-tabs .nav-link.active {
  background-color: #fff;
  border-bottom-color: #fff;
  color: #3498db;
  font-weight: 500;
}

.nav-tabs .nav-link:hover {
  background-color: #e9ecef;
  border-color: #dee2e6 #dee2e6 #fff;
}
  </style>
</head>
<body>
  <?php include 'admin_nav.php'; ?>

  <div class="main-content">
    <div class="admin-header">
      <h2><i class="fas fa-plus-circle me-2"></i>Add New Resource</h2>
      <p class="mb-0">Add a new resource to the e-library collection</p>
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
  <label for="author" class="form-label">Author</label>
  <input type="text" class="form-control" id="author" name="author" value="<?php echo htmlspecialchars($author ?? ''); ?>">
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
              
              <!-- Cover Image Options -->
              <div class="mb-3">
                <label class="form-label">Cover Image (Optional)</label>
                
                <ul class="nav nav-tabs" id="coverTab" role="tablist">
                  <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="upload-tab" data-bs-toggle="tab" data-bs-target="#upload" type="button" role="tab">
                      <i class="fas fa-upload me-1"></i> Upload Image
                    </button>
                  </li>
                  <li class="nav-item" role="presentation">
                    <button class="nav-link" id="url-tab" data-bs-toggle="tab" data-bs-target="#url" type="button" role="tab">
                      <i class="fas fa-link me-1"></i> Image URL
                    </button>
                  </li>
                </ul>
                
                <div class="tab-content" id="coverTabContent">
                  <div class="tab-pane fade show active" id="upload" role="tabpanel">
                    <div class="upload-area mt-2" id="cover-upload-area">
                      <input type="file" name="cover_image" id="cover_image" accept="image/*" hidden>
                      <i class="fas fa-image"></i>
                      <p>Click to upload a cover image or drag and drop</p>
                      <p class="text-muted">JPG, PNG, GIF, WEBP (Max. 5MB)</p>
                      <img id="cover-preview" class="cover-preview" alt="Cover preview">
                      <div id="cover-file-name" class="text-success"></div>
                    </div>
                  </div>
                  <div class="tab-pane fade" id="url" role="tabpanel">
                    <div class="mt-3">
                      <label for="cover_image_url" class="form-label">Image URL</label>
                      <input type="url" class="form-control" id="cover_image_url" name="cover_image_url" 
                             placeholder="https://example.com/image.jpg" value="<?php echo htmlspecialchars($cover_image_url); ?>">
                      <div class="form-text">Enter a direct URL to an image file (JPG, PNG, GIF, WEBP)</div>
                      <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="preview-url-btn">
                        <i class="fas fa-eye me-1"></i> Preview URL Image
                      </button>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- PDF File Upload -->
              <div class="mb-4">
                <label class="form-label">PDF File <span class="text-danger">*</span></label>
                <div class="upload-area" id="pdf-upload-area">
                  <input type="file" name="pdf_file" id="pdf_file" accept=".pdf" hidden required>
                  <i class="fas fa-file-pdf"></i>
                  <p>Click to upload or drag and drop</p>
                  <p class="text-muted">PDF only (Max. 50MB)</p>
                  <div id="pdf-file-name" class="text-success"></div>
                </div>
              </div>
              
              <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <a href="manage_resources.php" class="btn btn-secondary me-md-2">
                  <i class="fas fa-arrow-left me-1"></i> Back to Resources
                </a>
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save me-1"></i> Add Resource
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
              <img id="preview-cover-image" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' fill='%23f8f9fa'/%3E%3Cpath d='M30,35 L70,35 L70,65 L30,65 Z' fill='%23e9ecef'/%3E%3Cpath d='M40,40 L60,40 L60,60 L40,60 Z' fill='%23dee2e6'/%3E%3C/svg%3E" 
                   alt="Cover preview" class="mb-3" style="max-width: 100px; display: none;" id="preview-cover-img">
              <i class="fas fa-file-pdf fa-3x text-danger mb-3" id="preview-pdf-icon"></i>
              <p class="text-muted">PDF document preview</p>
            </div>
            
            <div class="mt-3">
              <h6>Current Details:</h6>
              <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  Title
                  <span id="previewTitle" class="text-muted">None</span>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  Category
                  <span id="previewCategory" class="text-muted">None</span>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  File Type
                  <span class="text-muted">PDF</span>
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
          updateCoverPreview(e.target.result);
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
    
    // Preview URL image
    document.getElementById('preview-url-btn').addEventListener('click', function() {
      const url = document.getElementById('cover_image_url').value;
      if (url) {
        updateCoverPreview(url);
      } else {
        alert('Please enter an image URL first.');
      }
    });
    
    // Update cover preview in both places
    function updateCoverPreview(src) {
      const preview = document.getElementById('cover-preview');
      preview.src = src;
      preview.style.display = 'block';
      
      // Update the preview in the right column
      document.getElementById('preview-cover-img').src = src;
      document.getElementById('preview-cover-img').style.display = 'block';
      document.getElementById('preview-pdf-icon').style.display = 'none';
    }
    
    // Initialize previews
    document.addEventListener('DOMContentLoaded', function() {
      document.getElementById('title').dispatchEvent(new Event('input'));
      document.getElementById('category').dispatchEvent(new Event('change'));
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

    // Clear file input when switching to URL tab
    document.getElementById('url-tab').addEventListener('click', function() {
      document.getElementById('cover_image').value = '';
      document.getElementById('cover-file-name').textContent = '';
      document.getElementById('cover-preview').style.display = 'none';
    });

    // Clear URL input when switching to upload tab
    document.getElementById('upload-tab').addEventListener('click', function() {
      document.getElementById('cover_image_url').value = '';
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// get_resources.php
header('Content-Type: application/json');
include 'db.php';

if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

try {
    // If an ID is provided, return a single resource
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT id, title, description, category, file_url, file_name, created_at, cover_image, file_type, author 
                                FROM resources WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $resource = $result->fetch_assoc();
        $stmt->close();

        if ($resource) {
            $resource['file_type'] = strtolower(trim($resource['file_type']));
            if (empty($resource['file_url']) && !empty($resource['file_name'])) {
                $resource['file_url'] = "uploads/" . $resource['file_name'];
            }
            echo json_encode($resource);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Resource not found']);
        }
        $conn->close();
        exit();
    }

    // Otherwise → list mode
    $category = isset($_GET['category']) ? $_GET['category'] : 'all';
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $perPage = 12;
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT id, title, description, category, file_url, file_name, created_at, cover_image, file_type, author 
            FROM resources WHERE 1=1";
    $countSql = "SELECT COUNT(*) as total FROM resources WHERE 1=1";

    $params = [];
    $types = '';

    if ($category !== 'all') {
        $sql .= " AND category = ?";
        $countSql .= " AND category = ?";
        $params[] = $category;
        $types .= 's';
    }

    if (!empty($search)) {
        $searchTerm = "%$search%";
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $countSql .= " AND (title LIKE ? OR description LIKE ?)";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'ss';
    }

    // Sorting
    switch ($sort) {
        case 'oldest': $sql .= " ORDER BY created_at ASC"; break;
        case 'title': $sql .= " ORDER BY title ASC"; break;
        default: $sql .= " ORDER BY created_at DESC"; break;
    }

    // Pagination
    $sql .= " LIMIT ? OFFSET ?";
    $types .= 'ii';
    $params[] = $perPage;
    $params[] = $offset;

    // Count total
    $stmt = $conn->prepare($countSql);
    if ($types !== '') {
        $countParams = array_slice($params, 0, count($params) - 2);
        $countTypes = substr($types, 0, -2);
        if (!empty($countParams)) {
            $stmt->bind_param($countTypes, ...$countParams);
        }
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $total = $result->fetch_assoc()['total'];
    $totalPages = ceil($total / $perPage);
    $stmt->close();

    // Fetch resources
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $resources = [];
    while ($row = $result->fetch_assoc()) {
        $row['file_type'] = strtolower(trim($row['file_type']));
        if (empty($row['file_url']) && !empty($row['file_name'])) {
            $row['file_url'] = "uploads/" . $row['file_name'];
        }
        $resources[] = $row;
    }
    $stmt->close();

    // Categories
    $categories = [];
    $categoryResult = $conn->query("SELECT DISTINCT category FROM resources ORDER BY category");
    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row['category'];
    }

    echo json_encode([
        'success' => true,
        'resources' => $resources,
        'categories' => $categories,
        'totalPages' => $totalPages,
        'currentPage' => $page,
        'totalResources' => $total
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>

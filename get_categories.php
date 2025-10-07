<?php
// get_categories.php
header('Content-Type: application/json');

// Include database connection
include 'db.php';

// Check if connection was successful
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

try {
    // Get categories with resource counts
    $sql = "SELECT c.*, COUNT(r.id) as resource_count 
            FROM categories c 
            LEFT JOIN resources r ON c.name = r.category 
            GROUP BY c.id 
            ORDER BY c.name";
    
    $result = $conn->query($sql);
    $categories = [];
    
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }

    // Return JSON response
    echo json_encode([
        'success' => true,
        'categories' => $categories
    ]);

} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

// Close connection
$conn->close();
?>
<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resource_id'])) {
    $id = intval($_POST['resource_id']);

    // Increment counter (optional, for quick totals)
    $stmt = $conn->prepare("UPDATE resources SET view_count = view_count + 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Insert into resource_views log
    $stmt = $conn->prepare("INSERT INTO resources_views (resource_id) VALUES (?)");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
?>

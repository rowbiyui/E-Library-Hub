<?php
session_start();

if (isset($_SESSION['first_name'])) {
    echo json_encode(['first_name' => $_SESSION['first_name']]);
} else {
    echo json_encode(['first_name' => null]);
}
?>

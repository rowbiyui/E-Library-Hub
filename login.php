<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, first_name, account_type FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashedPass, $firstName, $accountType);
    $stmt->fetch();

    if ($stmt->num_rows > 0 && password_verify($pass, $hashedPass)) {
        $_SESSION['user_id'] = $id;
        $_SESSION['first_name'] = $firstName;
        $_SESSION['account_type'] = $accountType;
        
        // Redirect based on user type
        if ($accountType === 'admin') {
            header("Location: admin_panel.php");
        } else {
            header("Location: index2.html");
        }
        exit;
    } else {
        echo "Invalid email or password!";
    }
}
?>
<?php
include 'db.php'; // your mysqli connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $accountType = $_POST['accountType'];
    $adminCode = isset($_POST['admin_code']) ? trim($_POST['admin_code']) : '';

    // ✅ Validate names (letters and spaces only)
    if (!preg_match("/^[a-zA-Z\s]+$/", $first) || !preg_match("/^[a-zA-Z\s]+$/", $last)) {
        die("Invalid name! Only letters and spaces are allowed.");
    }

    // ✅ Password confirmation check
    if ($pass !== $confirm) {
        die("Passwords do not match!");
    }

    // ✅ Validate admin authorization code if registering as admin
    if ($accountType === 'admin') {
        $validAdminCode = "ADMIN2023"; // You should store this securely in config or environment variable
        if ($adminCode !== $validAdminCode) {
            die("Invalid admin authorization code!");
        }
    }

    // ✅ Hash password
    $hashedPass = password_hash($pass, PASSWORD_DEFAULT);

    // ✅ Insert into database
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, account_type) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $first, $last, $email, $hashedPass, $accountType);

    if ($stmt->execute()) {
        echo "Registration successful!";
    } else {
        if ($conn->errno === 1062) {
            echo "Email already exists!";
        } else {
            echo "Error: " . $conn->error;
        }
    }

    $stmt->close();
    $conn->close();
}
?>

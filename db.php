<?php
$host = "localhost";
$user = "root"; // your DB user
$pass = "";     // your DB password
$dbname = "elibrary";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

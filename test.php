<?php
include("db.php");

$email = 'admin@hcms.com';
$password = 'admin123';

$query = "SELECT * FROM users WHERE email='$email' AND password='$password'";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

if (mysqli_num_rows($result) > 0) {
    echo "User found! Login works.";
} else {
    echo "No matching user found.";
}
?>

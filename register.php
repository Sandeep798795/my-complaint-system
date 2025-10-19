<?php
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password === $confirm_password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if email already exists
        $check_query = "SELECT id FROM users WHERE email='$email'";
        $check_result = mysqli_query($conn, $check_query);
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Email is already registered.";
        } else {
            $query = "INSERT INTO users (email, password, role) VALUES ('$email', '$hashed_password', 'student')";
            if (mysqli_query($conn, $query)) {
                echo "Registration successful. <a href='index.php'>Login here</a>";
                exit;
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    } else {
        $error = "Passwords do not match.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<h2>Register</h2>
<?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
<form method="POST" action="">
  <input type="email" name="email" placeholder="Enter Email" required><br><br>
  <input type="password" name="password" placeholder="Enter Password" required><br><br>
  <input type="password" name="confirm_password" placeholder="Confirm Password" required><br><br>
  <button type="submit">Register</button>
</form>
<p>Already have an account? <a href="index.php">Login here</a></p>
</body>
</html>

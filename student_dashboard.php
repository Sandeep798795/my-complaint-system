<?php
include("db.php");
session_start();
if (!isset($_SESSION['id'])) {
    header("location:index.php");
    exit;
}

// Handle complaint submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $uid = $_SESSION['id'];
    $complaint = $_POST['complaint'];
    $category_id = $_POST['category_id'];
    $attachment_path = null;

    // Handle file upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $filename = basename($_FILES['attachment']['name']);
        $target_file = $upload_dir . time() . '_' . $filename;

        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
            $attachment_path = $target_file;
        } else {
            echo "<p style='color:red;'>Failed to upload file.</p>";
        }
    }

    $complaint_esc = mysqli_real_escape_string($conn, $complaint);
    $attachment_esc = mysqli_real_escape_string($conn, $attachment_path);
    $category_id = intval($category_id);

    $insert_query = "INSERT INTO complaints(user_id, complaint, status, category_id, attachment) VALUES('$uid', '$complaint_esc', 'Pending', '$category_id', '$attachment_esc')";
    if (mysqli_query($conn, $insert_query)) {
        // Send email notification to admin
        $admin_email = "admin@yourdomain.com"; // Replace with your admin email address
        $subject = "New Complaint Submitted";
        $message = "A new complaint has been submitted by user ID: $uid.\n\nComplaint: $complaint";
        $headers = "From: no-reply@yourdomain.com";

        mail($admin_email, $subject, $message, $headers);
        
        $message_success = "Complaint submitted successfully!";
    } else {
        $message_error = "Error occurred: " . mysqli_error($conn);
    }
}

// Fetch categories for dropdown
$categories_result = mysqli_query($conn, "SELECT * FROM categories");
if (!$categories_result) {
    die("Error fetching categories: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Student Dashboard - Hostel Complaint System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<h2>Student Dashboard</h2>

<?php 
if (isset($message_success)) echo "<p style='color:green;'>$message_success</p>";
if (isset($message_error)) echo "<p style='color:red;'>$message_error</p>";
?>

<form method="POST" enctype="multipart/form-data">
  <textarea name="complaint" rows="5" cols="40" placeholder="Enter your complaint" required></textarea><br><br>

  <select name="category_id" required>
    <option value="">Select Category</option>
    <?php
    while($cat = mysqli_fetch_assoc($categories_result)) {
        echo "<option value='".$cat['id']."'>".$cat['name']."</option>";
    }
    ?>
  </select><br><br>

  <input type="file" name="attachment" accept="image/*,application/pdf"><br><br>
  <button type="submit">Submit Complaint</button>
</form>

<h3>Your Complaints</h3>
<table border="1" cellpadding="8" cellspacing="0">
<tr><th>ID</th><th>Complaint</th><th>Category</th><th>Status</th><th>Remarks</th><th>Attachment</th></tr>
<?php
$uid = $_SESSION['id'];
$complaints_query = "
    SELECT complaints.*, categories.name AS category_name 
    FROM complaints 
    LEFT JOIN categories ON complaints.category_id = categories.id 
    WHERE user_id='$uid'";
$res = mysqli_query($conn, $complaints_query);

if (!$res) {
    die("Database query failed: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($res)) {
    echo "<tr>
        <td>{$row['id']}</td>
        <td>" . htmlspecialchars($row['complaint']) . "</td>
        <td>" . htmlspecialchars($row['category_name']) . "</td>
        <td>" . htmlspecialchars($row['status']) . "</td>
        <td>" . nl2br(htmlspecialchars($row['remarks'])) . "</td>
        <td>";
    if ($row['attachment']) {
        echo '<a href="'.$row['attachment'].'" target="_blank">View</a>';
    } else {
        echo 'No attachment';
    }
    echo "</td></tr>";
}
?>
</table>

<br><a href="logout.php" class="logout-button">Logout</a>
</body>
</html>

<?php
include("db.php");
session_start();
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'admin') {
    header("location:index.php");
    exit;
}

// Handle status update and remarks
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $new_remarks = trim($_POST['remarks']);

    // Fetch existing remarks
    $result = mysqli_query($conn, "SELECT remarks FROM complaints WHERE id='$id'");
    $row = mysqli_fetch_assoc($result);
    $existing_remarks = $row['remarks'];

    // Append new remarks with timestamp if not empty
    if (!empty($new_remarks)) {
        $timestamp = date("Y-m-d H:i:s");
        $combined_remarks = $existing_remarks ? $existing_remarks . "\n[" . $timestamp . "] " . $new_remarks : "[" . $timestamp . "] " . $new_remarks;
    } else {
        $combined_remarks = $existing_remarks;
    }

    // Update status and remarks
    $update_query = "UPDATE complaints SET status='$status', remarks='" . mysqli_real_escape_string($conn, $combined_remarks) . "' WHERE id='$id'";
    mysqli_query($conn, $update_query);

    // Send email notification to user
    $user_result = mysqli_query($conn, "SELECT email FROM users JOIN complaints ON users.id = complaints.user_id WHERE complaints.id = '$id'");
    $user_row = mysqli_fetch_assoc($user_result);
    if ($user_row) {
        $to = $user_row['email'];
        $subject = "Your complaint status updated";
        $message = "Your complaint ID $id status has been updated to $status.\nRemarks:\n" . $combined_remarks;
        $headers = "From: no-reply@yourdomain.com"; // Replace with your actual email
        mail($to, $subject, $message, $headers);
    }
}

// Fetch all complaints with user and category info
$result = mysqli_query($conn, "
    SELECT complaints.*, categories.name AS category_name, users.email 
    FROM complaints 
    LEFT JOIN categories ON complaints.category_id = categories.id 
    JOIN users ON complaints.user_id = users.id
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Hostel Complaint System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<h2>Admin Dashboard</h2>
<table border="1" cellpadding="8" cellspacing="0">
<tr>
  <th>ID</th>
  <th>Student Email</th>
  <th>Complaint</th>
  <th>Category</th>
  <th>Status</th>
  <th>Remarks</th>
  <th>Attachment</th>
  <th>Action</th>
</tr>
<?php while ($row = mysqli_fetch_assoc($result)) { ?>
<tr>
  <td><?php echo $row['id']; ?></td>
  <td><?php echo htmlspecialchars($row['email']); ?></td>
  <td><?php echo htmlspecialchars($row['complaint']); ?></td>
  <td><?php echo htmlspecialchars($row['category_name']); ?></td>
  <td><?php echo htmlspecialchars($row['status']); ?></td>
  <td style="white-space: pre-wrap;"><?php echo htmlspecialchars($row['remarks']); ?></td>
  <td>
    <?php
    if (!empty($row['attachment'])) {
        echo '<a href="'.htmlspecialchars($row['attachment']).'" target="_blank">View</a>';
    } else {
        echo 'No attachment';
    }
    ?>
  </td>
  <td>
    <form method="POST" style="margin:0;">
      <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
      <select name="status">
        <option <?php if($row['status']=='Pending') echo 'selected'; ?>>Pending</option>
        <option <?php if($row['status']=='Resolved') echo 'selected'; ?>>Resolved</option>
      </select><br><br>
      <textarea name="remarks" rows="3" cols="30" placeholder="Enter remarks"></textarea><br><br>
      <button type="submit" name="update">Update</button>
    </form>
  </td>
</tr>
<?php } ?>
</table>

<br><a href="logout.php" class="logout-button">Logout</a>
</body>
</html>

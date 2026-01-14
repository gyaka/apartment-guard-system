<?php
session_start();
include 'database.php'; // Include database connection
include 'phpqrcode/qrlib.php'; // Include the PHPQRCode library

// Ensure the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Check if the form is submitted to create a new resident
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $owner_name = $_POST['owner_name'];
    $address = $_POST['address'];
    $phone_number = $_POST['phone_number'];
    $password = $_POST['password'];
    
    // Validate form data (you can add more validations as needed)
    if (empty($owner_name) || empty($address) || empty($phone_number) || empty($password)) {
        $error = "All fields are required.";
    } else {
        // Hash the password before storing it
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Generate QR Code data (use a combination of resident data or unique ID)
        $qr_code_data = $owner_name . '-' . $phone_number; // Or generate a unique ID
        $qr_code_file = 'qr_codes/' . uniqid('resident_', true) . '.png'; // Generate unique QR code filename

        // Create the QR code
        QRcode::png($qr_code_data, $qr_code_file);

        // Save resident details into the 'users' table, including the QR code path and role
        $stmt = $conn->prepare("INSERT INTO users (owner_name, address, phone_number, password, qr_code, qr_data, role) VALUES (?, ?, ?, ?, ?, ?, 'resident')");
        $stmt->bind_param("ssssss", $owner_name, $address, $phone_number, $hashed_password, $qr_code_file, $qr_code_data);

        if ($stmt->execute()) {
            // Redirect or show success message
            $success_message = "Resident account created successfully.";
        } else {
            $error = "Error creating resident account.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="styles.css">

    <title>Create Resident</title>
</head>
<body>
    <h1>Create Resident Account</h1>

    <!-- Display error or success message -->
    <?php
    if (isset($error)) {
        echo "<p style='color: red;'>$error</p>";
    }
    if (isset($success_message)) {
        echo "<p style='color: green;'>$success_message</p>";
    }
    ?>

    <!-- Resident creation form -->
    <form method="POST" action="create_resident.php">
        <label for="owner_name">Owner Name:</label>
        <input type="text" id="owner_name" name="owner_name" required><br><br>

        <label for="address">Address:</label>
        <input type="text" id="address" name="address" required><br><br>

        <label for="phone_number">Phone Number:</label>
        <input type="text" id="phone_number" name="phone_number" required><br><br>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required><br><br>

        <input type="submit" value="Create Resident">
    </form>

    <nav>
        <a href="admin.php">Back to Admin Dashboard</a>
    </nav>
</body>
</html>

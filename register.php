<?php
session_start();
include 'database.php';

// Ensure only admins can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Check if the user already exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE address = ? AND phone_number = ?");
    $stmt->bind_param("ss", $address, $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "A user with this address and phone number already exists.";
    } else {
        // Hash the password for secure storage
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert the new user into the database
        $stmt = $conn->prepare("INSERT INTO users (address, phone_number, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $address, $phone, $hashed_password, $role);

        if ($stmt->execute()) {
            $success = "User registered successfully.";
        } else {
            $error = "Error registering user. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
</head>
<body>
    <h1>Register New User</h1>

    <!-- Display success or error messages -->
    <?php if (isset($success)) echo "<p style='color: green;'>$success</p>"; ?>
    <?php if (isset($error)) echo "<p style='color: red;'>$error</p>"; ?>

    <form method="POST">
        <label for="address">Address:</label>
        <input type="text" id="address" name="address" required>
        <br>

        <label for="phone">Phone Number:</label>
        <input type="text" id="phone" name="phone" required>
        <br>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
        <br>

        <label for="role">Role:</label>
        <select id="role" name="role" required>
            <option value="resident">Resident</option>
            <option value="admin">Admin</option>
        </select>
        <br>

        <button type="submit">Register</button>
    </form>
    <form action="login.php" method="GET">
    <button type="submit">Go to Login</button>
</form>

    <!-- Back button for navigation -->
    <a href="admin.php">Back to Dashboard</a>
</body>
</html>

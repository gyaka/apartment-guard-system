<?php
session_start();
include 'database.php';

// Handle login if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = $_POST['address']; // Required address input
    $owner_name = $_POST['owner_name']; // Owner name input
    $phone = $_POST['phone']; // Phone number input
    $password = $_POST['password']; // Password input

    // Prepare and execute query to find user by address, owner name, and phone number
    $stmt = $conn->prepare("SELECT * FROM users WHERE address = ? AND owner_name = ? AND phone_number = ?");
    $stmt->bind_param("sss", $address, $owner_name, $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify the password
        if (password_verify($password, $user['password'])) {
            // Set session variables for logged-in user
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['address'] = $user['address'];
            $_SESSION['phone'] = $user['phone_number'];
            $_SESSION['owner_name'] = $user['owner_name'];

            // Redirect to the appropriate dashboard based on user role
            if ($user['role'] == 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: resident.php");
            }
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "No user found with this address, owner name, and phone number.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="styles.css">
    <title>Login</title>
</head>
<body>
    <h1>Login</h1>

    <!-- Display error message if login fails -->
    <?php if (isset($error)) echo "<p style='color: red;'>$error</p>"; ?>

    <form method="POST">
        <label for="address">Address:</label>
        <input type="text" id="address" name="address" >
        <br>

        <label for="owner_name">Owner Name:</label>
        <input type="text" id="owner_name" name="owner_name" required>
        <br>

        <label for="phone">Phone Number:</label>
        <input type="text" id="phone" name="phone" required>
        <br>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
        <br>

        <button type="submit">Login</button>
    </form>
</body>
</html>

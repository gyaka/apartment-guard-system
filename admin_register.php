<?php
include('database.php'); // Include the database connection file

if (isset($_POST['submit'])) {
    $owner_name = $_POST['owner_name']; // The owner's name
    $address = $_POST['address'];
    $phone_number = $_POST['phone_number'];
    $password = $_POST['password']; // The password entered by the admin
    $role = 'admin'; // Set the role to 'admin'

    // Hash the password before storing it
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert the admin's data into the `users` table with the role set to 'admin'
    $query = "INSERT INTO users (owner_name, address, phone_number, password, role) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssss", $owner_name, $address, $phone_number, $hashed_password, $role); // Bind parameters

    if ($stmt->execute()) {
        echo "Admin registered successfully!";
    } else {
        echo "Error registering admin: " . $stmt->error;
    }
}
?>

<!-- HTML Form to collect registration data -->
<link rel="stylesheet" type="text/css" href="styles.css">

<form method="POST" action="admin_register.php">
    <label for="owner_name">Owner Name:</label>
    <input type="text" id="owner_name" name="owner_name" required><br>

    <label for="address">Address:</label>
    <input type="text" id="address" name="address" required><br>

    <label for="phone_number">Phone Number:</label>
    <input type="text" id="phone_number" name="phone_number" required><br>

    <label for="password">Password:</label>
    <input type="password" id="password" name="password" required><br>

    <button type="submit" name="submit">Register</button>
    <br>
    <a href="admin.php" style="text-decoration: none; padding: 10px 20px; background-color: #28a745; color: white; border-radius: 5px; display: inline-block;">Go to admin dashboard</a>

</form>


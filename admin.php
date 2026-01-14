<?php
session_start();
include 'database.php'; // Ensure this includes the correct database connection

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Variables for success and error messages
$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from the form and sanitize inputs
    $visitor_name = htmlspecialchars($_POST['visitor_name']);
    $address = htmlspecialchars($_POST['address']);
    $phone = htmlspecialchars($_POST['phone']);
    $owner_name = htmlspecialchars($_POST['owner_name']);
    $plate_number = htmlspecialchars($_POST['plate_number']);

    // Validate inputs
    if (empty($visitor_name) || empty($address) || empty($phone) || empty($owner_name) || empty($plate_number)) {
        $error = "All fields are required.";
    } else {
        // Generate unique QR code content
        $qr_code_content = uniqid('visitor_');

        // Generate the QR data (JSON encoded)
        $qr_data = json_encode([
            'visitor_name' => $visitor_name,
            'plate_number' => $plate_number,
            'qr_code' => $qr_code_content
        ]);

        // Path to save the QR code
        $qr_code_path = "qr_codes/$qr_code_content.png";

        // Generate QR Code using the phpqrcode library
        include 'phpqrcode/qrlib.php'; // Ensure this library is available
        if (!file_exists('qr_codes')) {
            mkdir('qr_codes', 0777, true); // Create the folder if it doesn't exist
        }
        QRcode::png($qr_data, $qr_code_path); // Save the QR code as a PNG image

        // Save visitor details to the database
        $stmt = $conn->prepare("INSERT INTO visitors (visitor_name, address, phone, owner_name, plate_number, qr_code, qr_data) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $visitor_name, $address, $phone, $owner_name, $plate_number, $qr_code_content, $qr_data);

        if ($stmt->execute()) {
            $success = "QR Code generated successfully!";
        } else {
            $error = "Error generating QR Code: " . $stmt->error;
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
    
    <title>Admin Dashboard</title>
</head>
<body>
    <h1>Welcome, Admin!</h1>
    <nav>
        <a href="admin.php">Dashboard</a>
        <a href="view_records.php">View Records</a>
        <a href="scan_qr.php">Scan QR Code</a>
        <a href="logout.php">Logout</a>
    </nav>

    <!-- Success or Error message -->
    <?php if ($success): ?>
        <p style="color: green;"><?php echo $success; ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p style="color: red;"><?php echo $error; ?></p>
    <?php endif; ?>

    <br><br><br><br><br><br><br><h2>Generate Visitor QR Code</h2>
    <form method="POST">
        <label for="visitor_name">Visitor Name:</label>
        <input type="text" id="visitor_name" name="visitor_name" required>
        <br>
        <label for="address">Address:</label>
        <input type="text" id="address" name="address" required>
        <br>
        <label for="phone">Phone:</label>
        <input type="text" id="phone" name="phone" required>
        <br>
        <label for="owner_name">Owner Name:</label>
        <input type="text" id="owner_name" name="owner_name" required>
        <br>
        <label for="plate_number">Plate Number:</label>
        <input type="text" id="plate_number" name="plate_number" required>
        <br>
        <button type="submit">Generate QR Code</button>
    </form>

    <?php if (isset($qr_code_path) && file_exists($qr_code_path)): ?>
        <h3>Generated QR Code</h3>
        <img src="<?php echo $qr_code_path; ?>" alt="Visitor QR Code">
    <?php endif; ?>

    <h2>Admin Actions</h2>
    <ul>
        
       <strong> <a  href="register.php" class="back-button"> Admin Register</a></strong>

        <li><a href="create_resident.php">Create Resident Account</a></li> <!-- Link to create resident account -->
    </ul>

</body>
</html>

<?php
session_start();
include 'database.php'; // Include database connection

// Ensure the user is logged in and has the 'resident' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'resident') {
    header("Location: login.php");
    exit();
}

// Fetch resident details from the 'users' table using the user ID
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $resident = $result->fetch_assoc();
} else {
    $error = "Resident not found.";
}

// Handle Visitor QR Code generation
$success = null;
$error_visitor = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get visitor data
    $visitor_name = htmlspecialchars($_POST['visitor_name']);
    $address = htmlspecialchars($_POST['address']);
    $phone = htmlspecialchars($_POST['phone']);
    $owner_name = htmlspecialchars($_POST['owner_name']);
    $plate_number = htmlspecialchars($_POST['plate_number']);

    // Validate inputs
    if (empty($visitor_name) || empty($address) || empty($phone) || empty($owner_name) || empty($plate_number)) {
        $error_visitor = "All fields are required.";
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
            $error_visitor = "Error generating QR Code: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard</title>
    <link rel="stylesheet" type="text/css" href="styles.css">
</head>
<body>
    <h1>Resident Dashboard</h1>

    <!-- Display error message if resident is not found -->
    <?php if (isset($error)) echo "<p style='color: red;'>$error</p>"; ?>

    <h2>Resident Details</h2>
    <p><strong>Owner Name:</strong> <?php echo htmlspecialchars($resident['owner_name']); ?></p>
    <p><strong>Address:</strong> <?php echo htmlspecialchars($resident['address']); ?></p>
    <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($resident['phone_number']); ?></p>

    <!-- Display QR Code -->
    <?php if (!empty($resident['qr_code'])): ?>
        <h3>Resident QR Code</h3>
        <img src="<?php echo htmlspecialchars($resident['qr_code']); ?>" alt="Resident QR Code">
    <?php else: ?>
        <p>No QR code available for this resident.</p>
    <?php endif; ?>

    <!-- Generate Visitor QR Code Form -->
    <h2>Generate Visitor QR Code</h2>
    <?php if (isset($success)): ?>
        <p style="color: green;"><?php echo $success; ?></p>
    <?php endif; ?>
    <?php if (isset($error_visitor)): ?>
        <p style="color: red;"><?php echo $error_visitor; ?></p>
    <?php endif; ?>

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
        <input type="text" id="owner_name" name="owner_name" value="<?php echo htmlspecialchars($resident['owner_name']); ?>" required>
        <br>
        <label for="plate_number">Plate Number:</label>
        <input type="text" id="plate_number" name="plate_number" required>
        <br>
        <button type="submit">Generate QR Code</button>
    </form>

    <!-- Display the generated QR code -->
    <?php if (isset($qr_code_path) && file_exists($qr_code_path)): ?>
        <h3>Generated QR Code</h3>
        <img src="<?php echo $qr_code_path; ?>" alt="Visitor QR Code">
    <?php endif; ?>

    <nav>
        <a href="logout.php">Logout</a>
    </nav>
</body>
</html>

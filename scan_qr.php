<?php
session_start();
include 'database.php'; // Include database connection

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$qr_code = null;
$message = null;
$qr_data = null;
$check_in_data = null;
$type = null;  // Define type for resident or visitor

// Check if QR code is submitted
if (isset($_POST['qr_code'])) {
    $qr_code = $_POST['qr_code'];

    // Check for resident in the users table
    $stmt = $conn->prepare("SELECT * FROM users WHERE qr_data = ?");
    $stmt->bind_param("s", $qr_code);
    $stmt->execute();
    $resident = $stmt->get_result()->fetch_assoc();

    if ($resident) {
        // Resident found
        $qr_data = $resident['qr_data'];
        $name = $resident['owner_name'];
        $type = $resident['role'];

        // Check if resident is already checked in
        $stmt = $conn->prepare("SELECT * FROM checkins WHERE qr_data = ? AND status = 'Checked In'");
        $stmt->bind_param("s", $qr_data);
        $stmt->execute();
        $checkin_record = $stmt->get_result()->fetch_assoc();

        if ($checkin_record) {
            // Handle check-out for resident and save it to checkouts table
            $check_out_time = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO checkouts (qr_data, user_id, name, type, checkout_time) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sisss", $qr_data, $resident['id'], $name, $type, $check_out_time);
            $stmt->execute();

            $message = "Resident checked out successfully.";

            // Show resident details after check-out
            $check_in_data = [
                'ID' => $resident['id'],
                'Address' => $resident['address'],
                'Phone Number' => $resident['phone_number'],
                'Owner Name' => $name,
                'Status' => 'Checked Out'
            ];
        } else {
            // Handle check-in for resident
            $check_in_time = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO checkins (qr_data, user_id, name, type, checkin_time, status) VALUES (?, ?, ?, ?, ?, 'Checked In')");
            $stmt->bind_param("sisss", $qr_data, $resident['id'], $name, $type, $check_in_time);
            $stmt->execute();

            $message = "Resident checked in successfully!";

            // Show resident details after check-in
            $check_in_data = [
                'ID' => $resident['id'],
                'Address' => $resident['address'],
                'Phone Number' => $resident['phone_number'],
                'Owner Name' => $name,
                'Status' => 'Checked In'
            ];
        }
    } else {
        // Check for visitor in the visitors table
        $stmt = $conn->prepare("SELECT * FROM visitors WHERE qr_data = ?");
        $stmt->bind_param("s", $qr_code);
        $stmt->execute();
        $visitor = $stmt->get_result()->fetch_assoc();

        if ($visitor) {
            // Visitor found
            $qr_data = $visitor['qr_data'];
            $name = $visitor['visitor_name'];
            $type = 'visitor';

            // Check if visitor is already checked in
            $stmt = $conn->prepare("SELECT * FROM checkins WHERE qr_data = ? AND status = 'Checked In'");
            $stmt->bind_param("s", $qr_data);
            $stmt->execute();
            $checkin_record = $stmt->get_result()->fetch_assoc();

            if ($checkin_record) {
                // Handle check-out for visitor and save it to checkouts table
                $check_out_time = date('Y-m-d H:i:s');
                $stmt = $conn->prepare("INSERT INTO checkouts (qr_data, visitor_id, name, type, checkout_time) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sisss", $qr_data, $visitor['id'], $name, $type, $check_out_time);
                $stmt->execute();

                // Now update visitor status to 'Checked Out' in visitors table
                $stmt = $conn->prepare("UPDATE visitors SET status = 'Checked Out' WHERE qr_data = ?");
                $stmt->bind_param("s", $qr_data);
                $stmt->execute();

                $message = "Visitor checked out successfully and updated record.";

                // Show visitor details after check-out
                $check_in_data = [
                    'ID' => $visitor['id'],
                    'Plate Number' => $visitor['plate_number'],
                    'Status' => 'Checked Out'
                ];
            } else {
                // Handle check-in for visitor
                $check_in_time = date('Y-m-d H:i:s');
                $stmt = $conn->prepare("INSERT INTO checkins (qr_data, visitor_id, name, type, checkin_time, status) VALUES (?, ?, ?, ?, ?, 'Checked In')");
                $stmt->bind_param("sisss", $qr_data, $visitor['id'], $name, $type, $check_in_time);
                $stmt->execute();

                // Update visitor status to 'Checked In'
                $stmt = $conn->prepare("UPDATE visitors SET status = 'Checked In' WHERE qr_data = ?");
                $stmt->bind_param("s", $qr_data);
                $stmt->execute();

                $message = "Visitor checked in successfully!";

                // Show visitor details after check-in
                $check_in_data = [
                    'ID' => $visitor['id'],
                    'Plate Number' => $visitor['plate_number'],
                    'Status' => 'Checked In'
                ];
            }
        } else {
            $message = "QR Code not found in records.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<link rel="stylesheet" type="text/css" href="styles.css">

<head>
    <title>QR Code Check-in/Check-out</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        #qrForm {
            margin-bottom: 20px;
        }
        #scan-result {
            margin-top: 10px;
            font-size: 16px;
            color: #4caf50;
        }
        .info-box {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
    </style>
</head>
<body>
    <h1>QR Code Check-in/Check-out</h1>

    <form id="qrForm" method="POST">
        <label for="qr_code">Scan QR Code:</label>
        <input type="text" name="qr_code" id="qr_code" required>
        <button type="submit">Submit</button>
    </form>

    <div id="scan-result"></div>

    <?php if ($message): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if ($check_in_data): ?>
        <div class="info-box">
            <h3>Details for QR Code: <?php echo htmlspecialchars($qr_code); ?></h3>
            <?php
                foreach ($check_in_data as $key => $value) {
                    echo "<p><strong>{$key}:</strong> " . htmlspecialchars($value) . "</p>";
                }
            ?>
        </div>
    <?php endif; ?>

    <a href="admin.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4caf50; color: white; text-decoration: none; border-radius: 5px;">Go Back to Admin Dashboard</a>

    <script>
        // Capture QR code input
        document.getElementById('qr_code').addEventListener('input', function (event) {
            const qrCode = event.target.value.trim();
            if (qrCode.length > 0) {
                document.getElementById('scan-result').textContent = 'QR Code detected. Please submit to process.';
            }
        });
    </script>
</body>
</html>

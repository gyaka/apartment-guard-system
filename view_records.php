<?php
session_start();
include 'database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get filter parameters
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filter_name = isset($_GET['name']) ? $_GET['name'] : '';

// Build the base query
$where_conditions = [];
$params = [];
$param_types = "";

// Query to fetch check-in and check-out records
if ($role == 'admin') {
    // Admin sees all check-ins and check-outs
    $query = "SELECT c.qr_data, c.user_id, c.visitor_id, c.name AS checkin_name, c.type AS checkin_type, c.checkin_time, c.status AS checkin_status, 
              co.name AS checkout_name, co.type AS checkout_type, co.checkout_time, co.status AS checkout_status
              FROM checkins c
              LEFT JOIN checkouts co ON c.qr_data = co.qr_data";
} else {
    // Residents see their own check-in/out records
    $query = "SELECT c.qr_data, c.user_id, c.visitor_id, c.name AS checkin_name, c.type AS checkin_type, c.checkin_time, c.status AS checkin_status, 
              co.name AS checkout_name, co.type AS checkout_type, co.checkout_time, co.status AS checkout_status
              FROM checkins c
              LEFT JOIN checkouts co ON c.qr_data = co.qr_data";
    $where_conditions[] = "c.user_id = ?";
    $params[] = $user_id;
    $param_types .= "i";
}

// Apply filters
if (!empty($filter_type)) {
    $where_conditions[] = "c.type = ?";
    $params[] = $filter_type;
    $param_types .= "s";
}

if (!empty($filter_status)) {
    if ($filter_status == 'checked_in') {
        $where_conditions[] = "co.checkout_time IS NULL";
    } elseif ($filter_status == 'checked_out') {
        $where_conditions[] = "co.checkout_time IS NOT NULL";
    }
}

if (!empty($filter_date_from)) {
    $where_conditions[] = "DATE(c.checkin_time) >= ?";
    $params[] = $filter_date_from;
    $param_types .= "s";
}

if (!empty($filter_date_to)) {
    $where_conditions[] = "DATE(c.checkin_time) <= ?";
    $params[] = $filter_date_to;
    $param_types .= "s";
}

if (!empty($filter_name)) {
    $where_conditions[] = "c.name LIKE ?";
    $params[] = "%" . $filter_name . "%";
    $param_types .= "s";
}

// Add WHERE clause if conditions exist
if (count($where_conditions) > 0) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY c.checkin_time DESC";

$stmt = $conn->prepare($query);

// Bind parameters if any
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="styles.css">

    <title>View Records</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .back-button {
            margin: 10px 5px 10px 0;
            padding: 8px 16px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }
        .back-button:hover {
            background-color: #0056b3;
        }
        .filter-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .filter-group input,
        .filter-group select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .filter-button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        .filter-button.apply {
            background-color: #28a745;
            color: white;
        }
        .filter-button.apply:hover {
            background-color: #218838;
        }
        .filter-button.clear {
            background-color: #6c757d;
            color: white;
        }
        .filter-button.clear:hover {
            background-color: #5a6268;
        }
        .record-count {
            margin: 10px 0;
            font-weight: bold;
            color: #333;
        }
        .no-records {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        .export-button {
            margin: 10px 5px 10px 0;
            padding: 8px 16px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .export-button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <h1>View Check-In and Check-Out Records</h1>

    <!-- Navigation buttons -->
    <a href="<?php echo ($role == 'admin') ? 'admin.php' : 'resident.php'; ?>" class="back-button">Back to Dashboard</a>
    <a href="logout.php" class="back-button">Logout</a>

    <!-- Filter Form -->
    <div class="filter-container">
        <h3>Filter Records</h3>
        <form method="GET" action="" class="filter-form">
            <div class="filter-group">
                <label for="type">Type:</label>
                <select name="type" id="type">
                    <option value="">All Types</option>
                    <option value="admin" <?php echo ($filter_type == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    <option value="resident" <?php echo ($filter_type == 'resident') ? 'selected' : ''; ?>>Resident</option>
                    <option value="visitor" <?php echo ($filter_type == 'visitor') ? 'selected' : ''; ?>>Visitor</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="status">Status:</label>
                <select name="status" id="status">
                    <option value="">All Status</option>
                    <option value="checked_in" <?php echo ($filter_status == 'checked_in') ? 'selected' : ''; ?>>Checked In</option>
                    <option value="checked_out" <?php echo ($filter_status == 'checked_out') ? 'selected' : ''; ?>>Checked Out</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="name">Name:</label>
                <input type="text" name="name" id="name" placeholder="Search by name" value="<?php echo htmlspecialchars($filter_name); ?>">
            </div>

            <div class="filter-group">
                <label for="date_from">Date From:</label>
                <input type="date" name="date_from" id="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
            </div>

            <div class="filter-group">
                <label for="date_to">Date To:</label>
                <input type="date" name="date_to" id="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
            </div>

            <div class="filter-buttons">
                <button type="submit" class="filter-button apply">Apply Filters</button>
                <button type="button" class="filter-button clear" onclick="window.location.href='view_records.php'">Clear Filters</button>
            </div>
        </form>
    </div>

    <!-- Record Count -->
    <div class="record-count">
        Total Records Found: <?php echo $result->num_rows; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>QR Code</th>
                <th>User ID</th>
                <th>Visitor ID</th>
                <th>Check-In Name</th>
                <th>Check-In Type</th>
                <th>Check-In Time</th>
                <th>Check-In Status</th>
                <th>Check-Out Name</th>
                <th>Check-Out Type</th>
                <th>Check-Out Time</th>
                <th>Check-Out Status</th>
                <th>Current Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0) { ?>
                <?php while ($row = $result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['qr_data']); ?></td>
                        <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['visitor_id'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['checkin_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['checkin_type']); ?></td>
                        <td><?php echo htmlspecialchars($row['checkin_time']); ?></td>
                        <td><?php echo htmlspecialchars($row['checkin_status']); ?></td>
                        <td><?php echo htmlspecialchars($row['checkout_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['checkout_type'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['checkout_time'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['checkout_status'] ?? 'N/A'); ?></td>
                        <td>
                            <?php 
                                // Check if there's a check-out time, then display status
                                if ($row['checkout_time']) {
                                    echo "<span style='color: #dc3545; font-weight: bold;'>Checked Out</span>";
                                } else {
                                    echo "<span style='color: #28a745; font-weight: bold;'>Checked In</span>";
                                }
                            ?>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="12" class="no-records">No records found matching your criteria.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</body>
</html>

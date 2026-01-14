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

// Check if QR code is submitted
if (isset($_POST['qr_code'])) {
    $qr_code = $_POST['qr_code'];

    // Check the residents table
    $stmt = $conn->prepare("SELECT * FROM residents WHERE qr_data = ?");
    $stmt->bind_param("s", $qr_code);
    $stmt->execute();
    $resident = $stmt->get_result()->fetch_assoc();

    if ($resident) {
        $message = "Resident found! Status: " . $resident['status'];
    } else {
        // Check the visitors table
        $stmt = $conn->prepare("SELECT * FROM visitors WHERE qr_data = ?");
        $stmt->bind_param("s", $qr_code);
        $stmt->execute();
        $visitor = $stmt->get_result()->fetch_assoc();

        if ($visitor) {
            if ($visitor['status'] === 'Checked In') {
                // Delete visitor record after check-out
                $stmt = $conn->prepare("DELETE FROM visitors WHERE qr_data = ?");
                $stmt->bind_param("s", $qr_code);
                $stmt->execute();
                $message = "Visitor checked out and record deleted.";
            } else {
                // Update visitor status to checked in
                $stmt = $conn->prepare("UPDATE visitors SET status = 'Checked In' WHERE qr_data = ?");
                $stmt->bind_param("s", $qr_code);
                $stmt->execute();
                $message = "Visitor checked in successfully!";
            }
        } else {
            $message = "QR Code not found in records.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>QR Code Scanner</title>
    <script src="https://unpkg.com/html5-qrcode/minified/html5-qrcode.min.js"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        #drop-area {
            width: 300px;
            height: 200px;
            border: 2px dashed #ccc;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #999;
            cursor: pointer;
            margin-top: 20px;
        }
        #drop-area.dragover {
            border-color: #4caf50;
            color: #4caf50;
        }
        #preview {
            margin-top: 20px;
            max-width: 100%;
            max-height: 300px;
            display: none;
        }
        #scan-result {
            margin-top: 10px;
            font-size: 16px;
            color: #4caf50;
        }
    </style>
</head>
<body>
    <h1>QR Code Scanner</h1>
    <form id="qrForm" method="POST">
        <input type="hidden" name="qr_code" id="qr_code">
    </form>

    <div id="drop-area">Click or Drag and Drop QR Code Image Here</div>
    <input type="file" id="file-input" accept="image/*" style="display: none;">
    <img id="preview" alt="QR Code Preview">
    <div id="scan-result"></div>

    <?php if ($message): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <a href="admin.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4caf50; color: white; text-decoration: none; border-radius: 5px;">Go Back to Admin Dashboard</a>

    <script>
        const dropArea = document.getElementById('drop-area');
        const fileInput = document.getElementById('file-input');
        const preview = document.getElementById('preview');
        const scanResult = document.getElementById('scan-result');

        dropArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropArea.classList.add('dragover');
        });

        dropArea.addEventListener('dragleave', () => {
            dropArea.classList.remove('dragover');
        });

        dropArea.addEventListener('drop', (e) => {
            e.preventDefault();
            dropArea.classList.remove('dragover');
            const file = e.dataTransfer.files[0];
            if (file) {
                processFile(file);
            }
        });

        dropArea.addEventListener('click', () => {
            fileInput.click();
        });

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                processFile(file);
            }
        });

        const processFile = (file) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.src = e.target.result;
                preview.style.display = 'block';
                scanResult.textContent = 'Scanning...';

                Html5Qrcode.scanFile(file, true)
                    .then(decodedText => {
                        scanResult.textContent = `QR Code: ${decodedText}`;
                        document.getElementById('qr_code').value = decodedText;
                        document.getElementById('qrForm').submit();
                    })
                    .catch(err => {
                        scanResult.textContent = 'Error scanning QR Code.';
                        console.error(err);
                    });
            };
            reader.readAsDataURL(file);
        };
    </script>
</body>
</html>

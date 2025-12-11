<?php
session_start();
require_once 'connect.php'; 

// 1. ตรวจสอบสิทธิ์ (ต้อง Login ก่อน)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. ตรวจสอบว่ามี ID ส่งมาไหม
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = $_GET['id'];
$message = '';

// 3. บันทึกข้อมูลเมื่อกดปุ่ม Update (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับค่าแค่รายละเอียดเท่านั้น (ตัดสถานะออก)
    $description = trim($_POST['description']);

    // คำสั่ง SQL Update (อัปเดตเฉพาะ Description)
    $sql_update = "UPDATE tickets SET description = ? WHERE id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql_update)) {
        // ผูกตัวแปร: s=string, i=integer
        mysqli_stmt_bind_param($stmt, "si", $description, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "<script>
                    alert('อัปเดตรายละเอียดเรียบร้อย!');
                    window.location.href = 'index.php';
                  </script>";
            exit;
        } else {
            $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . mysqli_error($conn) . "</div>";
        }
        mysqli_stmt_close($stmt);
    }
}

// 4. ดึงข้อมูลเดิมมาแสดง
$sql = "SELECT * FROM tickets WHERE id = ?";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $ticket = mysqli_fetch_assoc($result);
    
    // ถ้าหาไม่เจอ
    if (!$ticket) {
        echo "<script>alert('ไม่พบข้อมูลรายการนี้'); window.location.href='index.php';</script>";
        exit;
    }
    mysqli_stmt_close($stmt);
}

// ฟังก์ชันแปลงสถานะเป็นข้อความภาษาไทย
function getStatusLabel($status) {
    switch ($status) {
        case 'Pending': return 'รอดำเนินการ';
        case 'In Progress': return 'กำลังดำเนินการ';
        case 'Resolved': return 'เสร็จสิ้น';
        default: return $status;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลแจ้งซ่อม | IT Support</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Sarabun', sans-serif; background-color: #f8f9fa; } 
        .form-control:read-only { background-color: #e9ecef; cursor: not-allowed; }
    </style>
</head>
<body>
    
    <!-- Navbar (เหมือนหน้า Index) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i>IT Support</a>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i>แก้ไขรายการแจ้งซ่อม #<?php echo $ticket['id']; ?></h5>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php echo $message; ?>
                        
                        <form method="POST">
                            
                            <!-- ส่วนข้อมูล Read-only (ดูได้อย่างเดียว) -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label text-muted small fw-bold">ผู้แจ้ง</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($ticket['reporter_name']); ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted small fw-bold">วันที่แจ้ง</label>
                                    <input type="text" class="form-control" value="<?php echo date("d/m/Y H:i", strtotime($ticket['created_at'])); ?>" readonly>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">อุปกรณ์ / ปัญหา</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($ticket['device_name']); ?>" readonly>
                            </div>

                            <!-- ส่วนสถานะ (แก้ไขเป็น Read-only) -->
                            <div class="mb-3">
                                <label class="form-label fw-bold text-dark">สถานะงานซ่อม</label>
                                <input type="text" class="form-control fw-bold <?php echo ($ticket['status'] == 'Resolved') ? 'text-success' : 'text-primary'; ?>" 
                                       value="<?php echo getStatusLabel($ticket['status']); ?>" readonly>
                                <div class="form-text text-muted">* สถานะจะถูกอัปเดตโดยเจ้าหน้าที่เท่านั้น</div>
                            </div>
                            
                            <hr class="my-4 text-muted">

                            <!-- ส่วนที่แก้ไขได้ (รายละเอียด) -->
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark">รายละเอียด / ข้อมูลเพิ่มเติม <span class="text-danger">*</span></label>
                                <textarea name="description" rows="6" class="form-control" required placeholder="ระบุรายละเอียดเพิ่มเติม..." ><?php echo htmlspecialchars($ticket['description']); ?></textarea>
                                <div class="form-text">คุณสามารถแก้ไข หรือเพิ่มรายละเอียดของปัญหาได้ที่นี่</div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-light text-secondary px-4 me-md-2">ยกเลิก</a>
                                <button type="submit" class="btn btn-primary px-4 fw-bold">
                                    <i class="fa-solid fa-save me-2"></i>บันทึกข้อมูล
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
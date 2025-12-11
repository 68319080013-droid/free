<?php
session_start();
require_once 'connect.php'; // เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล

// 1. ตรวจสอบสิทธิ์ (ต้อง Login ก่อน)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. ตรวจสอบว่ามี ID ส่งมาหรือไม่
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = $_GET['id'];
$message = '';

// 3. ส่วนการบันทึกข้อมูล (เมื่อกดปุ่ม Update)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $description = trim($_POST['description']);
    // $technician_note = $_POST['technician_note']; // (เผื่ออนาคตถ้ามีช่องหมายเหตุช่าง)

    $sql_update = "UPDATE tickets SET status = ?, description = ? WHERE id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql_update)) {
        mysqli_stmt_bind_param($stmt, "ssi", $status, $description, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "<script>
                    alert('อัปเดตสถานะเรียบร้อย!');
                    window.location.href = 'index.php';
                  </script>";
            exit;
        } else {
            $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . mysqli_error($conn) . "</div>";
        }
        mysqli_stmt_close($stmt);
    }
}

// 4. ดึงข้อมูลปัจจุบันมาแสดงในฟอร์ม
$sql = "SELECT * FROM tickets WHERE id = ?";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $ticket = mysqli_fetch_assoc($result);
    
    if (!$ticket) {
        die("ไม่พบข้อมูลรายการแจ้งซ่อม ID: " . htmlspecialchars($id));
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไข/อัปเดตสถานะ | IT Support</title>
    <!-- ใช้ Bootstrap 5 เพื่อให้เข้ากับหน้า index.php -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f8f9fa; }
        .card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .form-label { font-weight: 500; color: #555; }
    </style>
</head>
<body>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                
                <div class="card border-0">
                    <div class="card-header bg-primary text-white p-4 rounded-top-4">
                        <h4 class="mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>อัปเดตสถานะแจ้งซ่อม #<?php echo $ticket['id']; ?></h4>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php echo $message; ?>

                        <form method="POST" action="">
                            
                            <!-- ข้อมูล Read-only (แก้ไขไม่ได้) -->
                            <div class="mb-3">
                                <label class="form-label">ผู้แจ้ง</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($ticket['reporter_name']); ?>" readonly>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">อุปกรณ์ / ปัญหา</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($ticket['device_name']); ?>" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">วันที่แจ้ง</label>
                                <input type="text" class="form-control bg-light" value="<?php echo date("d/m/Y H:i", strtotime($ticket['created_at'])); ?>" readonly>
                            </div>

                            <hr class="my-4">

                            <!-- ส่วนที่แก้ไขได้ -->
                            <div class="mb-3">
                                <label for="status" class="form-label text-primary">สถานะงานซ่อม</label>
                                <select name="status" id="status" class="form-select form-select-lg border-primary">
                                    <option value="Pending" <?php echo ($ticket['status'] == 'Pending') ? 'selected' : ''; ?>>🕒 Pending (รอดำเนินการ)</option>
                                    <option value="In Progress" <?php echo ($ticket['status'] == 'In Progress') ? 'selected' : ''; ?>>🔧 In Progress (กำลังดำเนินการ)</option>
                                    <option value="Resolved" <?php echo ($ticket['status'] == 'Resolved') ? 'selected' : ''; ?>>✅ Resolved (เสร็จสิ้น)</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label">รายละเอียด / หมายเหตุเพิ่มเติม</label>
                                <textarea name="description" id="description" rows="5" class="form-control"><?php echo htmlspecialchars($ticket['description']); ?></textarea>
                                <div class="form-text text-muted">คุณสามารถอัปเดตรายละเอียด หรือเพิ่มบันทึกการซ่อมลงในช่องนี้ได้</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fa-solid fa-save me-2"></i>บันทึกการเปลี่ยนแปลง
                                </button>
                                <a href="index.php" class="btn btn-light text-secondary">ยกเลิก / กลับหน้าหลัก</a>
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
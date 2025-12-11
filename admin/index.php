<?php
session_start();

// ตรวจสอบว่า Login หรือยัง
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'connect.php';

// --- ส่วนดึงข้อมูลสถิติ (Dashboard) ---
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
FROM tickets";
$result_stats = mysqli_query($conn, $sql_stats);
$stats = mysqli_fetch_assoc($result_stats);

$total_tickets = $stats['total'] ?? 0;
$pending_tickets = $stats['pending'] ?? 0;
$process_tickets = $stats['processing'] ?? 0;
$resolved_tickets = $stats['resolved'] ?? 0;
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการแจ้งซ่อม | IT Support</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f8f9fa; }
        .card-stat { transition: transform 0.2s; border: none; border-radius: 12px; }
        .card-stat:hover { transform: translateY(-5px); }
        .table-custom th { background-color: #f1f5f9; font-weight: 600; color: #475569; }
        .table-custom td { vertical-align: middle; }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="fa-solid fa-screwdriver-wrench me-2"></i>IT Support</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3 d-none d-md-block">สวัสดี, <?php echo $_SESSION['fullname']; ?></span>
                <a href="logout.php" class="btn btn-light btn-sm text-primary fw-bold">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        
        <!-- Dashboard Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="card card-stat shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">งานทั้งหมด</h6>
                        <h3 class="mb-0 fw-bold text-dark"><?php echo $total_tickets; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-stat shadow-sm h-100 border-start border-4 border-warning">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">รอดำเนินการ</h6>
                        <h3 class="mb-0 fw-bold text-warning"><?php echo $pending_tickets; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-stat shadow-sm h-100 border-start border-4 border-info">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">กำลังซ่อม</h6>
                        <h3 class="mb-0 fw-bold text-info"><?php echo $process_tickets; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-stat shadow-sm h-100 border-start border-4 border-success">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">เสร็จสิ้น</h6>
                        <h3 class="mb-0 fw-bold text-success"><?php echo $resolved_tickets; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0 fw-bold text-gray-800">รายการแจ้งซ่อมล่าสุด</h4>
            <a href="form_ticket.php" class="btn btn-primary shadow-sm">
                <i class="fa-solid fa-plus me-2"></i>เปิดใบงานใหม่
            </a>
        </div>

        <!-- Table Card -->
        <div class="card shadow-sm border-0 overflow-hidden rounded-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-custom mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>อุปกรณ์/ปัญหา</th>
                                <th>ผู้แจ้ง</th>
                                <th>สถานะ</th>
                                <th>วันที่แจ้ง</th>
                                <th class="text-end pe-4">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT * FROM tickets ORDER BY created_at DESC";
                            $result = mysqli_query($conn, $sql);

                            if (mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    // แปลงสถานะเป็น Badge
                                    $status_badge = '';
                                    switch ($row['status']) {
                                        case 'Pending':
                                            $status_badge = '<span class="badge bg-warning text-dark"><i class="fa-regular fa-clock me-1"></i>รอดำเนินการ</span>';
                                            break;
                                        case 'In Progress':
                                            $status_badge = '<span class="badge bg-info text-dark"><i class="fa-solid fa-screwdriver-wrench me-1"></i>กำลังดำเนินการ</span>';
                                            break;
                                        case 'Resolved':
                                            $status_badge = '<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>เสร็จสิ้น</span>';
                                            break;
                                        default:
                                            $status_badge = '<span class="badge bg-secondary">' . htmlspecialchars($row['status']) . '</span>';
                                    }
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold text-secondary">#<?php echo $row['id']; ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?php echo htmlspecialchars($row['device_name']); ?></div>
                                    <div class="text-muted small text-truncate" style="max-width: 200px;">
                                        <?php echo htmlspecialchars($row['description']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($row['reporter_name']); ?></td>
                                <td><?php echo $status_badge; ?></td>
                                <td class="text-muted small">
                                    <?php echo date("d/m/Y H:i", strtotime($row['created_at'])); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <!-- ปุ่มแก้ไข -->
                                    <a href="edit_ticket.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary rounded-circle me-1" title="แก้ไขสถานะ">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <!-- ปุ่มลบ -->
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger rounded-circle" 
                                       onclick="return confirm('⚠️ คุณแน่ใจหรือไม่ที่จะลบรายการนี้?\nการกระทำนี้ไม่สามารถย้อนกลับได้');" 
                                       title="ลบข้อมูล">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php 
                                } 
                            } else {
                                echo "<tr><td colspan='6' class='text-center py-5 text-muted'>ยังไม่มีรายการแจ้งซ่อม</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>
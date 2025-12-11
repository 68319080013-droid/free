<?php
session_start();
require_once 'connect.php';

// 1. ตรวจสอบสิทธิ์ Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. รับค่าการค้นหาและตัวกรอง
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// 3. สร้าง SQL Query แบบ Dynamic
$sql = "SELECT * FROM tickets WHERE 1=1";

// ถ้ามีการค้นหา
if (!empty($search)) {
    $search_esc = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (device_name LIKE '%$search_esc%' 
              OR reporter_name LIKE '%$search_esc%' 
              OR description LIKE '%$search_esc%')";
}

// ถ้ามีการเลือกสถานะ
if (!empty($status_filter)) {
    $status_esc = mysqli_real_escape_string($conn, $status_filter);
    $sql .= " AND status = '$status_esc'";
}

$sql .= " ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการแจ้งซ่อมทั้งหมด | IT Support</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f8f9fa; }
        .table-custom th { background-color: #f1f5f9; font-weight: 600; color: #475569; }
        .table-custom td { vertical-align: middle; }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-screwdriver-wrench me-2"></i>IT Support</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3 d-none d-md-block">สวัสดี, <?php echo $_SESSION['fullname']; ?></span>
                <a href="logout.php" class="btn btn-light btn-sm text-primary fw-bold">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-0 fw-bold text-gray-800"><i class="fa-solid fa-list-ul me-2"></i>รายการแจ้งซ่อมทั้งหมด</h4>
                <p class="text-muted small mb-0">จัดการและตรวจสอบสถานะงานซ่อมทั้งหมดในระบบ</p>
            </div>
            <a href="form_ticket.php" class="btn btn-primary shadow-sm">
                <i class="fa-solid fa-plus me-2"></i>เปิดใบงานใหม่
            </a>
        </div>

        <!-- Search & Filter Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body bg-white rounded-3">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="ค้นหาชื่ออุปกรณ์, ผู้แจ้ง หรือรายละเอียด..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">-- สถานะทั้งหมด --</option>
                            <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>🕒 รอดำเนินการ</option>
                            <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>🔧 กำลังดำเนินการ</option>
                            <option value="Resolved" <?php echo $status_filter == 'Resolved' ? 'selected' : ''; ?>>✅ เสร็จสิ้น</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">ค้นหา</button>
                    </div>
                </form>
            </div>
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
                            if (mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    // Status Badge Logic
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
                                    <div class="text-muted small text-truncate" style="max-width: 250px;">
                                        <?php echo htmlspecialchars($row['description']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded-circle p-2 me-2 text-primary">
                                            <i class="fa-regular fa-user"></i>
                                        </div>
                                        <?php echo htmlspecialchars($row['reporter_name']); ?>
                                    </div>
                                </td>
                                <td><?php echo $status_badge; ?></td>
                                <td class="text-muted small">
                                    <?php echo date("d/m/Y H:i", strtotime($row['created_at'])); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <a href="edit_ticket.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="แก้ไข">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           onclick="return confirm('⚠️ ยืนยันการลบรายการนี้?');" 
                                           title="ลบ">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                } 
                            } else {
                                echo "<tr><td colspan='6' class='text-center py-5 text-muted'><i class='fa-solid fa-inbox fa-3x mb-3 d-block opacity-25'></i>ไม่พบรายการแจ้งซ่อม</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="card-footer bg-white py-3">
                <div class="small text-muted">
                    แสดงผลทั้งหมด <?php echo mysqli_num_rows($result); ?> รายการ
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-link text-decoration-none text-secondary"><i class="fa-solid fa-arrow-left me-1"></i> กลับหน้า Dashboard</a>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>
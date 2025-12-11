<?php
session_start();

// ตรวจสอบว่า Login หรือยัง ถ้ายังให้เด้งไปหน้า login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'connect.php';

// --- ส่วนดึงข้อมูลสถิติ (Statistics) ---

// 1. จำนวนงานทั้งหมด
$sql_total = "SELECT COUNT(*) as count FROM tickets";
$result_total = mysqli_query($conn, $sql_total);
$row_total = mysqli_fetch_assoc($result_total);
$total_tickets = $row_total['count'];

// 2. งานรอดำเนินการ (Pending)
$sql_pending = "SELECT COUNT(*) as count FROM tickets WHERE status = 'Pending'";
$result_pending = mysqli_query($conn, $sql_pending);
$row_pending = mysqli_fetch_assoc($result_pending);
$pending_tickets = $row_pending['count'];

// 3. กำลังดำเนินการ (In Progress)
$sql_process = "SELECT COUNT(*) as count FROM tickets WHERE status = 'In Progress'";
$result_process = mysqli_query($conn, $sql_process);
$row_process = mysqli_fetch_assoc($result_process);
$process_tickets = $row_process['count'];

// 4. เสร็จสิ้น (Resolved)
$sql_done = "SELECT COUNT(*) as count FROM tickets WHERE status = 'Resolved'";
$result_done = mysqli_query($conn, $sql_done);
$row_done = mysqli_fetch_assoc($result_done);
$done_tickets = $row_done['count'];

// --- ส่วนดึงข้อมูลล่าสุด 5 รายการ ---
$sql_recent = "SELECT * FROM tickets ORDER BY created_at DESC LIMIT 5";
$result_recent = mysqli_query($conn, $sql_recent);

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Support Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f3f6f9;
        }
        .navbar-brand {
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 24px;
        }
        .table-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .status-badge {
            font-size: 0.85rem;
            padding: 0.4em 0.8em;
            border-radius: 20px;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-headset me-2"></i>IT Support System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <span class="text-white-50">สวัสดี, <?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User'; ?></span>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="btn btn-outline-light btn-sm px-3 rounded-pill">ออกจากระบบ</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        
        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">Dashboard ภาพรวม</h2>
                <p class="text-muted">สถานะงานซ่อมบำรุงประจำวัน</p>
            </div>
            <a href="form_ticket.php" class="btn btn-primary shadow-sm rounded-pill px-4">
                <i class="fas fa-plus me-2"></i>แจ้งซ่อมใหม่
            </a>
        </div>

        <!-- Stats Cards Row -->
        <div class="row g-4 mb-5">
            <!-- Card 1: Total -->
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card bg-white h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">งานทั้งหมด</h6>
                            <h3 class="fw-bold mb-0"><?php echo $total_tickets; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Card 2: Pending -->
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card bg-white h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">รอดำเนินการ</h6>
                            <h3 class="fw-bold mb-0"><?php echo $pending_tickets; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: In Progress -->
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card bg-white h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">กำลังซ่อม</h6>
                            <h3 class="fw-bold mb-0"><?php echo $process_tickets; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 4: Resolved -->
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card bg-white h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">เสร็จสิ้น</h6>
                            <h3 class="fw-bold mb-0"><?php echo $done_tickets; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Tickets Table -->
        <div class="row">
            <div class="col-12">
                <div class="card table-card">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-secondary"><i class="fas fa-list me-2"></i>รายการแจ้งซ่อมล่าสุด</h5>
                        <a href="all_tickets.php" class="btn btn-sm btn-outline-secondary rounded-pill">ดูทั้งหมด</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="ps-4">ID</th>
                                        <th>อุปกรณ์</th>
                                        <th>ผู้แจ้ง</th>
                                        <th>รายละเอียด</th>
                                        <th>สถานะ</th>
                                        <th>วันที่แจ้ง</th>
                                        <th class="text-end pe-4">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if (mysqli_num_rows($result_recent) > 0) {
                                        while($row = mysqli_fetch_assoc($result_recent)) { 
                                            // กำหนดสีของ Badge ตามสถานะ
                                            $status_color = 'bg-secondary';
                                            $status_text = $row['status'];
                                            if ($row['status'] == 'Pending') {
                                                $status_color = 'bg-warning text-dark';
                                                $status_text = 'รอดำเนินการ';
                                            } elseif ($row['status'] == 'In Progress') {
                                                $status_color = 'bg-info text-dark';
                                                $status_text = 'กำลังซ่อม';
                                            } elseif ($row['status'] == 'Resolved') {
                                                $status_color = 'bg-success';
                                                $status_text = 'เสร็จสิ้น';
                                            }
                                    ?>
                                    <tr>
                                        <td class="ps-4 fw-bold">#<?php echo $row['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="bg-light rounded p-2 me-2 text-secondary">
                                                    <i class="fas fa-desktop"></i>
                                                </div>
                                                <span class="fw-medium"><?php echo htmlspecialchars($row['device_name']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['reporter_name']); ?></td>
                                        <td class="text-muted text-truncate" style="max-width: 200px;">
                                            <?php echo htmlspecialchars($row['description']); ?>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $status_color; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo date("d/m/Y H:i", strtotime($row['created_at'])); ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="edit_ticket.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary rounded-circle" title="แก้ไข">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php 
                                        } 
                                    } else {
                                        echo "<tr><td colspan='7' class='text-center py-4 text-muted'>ยังไม่มีรายการแจ้งซ่อม</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// ปิดการเชื่อมต่อฐานข้อมูล
mysqli_close($conn);
?>
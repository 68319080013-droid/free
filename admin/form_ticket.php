<?php
session_start();
require_once 'connect.php'; 

// ตรวจสอบสิทธิ์การเข้าใช้งาน (ถ้าไม่ได้ Login ให้เด้งไปหน้า Login)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับค่าจากฟอร์ม
    $reporter_name = trim($_POST['reporter_name']);
    $device_name = trim($_POST['device_name']);
    
    // --- จุดที่แก้ไข (ป้องกัน Error Undefined array key) ---
    // ใช้ ?? 'Medium' เพื่อบอกว่าถ้าหา priority ไม่เจอ ให้ใช้ค่า 'Medium' แทน
    $priority = $_POST['priority'] ?? 'Medium'; 
    
    $raw_description = trim($_POST['description']);
    
    // รวม Priority ไว้ใน Description เพราะใน DB ไม่มีช่อง priority
    $description = "[ความเร่งด่วน: " . $priority . "]\n" . $raw_description;
    
    $status = 'Pending';
    $user_id = $_SESSION['user_id']; 

    if (!empty($reporter_name) && !empty($device_name) && !empty($raw_description)) {
        
        // SQL Insert (ตัด column priority ออก เพราะไม่มีใน DB)
        $sql = "INSERT INTO tickets (user_id, reporter_name, device_name, description, status, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";

        if ($stmt = mysqli_prepare($conn, $sql)) {
            // ผูกตัวแปร: i=int (user_id), s=string (อื่นๆ)
            mysqli_stmt_bind_param($stmt, "issss", $user_id, $reporter_name, $device_name, $description, $status);

            if (mysqli_stmt_execute($stmt)) {
                echo "<script>
                        alert('บันทึกข้อมูลเรียบร้อย!');
                        window.location.href = 'index.php';
                      </script>";
                exit;
            } else {
                echo "<script>alert('เกิดข้อผิดพลาด Database: " . mysqli_error($conn) . "');</script>";
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "<script>alert('เกิดข้อผิดพลาด SQL Prepare: " . mysqli_error($conn) . "');</script>";
        }
    } else {
        echo "<script>alert('กรุณากรอกข้อมูลให้ครบถ้วน');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แบบฟอร์มแจ้งซ่อมอุปกรณ์ | IT Support</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <style>
        body { font-family: 'Sarabun', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-xl shadow-lg overflow-hidden">
        <!-- Header -->
        <div class="bg-blue-600 p-6 text-center">
            <div class="mx-auto bg-white/20 w-16 h-16 rounded-full flex items-center justify-center mb-4 backdrop-blur-sm">
                <i class="fa-solid fa-screwdriver-wrench text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-white mb-2">แจ้งซ่อมอุปกรณ์</h1>
            <p class="text-blue-100 text-sm">กรอกข้อมูลปัญหาที่พบเพื่อเปิดใบงาน</p>
        </div>

        <form class="p-6 space-y-4" method="POST" action="">
            
            <!-- ชื่อผู้แจ้ง -->
            <div>
                <label class="block text-gray-700 text-sm font-semibold mb-2" for="reporter_name">ชื่อผู้แจ้ง</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-regular fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="reporter_name" name="reporter_name" 
                        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition" 
                        placeholder="ระบุชื่อ-นามสกุลของคุณ" required 
                        value="<?php echo isset($_SESSION['fullname']) ? $_SESSION['fullname'] : ''; ?>">
                </div>
            </div>

            <!-- ชื่ออุปกรณ์ -->
            <div>
                <label class="block text-gray-700 text-sm font-semibold mb-2" for="device_name">ชื่ออุปกรณ์ / รหัสทรัพย์สิน</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-desktop text-gray-400"></i>
                    </div>
                    <input type="text" id="device_name" name="device_name" 
                        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition" 
                        placeholder="เช่น Printer, คอมพิวเตอร์ HR, จอภาพ" required>
                </div>
            </div>

            <!-- ความเร่งด่วน (ต้องมี name="priority") -->
            <div>
                <label class="block text-gray-700 text-sm font-semibold mb-2" for="priority">ความเร่งด่วน</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-circle-exclamation text-gray-400"></i>
                    </div>
                    <select id="priority" name="priority" 
                        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition appearance-none bg-white">
                        <option value="Low">Low - ต่ำ</option>
                        <option value="Medium" selected>Medium - ปกติ</option>
                        <option value="High">High - ด่วน</option>
                        <option value="Critical">Critical - ด่วนที่สุด</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                        <i class="fa-solid fa-chevron-down text-gray-400 text-xs"></i>
                    </div>
                </div>
            </div>

            <!-- รายละเอียด -->
            <div>
                <label class="block text-gray-700 text-sm font-semibold mb-2" for="description">รายละเอียดปัญหา</label>
                <textarea id="description" name="description" rows="4" 
                    class="w-full p-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition" 
                    placeholder="อธิบายอาการที่พบอย่างละเอียด..." required></textarea>
            </div>

            <!-- Submit Button -->
            <button type="submit" 
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg shadow transition duration-200 flex items-center justify-center gap-2">
                <i class="fa-regular fa-paper-plane"></i>
                ส่งแจ้งซ่อม
            </button>
            
            <a href="index.php" class="block text-center text-sm text-gray-500 mt-2 hover:text-gray-700">กลับไปหน้าหลัก</a>
        </form>

        <!-- Footer -->
        <div class="bg-gray-50 p-4 border-t border-gray-100 text-center">
            <p class="text-xs text-gray-500">หากมีข้อสงสัยติดต่อ IT Support โทร 1234</p>
        </div>
    </div>

</body>
</html>
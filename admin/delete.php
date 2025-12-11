<?php
session_start();
require_once 'connect.php';

// 1. ตรวจสอบสิทธิ์ Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. (Optional) ตรวจสอบสิทธิ์ Admin
// ถ้าต้องการให้ "เฉพาะ Admin เท่านั้น" ที่ลบได้ ให้เอาเครื่องหมาย /* และ */ ด้านล่างนี้ออก
/*
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>
            alert('คุณไม่มีสิทธิ์ลบรายการนี้ (เฉพาะผู้ดูแลระบบ)');
            window.location.href = 'index.php';
          </script>";
    exit;
}
*/

// 3. รับค่า ID และทำการลบ
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // คำสั่ง SQL ลบข้อมูล
    $sql = "DELETE FROM tickets WHERE id = ?";

    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            // ลบสำเร็จ
            echo "<script>
                    alert('ลบรายการเรียบร้อยแล้ว');
                    window.location.href = 'index.php';
                  </script>";
        } else {
            // แจ้ง Error Database
            echo "<script>
                    alert('เกิดข้อผิดพลาด: " . mysqli_error($conn) . "');
                    window.location.href = 'index.php';
                  </script>";
        }
        mysqli_stmt_close($stmt);
    }
} else {
    // ถ้าไม่มี ID ส่งมา ให้กลับหน้าหลัก
    header("Location: index.php");
}

mysqli_close($conn);
?>
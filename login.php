<?php
session_start();
require_once 'connect.php'; // เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล

$error_message = '';

// ตรวจสอบเมื่อมีการกด Submit Form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error_message = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } else {
        // เพิ่ม role ในการ SELECT
        $sql = "SELECT id, username, password, fullname, role FROM users WHERE username = ?";
        
        // เตรียม Statement
        if ($stmt = mysqli_prepare($conn, $sql)) {
            // ผูกค่าตัวแปร (s = string)
            mysqli_stmt_bind_param($stmt, "s", $username);
            
            // ประมวลผล
            if (mysqli_stmt_execute($stmt)) {
                // เก็บผลลัพธ์
                $result = mysqli_stmt_get_result($stmt);
                
                // ตรวจสอบว่าเจอ user หรือไม่
                if ($result->num_rows == 1) {
                    $users = mysqli_fetch_assoc($result);
                    
                    // ตรวจสอบรหัสผ่าน
                    if (password_verify($password, $users['password'])) {
                        // Login สำเร็จ
                        $_SESSION['user_id'] = $users['id'];
                        $_SESSION['fullname'] = $users['fullname'];
                        $_SESSION['role'] = $users['role']; // เก็บ Role ลง Session
                        
                        // ตรวจสอบ Role เพื่อ Redirect ไปยังหน้าที่ถูกต้อง
                        if ($users['role'] == 'admin') {
                            header("Location: admin/index.php");
                        } else {
                            header("Location: index.php");
                        }
                        exit();
                    } else {
                        $error_message = "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง";
                    }
                } else {
                    $error_message = "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง";
                }
            } else {
                $error_message = "เกิดข้อผิดพลาดในการดึงข้อมูล";
            }
            
            // ปิด Statement
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "เกิดข้อผิดพลาดในคำสั่ง SQL: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | System Login</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts (Prompt) -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background: linear-gradient(135deg, #ece9e6 0%, #ffffff 100%); /* พื้นหลังสีขาว-เทา ดูคลีน */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            background: #ffffff;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .login-header {
            background-color: #2c3e50; /* สีน้ำเงินเข้ม ดูเป็นทางการ */
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        .login-header h4 {
            font-weight: 600;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }

        .login-header p {
            font-size: 0.9rem;
            opacity: 0.8;
            margin: 0;
            font-weight: 300;
        }

        .login-body {
            padding: 40px;
        }

        .form-floating > .form-control {
            border-radius: 10px;
            border: 1px solid #dee2e6;
        }

        .form-floating > .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(44, 62, 80, 0.15);
            border-color: #2c3e50;
        }

        .btn-login {
            background-color: #2c3e50;
            border-color: #2c3e50;
            color: white;
            border-radius: 10px;
            padding: 12px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-login:hover {
            background-color: #34495e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 62, 80, 0.2);
        }

        .input-group-text {
            background-color: transparent;
            border-right: none;
        }
        
        .error-alert {
            border-radius: 10px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card">
                <div class="login-header">
                    <h4>WELCOME BACK</h4>
                    <p>เข้าสู่ระบบเพื่อจัดการข้อมูล</p>
                </div>
                <div class="login-body">
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger error-alert d-flex align-items-center mb-4" role="alert">
                            <i class="bi bi-exclamation-circle-fill me-2"></i>
                            <div><?php echo $error_message; ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                        <div class="mb-4">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                                <label for="username"><i class="bi bi-person me-2"></i>ชื่อผู้ใช้งาน</label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                                <label for="password"><i class="bi bi-lock me-2"></i>รหัสผ่าน</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember">
                                <label class="form-check-label text-secondary small" for="remember">
                                    จดจำฉันไว้
                                </label>
                            </div>
                            <a href="#" class="text-decoration-none small text-muted">ลืมรหัสผ่าน?</a>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-login btn-lg">
                                เข้าสู่ระบบ
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-footer bg-white text-center py-3 border-0">
                    <small class="text-muted">&copy; 2024 Your Company Name</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
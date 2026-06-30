<?php
session_start();
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../includes/connect.php';
require_once __DIR__ . '/../mail/sendmail.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['UserID'])) {
    header('Location: ../login.php');
    exit();
}

$current_user_id = $_SESSION['user']['UserID'];

// Lấy thông tin user
$sql = "SELECT * FROM Users WHERE UserID = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $current_user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: ../login.php?error=account_not_found');
    exit();
}

$errors = [];
$success = false;
$step = $_SESSION['edit_email_step'] ?? 1; // 1: Nhập email mới, 2: Xác nhận OTP

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Xử lý đổi email
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kiểm tra CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Yêu cầu không hợp lệ. Vui lòng thử lại.';
    } else {
        // BƯỚC 1: Gửi OTP xác nhận email mới
        if (isset($_POST['send_otp_email'])) {
            $new_email = trim($_POST['new_email'] ?? '');
            
            if (empty($new_email)) {
                $errors[] = 'Vui lòng nhập email mới.';
            } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email không hợp lệ.';
            } elseif ($new_email === $user['Email']) {
                $errors[] = 'Email mới trùng với email hiện tại.';
            } else {
                // Kiểm tra email đã tồn tại chưa
                $check_stmt = $conn->prepare("SELECT UserID FROM Users WHERE Email = ? AND UserID != ?");
                $check_stmt->bind_param("ss", $new_email, $current_user_id);
                $check_stmt->execute();
                if ($check_stmt->get_result()->num_rows > 0) {
                    $errors[] = 'Email này đã được sử dụng bởi tài khoản khác.';
                } else {
                    // Tạo OTP
                    $otp = random_int(100000, 999999);
                    $_SESSION['edit_email_otp'] = $otp;
                    $_SESSION['edit_email_otp_expiry'] = time() + 300; // 5 phút
                    $_SESSION['edit_email_new'] = $new_email;
                    $_SESSION['edit_email_step'] = 2;
                    $step = 2;
                    
                    // Gửi OTP qua email
                    $mailer = new Mailer();
                    $tieude = "Xác nhận đổi email - VNB SHOP";
                    $noidung = "<p>Xin chào <b>{$user['Ten']}</b>,</p>
                                <p>Bạn đã yêu cầu đổi email từ <b>{$user['Email']}</b> sang <b>{$new_email}</b>.</p>
                                <p>Mã OTP để xác nhận là: <b style='font-size:20px;color:#d9534f;'>$otp</b></p>
                                <p>Mã có hiệu lực trong 5 phút.</p>
                                <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.</p>";
                    try {
                        $mailer->dathang($tieude, $noidung, $new_email);
                        $errors[] = 'Mã OTP đã được gửi đến email mới của bạn. Vui lòng kiểm tra hộp thư (cả spam).';
                        $errors = array_diff($errors, ['Mã OTP đã được gửi đến email mới của bạn. Vui lòng kiểm tra hộp thư (cả spam).']);
                        $success_msg = ' Mã OTP đã được gửi đến email mới của bạn. Vui lòng kiểm tra hộp thư (cả spam).';
                    } catch (Exception $e) {
                        $errors[] = 'Không thể gửi OTP. Vui lòng thử lại sau.';
                        unset($_SESSION['edit_email_otp'], $_SESSION['edit_email_otp_expiry'], $_SESSION['edit_email_new'], $_SESSION['edit_email_step']);
                        $step = 1;
                    }
                }
                $check_stmt->close();
            }
        }
        
        // BƯỚC 2: Xác nhận OTP và cập nhật email
        if (isset($_POST['verify_otp_email'])) {
            $otp_input = trim($_POST['otp'] ?? '');
            
            if (empty($otp_input)) {
                $errors[] = 'Vui lòng nhập mã OTP.';
            } elseif (!isset($_SESSION['edit_email_otp'])) {
                $errors[] = 'OTP không hợp lệ hoặc đã hết hạn. Vui lòng bắt đầu lại.';
                unset($_SESSION['edit_email_step']);
                $step = 1;
            } elseif (time() > $_SESSION['edit_email_otp_expiry']) {
                $errors[] = 'OTP đã hết hạn. Vui lòng bắt đầu lại.';
                unset($_SESSION['edit_email_otp'], $_SESSION['edit_email_otp_expiry'], $_SESSION['edit_email_new'], $_SESSION['edit_email_step']);
                $step = 1;
            } elseif ($otp_input != $_SESSION['edit_email_otp']) {
                $errors[] = 'Mã OTP không đúng.';
            } else {
                // Cập nhật email mới
                $new_email = $_SESSION['edit_email_new'];
                $update_stmt = $conn->prepare("UPDATE Users SET Email = ? WHERE UserID = ?");
                $update_stmt->bind_param("ss", $new_email, $current_user_id);
                
                if ($update_stmt->execute()) {
                    // Cập nhật session
                    $_SESSION['user']['Email'] = $new_email;
                    
                    // Xóa session OTP
                    unset($_SESSION['edit_email_otp'], $_SESSION['edit_email_otp_expiry'], $_SESSION['edit_email_new'], $_SESSION['edit_email_step']);
                    $step = 1;
                    $success = true;
                    $success_msg = 'Đã đổi email thành công!';
                } else {
                    $errors[] = 'Lỗi cập nhật email: ' . $conn->error;
                }
                $update_stmt->close();
            }
        }
        
        // XỬ LÝ CẬP NHẬT THÔNG TIN CÁ NHÂN (Họ, Tên, SDT, Địa chỉ, Avatar)
        if (isset($_POST['update_profile'])) {
            $ho = trim($_POST['Ho'] ?? '');
            $ten = trim($_POST['Ten'] ?? '');
            $sdt = trim($_POST['SDT'] ?? '');
            $diachi = trim($_POST['DiaChi'] ?? '');
            
            // Validate
            if (empty($ho) || empty($ten)) {
                $errors[] = 'Họ và tên không được để trống.';
            }
            
            if (empty($sdt)) {
                $errors[] = 'Số điện thoại không được để trống.';
            } elseif (!preg_match('/^0[0-9]{9}$/', $sdt)) {
                $errors[] = 'Số điện thoại không hợp lệ (10 số, bắt đầu bằng 0).';
            }
            
            if (empty($diachi)) {
                $errors[] = 'Địa chỉ không được để trống.';
            }
            
            // Xử lý upload avatar
            $avatar = $user['Avatar'];
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                
                if (in_array($file_ext, $allowed)) {
                    $uploadDir = __DIR__ . '/../images/avatars/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                    
                    $newFileName = 'user_' . $current_user_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                    $uploadPath = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadPath)) {
                        if (!empty($user['Avatar']) && $user['Avatar'] != 'default.jpg' && file_exists($uploadDir . $user['Avatar'])) {
                            unlink($uploadDir . $user['Avatar']);
                        }
                        $avatar = $newFileName;
                    } else {
                        $errors[] = 'Không thể upload ảnh.';
                    }
                } else {
                    $errors[] = 'Chỉ chấp nhận JPG, PNG, GIF.';
                }
            }
            
            if (empty($errors)) {
                $sql_update = "UPDATE Users SET Ho = ?, Ten = ?, SDT = ?, DiaChi = ?, Avatar = ?, NgayCapNhat = NOW() WHERE UserID = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("ssssss", $ho, $ten, $sdt, $diachi, $avatar, $current_user_id);
                
                if ($stmt_update->execute()) {
                    $_SESSION['user']['Ho'] = $ho;
                    $_SESSION['user']['Ten'] = $ten;
                    $_SESSION['user']['SDT'] = $sdt;
                    $_SESSION['user']['DiaChi'] = $diachi;
                    $_SESSION['user']['Avatar'] = $avatar;
                    
                    $user['Ho'] = $ho;
                    $user['Ten'] = $ten;
                    $user['SDT'] = $sdt;
                    $user['DiaChi'] = $diachi;
                    $user['Avatar'] = $avatar;
                    
                    $success = true;
                    $success_msg = 'Cập nhật thông tin thành công!';
                } else {
                    $errors[] = 'Lỗi database: ' . $conn->error;
                }
                $stmt_update->close();
            }
        }
        
        // Hủy bỏ đổi email
        if (isset($_POST['cancel_email'])) {
            unset($_SESSION['edit_email_otp'], $_SESSION['edit_email_otp_expiry'], $_SESSION['edit_email_new'], $_SESSION['edit_email_step']);
            $step = 1;
        }
    }
}

// Hiển thị dữ liệu
$ho_display = htmlspecialchars($user['Ho'] ?? '');
$ten_display = htmlspecialchars($user['Ten'] ?? '');
$sdt_display = htmlspecialchars($user['SDT'] ?? '');
$diachi_display = htmlspecialchars($user['DiaChi'] ?? '');
$email_display = htmlspecialchars($user['Email'] ?? '');
$avatar_file = !empty($user['Avatar']) && $user['Avatar'] != 'default.jpg' ? $user['Avatar'] : 'default.jpg';
$avatar_url = '../images/avatars/' . $avatar_file;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh sửa hồ sơ - ShopVNB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .edit-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .edit-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .edit-body {
            padding: 40px;
        }
        .avatar-preview {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            display: inline-block;
            width: 100%;
        }
        .avatar-preview img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
        }
        .upload-btn {
            position: absolute;
            bottom: 5px;
            right: calc(50% - 75px);
            background: #667eea;
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 2px solid white;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
        }
        .form-control:focus {
            border-color: #667eea;
            outline: none;
        }
        .btn-submit, .btn-email {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-email {
            background: #28a745;
            color: white;
        }
        .btn-email:hover {
            background: #218838;
        }
        .btn-cancel {
            background: #6c757d;
            color: white;
            margin-top: 10px;
        }
        .btn-cancel:hover {
            background: #5a6268;
        }
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
        .info-box {
            background: #e7f3ff;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        .back-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e1e5e9;
        }
        .readonly-email {
            background: #f8f9fa;
            cursor: not-allowed;
        }
        .email-section {
            border-bottom: 2px solid #e1e5e9;
            padding-bottom: 25px;
            margin-bottom: 25px;
        }
        hr {
            margin: 25px 0;
        }
    </style>
</head>
<body>
<div class="edit-container">
    <div class="edit-header">
        <h2><i class="bi bi-person-circle me-2"></i>Chỉnh sửa hồ sơ</h2>
        <p>User ID: <strong><?= htmlspecialchars($current_user_id) ?></strong></p>
    </div>
    
    <div class="edit-body">
        <?php if (isset($success_msg)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php foreach ($errors as $err): ?>
                    <div><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- PHẦN ĐỔI EMAIL -->
        <div class="email-section">
            <h5 class="mb-3"><i class="bi bi-envelope-fill text-primary"></i> Đổi email</h5>
            <div class="form-group">
                <label>Email hiện tại</label>
                <input type="email" class="form-control" value="<?= $email_display ?>" readonly style="background:#f8f9fa;">
            </div>
            
            <?php if ($step == 1): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="form-group">
                        <label>Email mới *</label>
                        <input type="email" name="new_email" class="form-control" required placeholder="Nhập email mới">
                    </div>
                    <button type="submit" name="send_otp_email" class="btn-email">
                        <i class="bi bi-send"></i> Gửi mã xác nhận
                    </button>
                </form>
            <?php elseif ($step == 2): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    Mã OTP đã được gửi đến email: <strong><?= htmlspecialchars($_SESSION['edit_email_new'] ?? '') ?></strong>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="form-group">
                        <label>Nhập mã OTP</label>
                        <input type="text" name="otp" class="form-control" required placeholder="6 chữ số" maxlength="6">
                    </div>
                    <button type="submit" name="verify_otp_email" class="btn-email">
                        <i class="bi bi-check-lg"></i> Xác nhận đổi email
                    </button>
                    <button type="submit" name="cancel_email" class="btn-submit btn-cancel" style="margin-top: 10px;">
                        <i class="bi bi-x-lg"></i> Hủy bỏ
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <hr>
        
        <!-- PHẦN CẬP NHẬT THÔNG TIN CÁ NHÂN -->
        <h5 class="mb-3"><i class="bi bi-person-badge text-primary"></i> Cập nhật thông tin cá nhân</h5>
        
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="update_profile" value="1">
            
            <div class="avatar-preview">
                <img src="<?= $avatar_url ?>" id="avatarPreview" alt="Avatar">
                <label class="upload-btn">
                    <i class="bi bi-camera-fill"></i>
                    <input type="file" name="avatar" id="avatarInput" accept="image/*" hidden>
                </label>
                <div class="mt-2">
                    <small class="text-muted">Click vào icon camera để đổi ảnh đại diện</small>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label><i class="bi bi-person-fill"></i> Họ *</label>
                        <input type="text" name="Ho" class="form-control" value="<?= $ho_display ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label><i class="bi bi-person-fill"></i> Tên *</label>
                        <input type="text" name="Ten" class="form-control" value="<?= $ten_display ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="bi bi-phone-fill"></i> Số điện thoại *</label>
                <input type="tel" name="SDT" class="form-control" value="<?= $sdt_display ?>" required maxlength="10">
            </div>
            
            <div class="form-group">
                <label><i class="bi bi-geo-alt-fill"></i> Địa chỉ *</label>
                <input type="text" name="DiaChi" class="form-control" value="<?= $diachi_display ?>" required>
            </div>
            
            <button type="submit" class="btn-submit">
                <i class="bi bi-save-fill me-2"></i>Cập nhật thông tin
            </button>
        </form>
        
        <div class="back-link">
            <a href="../page/profile.php"><i class="bi bi-arrow-left-circle-fill me-1"></i>Quay lại trang hồ sơ</a>
        </div>
    </div>
</div>

<script>
    document.getElementById('avatarInput')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 5 * 1024 * 1024) {
                alert('Ảnh quá lớn! Vui lòng chọn ảnh dưới 5MB.');
                this.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(event) {
                document.getElementById('avatarPreview').src = event.target.result;
            }
            reader.readAsDataURL(file);
        }
    });
</script>
</body>
</html>

<?php
$conn->close();
ob_end_flush();
?>
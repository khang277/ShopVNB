<?php
session_start();
$page_title = 'Đổi mật khẩu';
include '../includes/header.php';
require '../includes/connect.php';
require '../mail/sendmail.php';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// KIỂM TRA ĐĂNG NHẬP - BẮT BUỘC PHẢI ĐĂNG NHẬP MỚI ĐƯỢC ĐỔI MẬT KHẨU
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['UserID'])) {
    header('Location: login.php');
    exit();
}

// LẤY THÔNG TIN USER HIỆN TẠI
$current_user_id = $_SESSION['user']['UserID'];
$current_user_email = $_SESSION['user']['Email'];

$messages = [];
$step = $_SESSION['change_pass_step'] ?? 1;

// Hủy OTP nếu đã hết hạn
if (isset($_SESSION['change_pass_otp_expiry']) && time() > $_SESSION['change_pass_otp_expiry']) {
    unset($_SESSION['change_pass_otp'], $_SESSION['change_pass_otp_expiry'], $_SESSION['change_pass_step']);
    $step = 1;
    $messages[] = 'OTP đã hết hạn. Vui lòng thực hiện lại từ đầu.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kiểm tra CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $messages[] = 'Yêu cầu không hợp lệ. Vui lòng thử lại.';
    } else {
        // Bước 1: Xác thực mật khẩu hiện tại - CHỈ LẤY USER HIỆN TẠI
        if (isset($_POST['verify_current'])) {
            $current = trim($_POST['current_pass'] ?? '');
            if (empty($current)) {
                $messages[] = 'Vui lòng nhập mật khẩu hiện tại.';
            } else {
                // CHỈ LẤY USER ĐANG ĐĂNG NHẬP
                $stmt = $conn->prepare("SELECT UserID, MatKhau, Ten, Email FROM Users WHERE UserID = ? LIMIT 1");
                $stmt->bind_param("s", $current_user_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc();
                $stmt->close();

                $passwordValid = false;
                if ($row) {
                    if (password_verify($current, $row['MatKhau'])) {
                        $passwordValid = true;
                    } elseif ($row['MatKhau'] === $current) {
                        // Nâng cấp từ plaintext lên hash
                        $passwordValid = true;
                        $newHash = password_hash($current, PASSWORD_DEFAULT);
                        // CHỈ CẬP NHẬT ĐÚNG USER HIỆN TẠI
                        $updateStmt = $conn->prepare("UPDATE Users SET MatKhau=? WHERE UserID=?");
                        $updateStmt->bind_param("ss", $newHash, $current_user_id);
                        $updateStmt->execute();
                        $updateStmt->close();
                    }
                }

                if (!$row || !$passwordValid) {
                    $messages[] = 'Mật khẩu hiện tại không đúng.';
                } else {
                    // Tạo OTP
                    $otp = random_int(100000, 999999);
                    $_SESSION['change_pass_otp'] = $otp;
                    $_SESSION['change_pass_otp_expiry'] = time() + 300; // 5 phút
                    $_SESSION['change_pass_user'] = $row['UserID'];
                    $_SESSION['change_pass_old_hash'] = $row['MatKhau'];

                    // Gửi OTP qua email
                    $mailer = new Mailer();
                    $tieude = "Xác thực đổi mật khẩu VNB SHOP";
                    $noidung = "<p>Xin chào <b>{$row['Ten']}</b>,</p>
                                <p>Bạn đã yêu cầu đổi mật khẩu cho tài khoản: <b>{$row['Email']}</b></p>
                                <p>Mã OTP để xác nhận đổi mật khẩu của bạn là: <b style='font-size:20px;color:#d9534f;'>$otp</b></p>
                                <p>Mã có hiệu lực trong 5 phút.</p>
                                <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.</p>";
                    try {
                        $mailer->dathang($tieude, $noidung, $row['Email']);
                        $_SESSION['change_pass_step'] = 2;
                        $step = 2;
                        $messages[] = 'OTP đã được gửi đến email của bạn. Vui lòng kiểm tra hộp thư (cả spam).';
                    } catch (Exception $e) {
                        $messages[] = 'Không thể gửi OTP. Vui lòng thử lại sau.';
                        unset($_SESSION['change_pass_otp'], $_SESSION['change_pass_otp_expiry'], $_SESSION['change_pass_user']);
                    }
                }
            }
        }

        // Bước 2: Nhập OTP
        if (isset($_POST['verify_otp'])) {
            $otpInput = trim($_POST['otp'] ?? '');
            if (empty($otpInput)) {
                $messages[] = 'Vui lòng nhập OTP.';
            } elseif (!isset($_SESSION['change_pass_otp'])) {
                $messages[] = 'OTP không hợp lệ hoặc đã hết hạn. Hãy bắt đầu lại.';
                unset($_SESSION['change_pass_step']);
            } elseif ($otpInput != $_SESSION['change_pass_otp']) {
                $messages[] = 'OTP không đúng.';
            } else {
                $_SESSION['change_pass_step'] = 3;
                $step = 3;
                $messages[] = 'OTP hợp lệ. Hãy nhập mật khẩu mới.';
                unset($_SESSION['change_pass_otp'], $_SESSION['change_pass_otp_expiry']);
            }
        }

        // Bước 3: Nhập mật khẩu mới - CHỈ CẬP NHẬT ĐÚNG USER
        if (isset($_POST['change_pass'])) {
            $new = trim($_POST['new_pass'] ?? '');
            $confirm = trim($_POST['confirm_pass'] ?? '');
            $userID = $_SESSION['change_pass_user'] ?? null;
            $oldHash = $_SESSION['change_pass_old_hash'] ?? null;

            // KIỂM TRA USER ID TRONG SESSION KHỚP VỚI USER ĐANG ĐĂNG NHẬP
            if (!$userID || !$oldHash || $userID !== $current_user_id) {
                $messages[] = 'Phiên làm việc không hợp lệ. Vui lòng bắt đầu lại.';
                unset($_SESSION['change_pass_step'], $_SESSION['change_pass_user'], $_SESSION['change_pass_old_hash']);
            } else {
                if (empty($new) || empty($confirm)) {
                    $messages[] = 'Vui lòng nhập mật khẩu mới và xác nhận.';
                } elseif ($new !== $confirm) {
                    $messages[] = 'Mật khẩu mới và xác nhận không khớp.';
                } elseif (strlen($new) < 6) {
                    $messages[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
                } elseif (password_verify($new, $oldHash)) {
                    $messages[] = 'Mật khẩu mới không được trùng với mật khẩu cũ.';
                } else {
                    // Cập nhật mật khẩu mới - CHỈ CẬP NHẬT ĐÚNG USER HIỆN TẠI
                    $hashedPassword = password_hash($new, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE Users SET MatKhau = ? WHERE UserID = ?");
                    $upd->bind_param("ss", $hashedPassword, $current_user_id);
                    
                    if ($upd->execute()) {
                        // KIỂM TRA CHỈ CÓ 1 DÒNG BỊ ẢNH HƯỞNG
                        if ($upd->affected_rows > 0) {
                            // Xóa toàn bộ session liên quan
                            unset($_SESSION['change_pass_step'], $_SESSION['change_pass_user'], $_SESSION['change_pass_old_hash']);
                            session_regenerate_id(true);
                            echo "<script>alert('Đổi mật khẩu thành công! Vui lòng đăng nhập lại.'); window.location.href='logout.php';</script>";
                            exit();
                        } else {
                            $messages[] = 'Không có thay đổi nào được thực hiện.';
                        }
                    } else {
                        $messages[] = 'Lỗi cập nhật dữ liệu: ' . $conn->error;
                    }
                    $upd->close();
                }
            }
        }
    }
}
?>

<div class="container py-5" style="max-width:400px;">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="mb-3 text-danger">Đổi mật khẩu</h3>
            
            <div class="alert alert-info mb-3">
                <i class="bi bi-person-circle"></i> Đang đổi mật khẩu cho tài khoản: <strong><?= htmlspecialchars($current_user_email) ?></strong>
            </div>

            <?php if (!empty($messages)): ?>
                <?php foreach ($messages as $m): ?>
                    <div class="alert alert-info"><?= htmlspecialchars($m) ?></div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <?php if ($step == 1): ?>
                    <div class="mb-3">
                        <label>Mật khẩu hiện tại</label>
                        <input type="password" name="current_pass" class="form-control" required>
                    </div>
                    <button type="submit" name="verify_current" class="btn btn-danger w-100">Tiếp tục</button>
                <?php elseif ($step == 2): ?>
                    <div class="mb-3">
                        <label>Nhập OTP (đã gửi qua email)</label>
                        <input type="text" name="otp" class="form-control" required placeholder="6 chữ số" maxlength="6">
                    </div>
                    <button type="submit" name="verify_otp" class="btn btn-danger w-100">Xác nhận OTP</button>
                <?php elseif ($step == 3): ?>
                    <div class="mb-3">
                        <label>Mật khẩu mới (tối thiểu 6 ký tự, không trùng mật khẩu cũ)</label>
                        <input type="password" name="new_pass" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Xác nhận mật khẩu mới</label>
                        <input type="password" name="confirm_pass" class="form-control" required>
                    </div>
                    <button type="submit" name="change_pass" class="btn btn-danger w-100">Cập nhật mật khẩu</button>
                <?php endif; ?>

                <a href="profile.php" class="btn btn-link mt-2 d-block text-center">Quay lại hồ sơ</a>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.html'; ?>
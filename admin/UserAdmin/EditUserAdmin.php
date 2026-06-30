<?php
require(__DIR__ . '/../../includes/connect.php');

if (!isset($_GET['UserID']) || empty($_GET['UserID'])) {
    die("Thiếu mã người dùng!");
}

$userID = $_GET['UserID'];

// Lấy thông tin user
$sql = "SELECT * FROM Users WHERE UserID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $userID);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Không tìm thấy user!");
}

$alert = null;
$alert_type = 'danger';

// Cập nhật khi bấm submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ho    = trim($_POST['Ho'] ?? '');
    $ten   = trim($_POST['Ten'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $sdt   = trim($_POST['SDT'] ?? '');

    // =================== SERVER VALIDATION ===================
    if (empty($ho) || empty($ten) || empty($email) || empty($sdt)) {
        $alert = "Vui lòng nhập đầy đủ thông tin (Họ, Tên, Email, SĐT).";
    } elseif (!preg_match('/^[a-zA-ZÀ-ỹ\s]+$/u', $ho)) {
        $alert = "Họ không được chứa số hoặc ký tự đặc biệt.";
    } elseif (!preg_match('/^[a-zA-ZÀ-ỹ\s]+$/u', $ten)) {
        $alert = "Tên không được chứa số hoặc ký tự đặc biệt.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $alert = "Email không đúng định dạng.";
    } elseif (!preg_match('/@gmail\.com$/', $email)) {
        $alert = "Email phải kết thúc bằng @gmail.com.";
    } elseif (!preg_match('/^[0-9]+$/', $sdt)) {
        $alert = "Số điện thoại chỉ được chứa chữ số.";
    } elseif (strlen($sdt) > 10) {
        $alert = "Số điện thoại không được vượt quá 10 số.";
    } else {
        // Kiểm tra email đã tồn tại ở user khác chưa
        $check = $conn->prepare("SELECT COUNT(*) FROM Users WHERE Email = ? AND UserID <> ?");
        $check->bind_param("ss", $email, $userID);
        $check->execute();
        $check->bind_result($exists);
        $check->fetch();
        $check->close();

        if ($exists > 0) {
            $alert = "Email này đã được sử dụng bởi tài khoản khác!";
        } else {
            $update = $conn->prepare("UPDATE Users SET Ho=?, Ten=?, Email=?, SDT=? WHERE UserID=?");
            $update->bind_param("sssss", $ho, $ten, $email, $sdt, $userID);
            if ($update->execute()) {
                echo "<script>alert('Cập nhật thành công!'); window.location='../admin/index.php?page=UserAdmin';</script>";
                exit;
            } else {
                $alert = "Lỗi khi cập nhật: " . htmlspecialchars($update->error);
            }
            $update->close();
        }
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 text-primary">
                        <i class="bi bi-pencil-square"></i> Sửa thông tin người dùng
                    </h4>
                    <a href="../admin/index.php?page=UserAdmin" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Quay lại
                    </a>
                </div>

                <?php if ($alert): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($alert) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" id="editUserForm" novalidate>
                    <div class="mb-3">
                        <label class="form-label required">Họ</label>
                        <input type="text" name="Ho" id="Ho" class="form-control" 
                               value="<?= htmlspecialchars($user['Ho']) ?>" 
                               placeholder="VD: Nguyễn Văn">
                        <div class="error-message" id="errorHo"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Tên</label>
                        <input type="text" name="Ten" id="Ten" class="form-control" 
                               value="<?= htmlspecialchars($user['Ten']) ?>" 
                               placeholder="VD: A">
                        <div class="error-message" id="errorTen"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Email</label>
                        <input type="email" name="Email" id="Email" class="form-control" 
                               value="<?= htmlspecialchars($user['Email']) ?>" 
                               placeholder="example@gmail.com">
                        <div class="error-message" id="errorEmail"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Số điện thoại</label>
                        <input type="text" name="SDT" id="SDT" class="form-control" 
                               value="<?= htmlspecialchars($user['SDT']) ?>" 
                               placeholder="VD: 0912345678" maxlength="10">
                        <div class="error-message" id="errorSDT"></div>
                    </div>

                    <div class="d-flex justify-content-start gap-2 mt-3">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save"></i> Lưu thay đổi
                        </button>
                        <a href="../admin/index.php?page=UserAdmin" class="btn btn-secondary px-4">Hủy</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    // ========== VALIDATION CLIENT ==========
    function validateEmpty(inputId, errorId, message) {
        const input = document.getElementById(inputId);
        const error = document.getElementById(errorId);
        if (!input || !error) return;
        const check = () => {
            if (input.value.trim() === '') {
                error.innerText = message;
                input.classList.add('is-invalid');
                return false;
            } else {
                error.innerText = '';
                input.classList.remove('is-invalid');
                return true;
            }
        };
        input.addEventListener('blur', check);
        input.addEventListener('input', check);
        return check;
    }

    function validateName(inputId, errorId, fieldName) {
        const input = document.getElementById(inputId);
        const error = document.getElementById(errorId);
        const check = () => {
            const val = input.value.trim();
            if (val === '') {
                error.innerText = `${fieldName} không được để trống`;
                input.classList.add('is-invalid');
                return false;
            }
            const regex = /^[a-zA-ZÀ-ỹ\s]+$/u;
            if (!regex.test(val)) {
                error.innerText = `${fieldName} không được chứa số hoặc ký tự đặc biệt`;
                input.classList.add('is-invalid');
                return false;
            }
            error.innerText = '';
            input.classList.remove('is-invalid');
            return true;
        };
        input.addEventListener('blur', check);
        input.addEventListener('input', check);
        return check;
    }

    function validateEmail() {
        const input = document.getElementById('Email');
        const error = document.getElementById('errorEmail');
        const val = input.value.trim();
        if (val === '') {
            error.innerText = 'Email không được để trống';
            input.classList.add('is-invalid');
            return false;
        }
        const emailRegex = /^[^\s@]+@([^\s@]+)$/;
        if (!emailRegex.test(val)) {
            error.innerText = 'Email không đúng định dạng';
            input.classList.add('is-invalid');
            return false;
        }
        if (!val.endsWith('@gmail.com')) {
            error.innerText = 'Email phải kết thúc bằng @gmail.com';
            input.classList.add('is-invalid');
            return false;
        }
        error.innerText = '';
        input.classList.remove('is-invalid');
        return true;
    }

    function validateSDT() {
        const input = document.getElementById('SDT');
        const error = document.getElementById('errorSDT');
        let val = input.value.trim();
        if (val === '') {
            error.innerText = 'Số điện thoại không được để trống';
            input.classList.add('is-invalid');
            return false;
        }
        if (!/^\d+$/.test(val)) {
            error.innerText = 'Số điện thoại chỉ được chứa chữ số';
            input.classList.add('is-invalid');
            return false;
        }
        if (val.length > 10) {
            error.innerText = 'Số điện thoại không được vượt quá 10 số';
            input.classList.add('is-invalid');
            return false;
        }
        error.innerText = '';
        input.classList.remove('is-invalid');
        return true;
    }

    // Gán sự kiện
    const checkHo = validateName('Ho', 'errorHo', 'Họ');
    const checkTen = validateName('Ten', 'errorTen', 'Tên');
    const checkEmail = () => validateEmail();
    const checkSDT = () => validateSDT();

    document.getElementById('Email').addEventListener('blur', checkEmail);
    document.getElementById('Email').addEventListener('input', checkEmail);
    document.getElementById('SDT').addEventListener('blur', checkSDT);
    document.getElementById('SDT').addEventListener('input', checkSDT);

    // Validate form trước khi submit
    document.getElementById('editUserForm').addEventListener('submit', function(e) {
        let valid = true;
        if (!checkHo()) valid = false;
        if (!checkTen()) valid = false;
        if (!checkEmail()) valid = false;
        if (!checkSDT()) valid = false;
        if (!valid) {
            e.preventDefault();
            alert('Vui lòng nhập đầy đủ và đúng định dạng thông tin.');
        }
    });
</script>

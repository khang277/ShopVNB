<?php
session_start();  
$page_title = 'Đăng ký tài khoản';
include('../includes/header.php');
require('../includes/connect.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $avatar = 'default.jpg';

    // Upload ảnh đại diện
    if (isset($_FILES['ImgUpload']) && $_FILES['ImgUpload']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $file_name = $_FILES['ImgUpload']['name']; // giữ nguyên tên file
    $file_tmp = $_FILES['ImgUpload']['tmp_name'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if (in_array($file_ext, $allowed)) {
        // Thư mục mới bạn muốn lưu ảnh
        $uploadDir = __DIR__ . '/../images/avatars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        // Đường dẫn upload
        $uploadPath = $uploadDir . $file_name;

        // Kiểm tra nếu file đã tồn tại, thêm số ngẫu nhiên để tránh trùng
        if (file_exists($uploadPath)) {
            $file_name = pathinfo($file_name, PATHINFO_FILENAME) . '_' . rand(1000,9999) . '.' . $file_ext;
            $uploadPath = $uploadDir . $file_name;
        }

        if (move_uploaded_file($file_tmp, $uploadPath)) {
            $avatar = $file_name; // lưu tên file gốc hoặc đã đổi nếu trùng vào DB
        } else {
            $errors[] = 'Không thể tải ảnh lên. Vui lòng thử lại.';
        }
    } else {
        $errors[] = 'Chỉ cho phép định dạng ảnh JPG, JPEG, PNG, GIF.';
    }
}

    // Lấy dữ liệu từ form
    $ho = trim($_POST['Ho'] ?? '');
    $ten = trim($_POST['Ten'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $sdt = trim($_POST['SDT'] ?? '');
    $diachi = trim($_POST['DIACHI'] ?? '');
    $pass1 = $_POST['pass1'] ?? '';
    $pass2 = $_POST['pass2'] ?? '';

    // Kiểm tra hợp lệ
    if (empty($ho) || empty($ten) || empty($email) || empty($sdt) || empty($diachi) || empty($pass1) || empty($pass2))
        $errors[] = 'Vui lòng nhập đầy đủ thông tin.';
    if ($pass1 != $pass2)
        $errors[] = 'Mật khẩu không khớp.';
    
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/', $email)) {
        $errors[] = 'Email phải có định dạng hợp lệ và kết thúc bằng @gmail.com.';
    }

    // Nếu không có lỗi
    if (empty($errors)) {
        $userid = 'U' . date('YmdHis');
        $matkhau = $pass1; // không hash mật khẩu

        $q = "INSERT INTO Users (UserID, Ho, Ten, Email, MatKhau, SDT, DiaChi, Role, Avatar, NgayTao, NgayCapNhat)
              VALUES ('$userid', '$ho', '$ten', '$email', '$matkhau', '$sdt', '$diachi', 3, '$avatar', NOW(), NOW())";
        $r = mysqli_query($conn, $q);

        if ($r) {
            // Lưu thông tin user vào session
            $_SESSION['UserID'] = $userid;
            $_SESSION['Ho'] = $ho;
            $_SESSION['Ten'] = $ten;
            $_SESSION['Email'] = $email;
            $_SESSION['Avatar'] = $avatar;
            $_SESSION['Role'] = 3; // quyền user

           echo "<script>
                    alert('Đăng ký thành công! Bạn đã được đăng nhập tự động.');
                    window.location.href = '../index.php';
                  </script>";
            exit();
        } 
        else {
            $error_message = mysqli_error($conn);
            
            // Xử lý lỗi Email đã tồn tại
            if (strpos($error_message, 'Duplicate entry') !== false && 
                strpos($error_message, 'for key \'Email\'') !== false) {
                
                $errors[] = 'Email này đã được sử dụng. Vui lòng chọn một email khác!';
            }
            // Có thể thêm các lỗi khác nếu cần
            elseif (strpos($error_message, 'Duplicate entry') !== false) {
                $errors[] = 'Thông tin bạn nhập đã tồn tại. Vui lòng kiểm tra lại!';
            }
            else {
                $errors[] = 'Lỗi hệ thống. Vui lòng thử lại sau.';
            }
        }
    }
}
?>

<!-- ===================== GIAO DIỆN ĐĂNG KÝ ===================== -->
<div class="container py-5">
  <div class="row justify-content-center align-items-center">
    <div class="col-md-8 col-lg-7 col-xl-6">
      <div class="card shadow-lg border-0 rounded-4">
        <div class="card-body p-4">
          <h2 class="text-center mb-4 text-danger fw-bold">Đăng ký tài khoản</h2>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
              <?php foreach ($errors as $e) echo "- $e<br>"; ?>
            </div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" id="registerForm">

            <!-- Ảnh đại diện -->
            <div class="text-center mb-3">
              <img src="uploads/default.jpg" id="avatarPreview" class="rounded-circle border border-2" 
                   style="width:120px;height:120px;object-fit:cover;box-shadow:0 4px 10px rgba(0,0,0,0.2)">
              <div class="mt-2">
                <label class="btn btn-outline-danger btn-sm mb-0">
                  <input type="file" name="ImgUpload" id="ImgUpload" accept="image/*" hidden>
                  Chọn ảnh đại diện
                </label>
              </div>
            </div>

            <!-- Họ & Tên -->
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Họ <span class="text-danger">*</span></label>
                <input type="text" name="Ho" id="Ho" class="form-control" 
                       value="<?= htmlspecialchars($_POST['Ho'] ?? '') ?>" 
                       placeholder="Nhập họ" 
                       required minlength="2" maxlength="50" 
                       pattern="^[A-Za-zÀ-ỹ\s]+$">
                <div class="invalid-feedback d-none" id="hoError">Họ chỉ được chứa chữ cái và khoảng trắng (không số, không ký tự đặc biệt).</div>
              </div>

              <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Tên <span class="text-danger">*</span></label>
                <input type="text" name="Ten" id="Ten" class="form-control" 
                       value="<?= htmlspecialchars($_POST['Ten'] ?? '') ?>" 
                       placeholder="Nhập tên" 
                       required minlength="1" maxlength="50" 
                       pattern="^[A-Za-zÀ-ỹ\s]+$">
                <div class="invalid-feedback d-none" id="tenError">Tên chỉ được chứa chữ cái và khoảng trắng (không số, không ký tự đặc biệt).</div>
              </div>
            </div>

            <!-- Email -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
              <input type="email" name="Email" id="Email" class="form-control" 
                     value="<?= htmlspecialchars($_POST['Email'] ?? '') ?>" 
                     placeholder="example@gmail.com" 
                     required pattern="[a-zA-Z0-9._%+-]+@gmail\.com$">
              <div class="invalid-feedback d-none" id="emailError">Email phải kết thúc bằng @gmail.com</div>
            </div>

            <!-- Số điện thoại -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
              <input type="tel" name="SDT" id="SDT" class="form-control" 
                     value="<?= htmlspecialchars($_POST['SDT'] ?? '') ?>" 
                     placeholder="0987654321" 
                     required pattern="^0[0-9]{9}$" maxlength="10">
              <div class="invalid-feedback d-none" id="sdtError">Số điện thoại phải bắt đầu bằng 0 và đúng 10 chữ số (không chữ cái, không ký tự đặc biệt).</div>
            </div>

            <!-- Địa chỉ -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Địa chỉ <span class="text-danger">*</span></label>
              <input type="text" name="DIACHI" id="DiaChi" class="form-control" 
                     value="<?= htmlspecialchars($_POST['DIACHI'] ?? '') ?>" 
                     placeholder="Nhập địa chỉ" 
                     required minlength="10" maxlength="255" 
                     pattern="^[A-Za-zÀ-ỹ0-9\s,.\-]+$">
              <div class="invalid-feedback d-none" id="diachiError">Địa chỉ không được chứa ký tự đặc biệt (chỉ cho phép chữ, số, khoảng trắng, dấu phẩy, chấm, gạch ngang).</div>
            </div>

            <!-- Mật khẩu -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
              <input type="password" name="pass1" id="pass1" class="form-control" 
                     required minlength="6" maxlength="50">
              <div class="invalid-feedback d-none" id="pass1Error">Mật khẩu phải có ít nhất 6 ký tự.</div>
            </div>

            <!-- Xác nhận mật khẩu -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Xác nhận mật khẩu <span class="text-danger">*</span></label>
              <input type="password" name="pass2" id="pass2" class="form-control" 
                     required minlength="6" maxlength="50">
              <div class="invalid-feedback d-none" id="pass2Error">Mật khẩu xác nhận không khớp.</div>
            </div>

            <!-- Nút đăng ký -->
            <div class="d-grid">
              <button type="submit" class="btn btn-danger fw-bold py-2">Đăng ký</button>
            </div>

            <p class="text-center mt-3">
              Đã có tài khoản? 
              <a href="signin.php" class="text-danger fw-bold text-decoration-none">Đăng nhập ngay</a>
            </p>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Preview ảnh đại diện (giữ nguyên)
document.getElementById('ImgUpload')?.addEventListener('change', function(e) {
  const reader = new FileReader();
  reader.onload = function() {
    document.getElementById('avatarPreview').src = reader.result;
  }
  reader.readAsDataURL(e.target.files[0]);
});

// Kiểm tra realtime khi blur cho Họ và Tên
const hoInput = document.getElementById('Ho');
const tenInput = document.getElementById('Ten');
const emailInput = document.getElementById('Email');
const sdtInput = document.getElementById('SDT');
const diachiInput = document.getElementById('DiaChi');

const hoError = document.getElementById('hoError');
const tenError = document.getElementById('tenError');
const emailError = document.getElementById('emailError');
const sdtError = document.getElementById('sdtError');
const diachiError = document.getElementById('diachiError');

// Hàm chung để kiểm tra và hiển thị lỗi
function checkEmpty(input, errorDiv) {
  if (input.value.trim() === '') {
    errorDiv.classList.remove('d-none');          // Hiện div lỗi
    input.classList.add('is-invalid');            // Viền đỏ
  } else {
    errorDiv.classList.add('d-none');             // Ẩn div lỗi
    input.classList.remove('is-invalid');         // Bỏ viền đỏ
  }
}

// Khi blur (mất focus)
hoInput.addEventListener('blur', function() {
  checkEmpty(this, hoError);
});

tenInput.addEventListener('blur', function() {
  checkEmpty(this, tenError);
});
emailInput.addEventListener('blur', function(){
  checkEmpty(this, emailError);
})
sdtInput.addEventListener('blur', function(){
  checkEmpty(this, sdtError);
})
diachiInput.addEventListener('blur', function(){
  checkEmpty(this, diachiError);
})

// Khi bắt đầu nhập (input) → ẩn lỗi ngay nếu có nội dung
hoInput.addEventListener('input', function() {
  if (this.value.trim() !== '') {
    hoError.classList.add('d-none');
    this.classList.remove('is-invalid');
  }
});

tenInput.addEventListener('input', function() {
  if (this.value.trim() !== '') {
    tenError.classList.add('d-none');
    this.classList.remove('is-invalid');
  }
});
</script>

<?php include('../includes/footer.html'); ?>

<?php
// supplierAdmin/edit.php

require_once __DIR__ . '/../../includes/connect.php';

// =========================
// KIỂM TRA KẾT NỐI
// =========================

if (!isset($conn)) {
    die("
    <div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>
        Không kết nối được database.
    </div>
    ");
}

// =========================
// LẤY MÃ NCC
// =========================

$MaNCC = $_GET['MaNCC'] ?? '';

if (!$MaNCC) {
    die("Thiếu mã nhà cung cấp");
}

// =========================
// LẤY THÔNG TIN NCC
// =========================

$stmt = $conn->prepare("
    SELECT *
    FROM NhaCungCap
    WHERE MaNCC = ?
");

$stmt->bind_param("s", $MaNCC);
$stmt->execute();
$result = $stmt->get_result();
$supplier = $result->fetch_assoc();
$stmt->close();

if (!$supplier) {
    die("Không tìm thấy nhà cung cấp");
}

// =========================
// ALERT
// =========================

$alert = null;
$alert_type = 'success';

// =========================
// UPDATE
// =========================

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $TenNCC = trim($_POST['TenNCC'] ?? '');
    $DiaChi = trim($_POST['DiaChi'] ?? '');
    $SDT    = trim($_POST['SDT'] ?? '');

    // =========================
    // VALIDATE
    // =========================

    if ($TenNCC === '' || $DiaChi === '' || $SDT === '') {
        $alert = "Vui lòng nhập đầy đủ thông tin.";
        $alert_type = 'danger';
    }
    elseif (!preg_match('/^[0-9]{10}$/', $SDT)) {
        $alert = "Số điện thoại phải gồm đúng 10 chữ số.";
        $alert_type = 'danger';
    }
    else {
        // =========================
        // XỬ LÝ LOGO
        // =========================

        $Logo = $supplier['Logo'];

        if (!empty($_FILES['Logo']['name'])) {

            $fileName = basename($_FILES["Logo"]["name"]);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
            $saveName = $safeName . '.' . $ext;
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (!in_array($ext, $allowed)) {
                $alert = "Chỉ cho phép ảnh JPG, JPEG, PNG, WEBP, GIF.";
                $alert_type = 'danger';
            } else {
                $folder = __DIR__ . "/../../images/logo/";
                if (!file_exists($folder)) {
                    mkdir($folder, 0777, true);
                }
                $target = $folder . $saveName;

                if (file_exists($target)) {
                    $count = 1;
                    while (file_exists($folder . $safeName . "($count)." . $ext)) {
                        $count++;
                    }
                    $saveName = $safeName . "($count)." . $ext;
                    $target = $folder . $saveName;
                }

                if (move_uploaded_file($_FILES["Logo"]["tmp_name"], $target)) {
                    if (!empty($supplier['Logo'])) {
                        $oldLogo = __DIR__ . '/../../images/logo/' . $supplier['Logo'];
                        if (file_exists($oldLogo)) {
                            @unlink($oldLogo);
                        }
                    }
                    $Logo = $saveName;
                } else {
                    $alert = "Upload logo thất bại.";
                    $alert_type = 'danger';
                }
            }
        }

        // =========================
        // UPDATE DATABASE
        // =========================

        if ($alert_type !== 'danger') {
            $stmtUpdate = $conn->prepare("
                UPDATE NhaCungCap
                SET TenNCC = ?, DiaChi = ?, SDT = ?, Logo = ?
                WHERE MaNCC = ?
            ");
            $stmtUpdate->bind_param("sssss", $TenNCC, $DiaChi, $SDT, $Logo, $MaNCC);

            if ($stmtUpdate->execute()) {
                echo "
                <script>
                    alert('Cập nhật nhà cung cấp thành công!');
                    window.location.href='../admin/index.php?page=SupplierAdmin';
                </script>
                ";
                exit;
            } else {
                $alert = "Lỗi cập nhật: " . htmlspecialchars($stmtUpdate->error);
                $alert_type = 'danger';
            }
            $stmtUpdate->close();
        }
    }
}

// =========================
// XÁC ĐỊNH ĐƯỜNG DẪN LOGO - DÙNG URL TUYỆT ĐỐI
// =========================

$logoUrl = '';
if (!empty($supplier['Logo'])) {
    $logoFileName = $supplier['Logo'];
    // Dùng đường dẫn tuyệt đối từ gốc web
    $logoUrl = '/SHOPVNB/images/logo/' . $logoFileName;
    
    // Kiểm tra file có tồn tại không (cho debug)
    $physicalPath = $_SERVER['DOCUMENT_ROOT'] . '/SHOPVNB/images/logo/' . $logoFileName;
    if (!file_exists($physicalPath)) {
        // Nếu không tìm thấy file, dùng ảnh mặc định
        $logoUrl = '/SHOPVNB/images/logo/default.jpg';
    }
} else {
    $logoUrl = '/SHOPVNB/images/logo/default.jpg';
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card p-4">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 text-primary">Chỉnh sửa nhà cung cấp</h4>
                </div>

                <?php if ($alert): ?>
                <div class="alert alert-<?= $alert_type === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show">
                    <?= $alert ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="row g-3" novalidate>

                    <div class="col-md-8">
                        <div class="mb-3">
                            <label class="form-label">Mã nhà cung cấp</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($supplier['MaNCC']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Tên nhà cung cấp</label>
                            <input type="text" name="TenNCC" class="form-control" required
                                   onblur="validateRequired(this)" value="<?= htmlspecialchars($supplier['TenNCC']) ?>">
                            <div class="invalid-feedback">Tên nhà cung cấp không được để trống.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Địa chỉ</label>
                            <input type="text" name="DiaChi" class="form-control" required
                                   onblur="validateRequired(this)" value="<?= htmlspecialchars($supplier['DiaChi'] ?? '') ?>">
                            <div class="invalid-feedback">Địa chỉ không được để trống.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Số điện thoại</label>
                            <input type="text" name="SDT" class="form-control" maxlength="10" required
                                   onblur="validatePhone(this)" value="<?= htmlspecialchars($supplier['SDT'] ?? '') ?>">
                            <div class="invalid-feedback">Số điện thoại phải gồm đúng 10 chữ số.</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="mb-3 text-center">
                            <label class="form-label d-block">Logo nhà cung cấp</label>
                            <div class="mb-2">
                                <img id="preview" class="img-preview" src="<?= $logoUrl ?>" alt="Logo"
                                     onerror="this.src='/SHOPVNB/images/logo/default.jpg';">
                            </div>
                            <input type="file" name="Logo" id="Logo" accept="image/*" class="form-control">
                            <?php if (!empty($supplier['Logo'])): ?>
                            <div class="logo-info">
                                <i class="bi bi-image"></i> Logo hiện tại: <?= htmlspecialchars($supplier['Logo']) ?>
                                <br>
                                <small>Đường dẫn: <a href="<?= $logoUrl ?>" target="_blank"><?= $logoUrl ?></a></small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="d-flex gap-2 justify-content-center mt-2">
                            <button type="submit" class="btn btn-success px-4">Lưu thay đổi</button>
                            <a href="../admin/index.php?page=SupplierAdmin" class="btn btn-secondary px-4">Quay lại</a>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('Logo').addEventListener('change', function(e){
    const file = e.target.files[0];
    const preview = document.getElementById('preview');
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) { preview.src = ev.target.result; }
        reader.readAsDataURL(file);
    }
});

function validateRequired(input) {
    if (input.value.trim() === '') input.classList.add('is-invalid');
    else input.classList.remove('is-invalid');
}

function validatePhone(input) {
    const regex = /^[0-9]{10}$/;
    if (!regex.test(input.value.trim())) input.classList.add('is-invalid');
    else input.classList.remove('is-invalid');
}
</script>

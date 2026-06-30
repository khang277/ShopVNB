<?php
// CategoryAdmin/edit.php
include(__DIR__ . '/../../includes/connect.php');

if (!isset($conn)) {
    die("
    <div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>
        Không kết nối được database. Kiểm tra includes/connect.php
    </div>
    ");
}

if (!isset($_GET['MaLSP'])) {
    echo "<script>
        alert('Thiếu mã loại sản phẩm');
        window.location.href='../admin/index.php?page=CategoryAdmin';
    </script>";
    exit;
}

$MaLSP = $conn->real_escape_string($_GET['MaLSP']);
$res = $conn->query("SELECT * FROM LoaiSanPham WHERE MaLSP='$MaLSP'");
$category = $res->fetch_assoc();
if (!$category) {
    echo "<script>
        alert('Không tìm thấy loại sản phẩm');
        window.location.href='../admin/index.php?page=CategoryAdmin';
    </script>";
    exit;
}

$alert = null;
$alert_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $TenLSP = trim($_POST['TenLSP'] ?? '');
    $MoTa   = trim($_POST['MoTa'] ?? '');

    // Validate
    if ($TenLSP === '') {
        $alert = "Tên loại sản phẩm không được để trống.";
        $alert_type = 'danger';
    } elseif (strlen($TenLSP) > 100) {
        $alert = "Tên loại sản phẩm không được vượt quá 100 ký tự.";
        $alert_type = 'danger';
    } elseif ($MoTa === '') {
        $alert = "Mô tả không được để trống.";
        $alert_type = 'danger';
    } elseif (strlen($MoTa) > 500) {
        $alert = "Mô tả không được vượt quá 500 ký tự.";
        $alert_type = 'danger';
    } else {
        // Kiểm tra trùng tên (trừ chính nó)
        $check = $conn->prepare("SELECT MaLSP FROM LoaiSanPham WHERE TenLSP = ? AND MaLSP != ?");
        $check->bind_param("ss", $TenLSP, $MaLSP);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $alert = "Tên loại sản phẩm đã tồn tại. Vui lòng chọn tên khác.";
            $alert_type = 'danger';
        } else {
            $check->close();

            $stmt = $conn->prepare("UPDATE LoaiSanPham SET TenLSP=?, MoTa=? WHERE MaLSP=?");
            $stmt->bind_param("sss", $TenLSP, $MoTa, $MaLSP);

            if ($stmt->execute()) {
                echo "<script>
                    alert('Cập nhật loại sản phẩm thành công!');
                    window.location.href='../admin/index.php?page=CategoryAdmin';
                </script>";
                exit;
            } else {
                $alert = "Lỗi khi cập nhật: " . htmlspecialchars($stmt->error);
                $alert_type = 'danger';
            }
            $stmt->close();
        }
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <!-- HEADER -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 text-primary">
                        <i class="bi bi-tags"></i> Chỉnh sửa sản phẩm
                    </h4>
                    <a href="../admin/index.php?page=CategoryAdmin" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Trở về danh sách
                    </a>
                </div>

                <!-- ALERT -->
                <?php if ($alert): ?>
                    <div class="alert alert-<?= $alert_type === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show">
                        <?= htmlspecialchars($alert) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- FORM -->
                <form method="POST" class="row g-3" novalidate>
                    <!-- Mã LSP (disabled) -->
                    <div class="col-12">
                        <label class="form-label">Mã loại sản phẩm</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($category['MaLSP']) ?>" disabled>
                        <div class="form-text">Mã không thể thay đổi.</div>
                    </div>

                    <!-- Tên LSP -->
                    <div class="col-12">
                        <label class="form-label required">Tên loại sản phẩm</label>
                        <input type="text"
                               id="TenLSP"
                               name="TenLSP"
                               class="form-control"
                               placeholder="VD: Vợt cầu lông"
                               value="<?= htmlspecialchars($category['TenLSP']) ?>">
                        <div class="text-danger mt-1" id="errorTenLSP"></div>
                    </div>

                    <!-- Mô tả (bắt buộc) -->
                    <div class="col-12">
                        <label class="form-label required">Mô tả</label>
                        <textarea name="MoTa"
                                  id="MoTa"
                                  class="form-control"
                                  placeholder="Nhập mô tả"><?= htmlspecialchars($category['MoTa']) ?></textarea>
                        <div class="text-danger mt-1" id="errorMoTa"></div>
                    </div>

                    <!-- Buttons -->
                    <div class="col-12">
                        <div class="d-flex gap-2 justify-content-center mt-2">
                            <button type="submit"
                            class="btn btn-success px-4">
                                Lưu thay đổi
                            </button>
                            <a href="../admin/index.php?page=CategoryAdmin" class="btn btn-secondary px-4">
                                Quay lại
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    // =========================
    // VALIDATE CLIENT
    // =========================
    function validateEmpty(inputId, errorId, message) {
        const input = document.getElementById(inputId);
        const error = document.getElementById(errorId);
        if (!input || !error) return;

        input.addEventListener('blur', function () {
            if (input.value.trim() === '') {
                error.innerText = message;
                input.classList.add('is-invalid');
            } else {
                error.innerText = '';
                input.classList.remove('is-invalid');
            }
        });

        input.addEventListener('input', function () {
            if (input.value.trim() !== '') {
                error.innerText = '';
                input.classList.remove('is-invalid');
            }
        });
    }

    // Validate tên LSP
    validateEmpty('TenLSP', 'errorTenLSP', 'Tên loại sản phẩm không được để trống');

    // Validate mô tả
    validateEmpty('MoTa', 'errorMoTa', 'Mô tả không được để trống');

    // Kiểm tra độ dài tối đa cho tên (100)
    document.getElementById('TenLSP')?.addEventListener('blur', function() {
        const val = this.value.trim();
        const error = document.getElementById('errorTenLSP');
        if (val.length > 100) {
            error.innerText = 'Tên loại sản phẩm không được vượt quá 100 ký tự';
            this.classList.add('is-invalid');
        } else if (val !== '' && error.innerText.includes('100')) {
            error.innerText = '';
            this.classList.remove('is-invalid');
        }
    });

    // Kiểm tra độ dài tối đa cho mô tả (500)
    document.getElementById('MoTa')?.addEventListener('blur', function() {
        const val = this.value.trim();
        const error = document.getElementById('errorMoTa');
        if (val.length > 500) {
            error.innerText = 'Mô tả không được vượt quá 500 ký tự';
            this.classList.add('is-invalid');
        } else if (val !== '' && error.innerText.includes('500')) {
            error.innerText = '';
            this.classList.remove('is-invalid');
        }
    });
</script>

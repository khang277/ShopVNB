<?php
// CategoryAdmin/create.php

require_once __DIR__ . '/../../includes/connect.php';

if (!isset($conn)) {
    die("
    <div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>
        Không kết nối được database. Kiểm tra includes/connect.php
    </div>
    ");
}

$alert = null;
$alert_type = 'success';

// Tạo mã loại sản phẩm tự động (dạng LSPxxx)
function generateMaLSP($conn) {
    $sql = "SELECT MaLSP
            FROM LoaiSanPham
            ORDER BY CAST(SUBSTRING(MaLSP, 4) AS UNSIGNED) DESC
            LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNumber = intval(substr($row['MaLSP'], 3));
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }
    return 'LSP' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
}

$MaLSP = generateMaLSP($conn);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $TenLSP = trim($_POST['TenLSP'] ?? '');
    $MoTa   = trim($_POST['MoTa'] ?? '');

    // =========================
    // VALIDATE
    // =========================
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
        // Kiểm tra trùng tên (không bắt buộc nhưng nên có)
        $check = $conn->prepare("SELECT MaLSP FROM LoaiSanPham WHERE TenLSP = ?");
        $check->bind_param("s", $TenLSP);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $alert = "Tên loại sản phẩm đã tồn tại. Vui lòng chọn tên khác.";
            $alert_type = 'danger';
        } else {
            $check->close();

            // =========================
            // INSERT DATABASE
            // =========================
            $stmt = $conn->prepare("INSERT INTO LoaiSanPham (MaLSP, TenLSP, MoTa) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $MaLSP, $TenLSP, $MoTa);

            if ($stmt->execute()) {
                echo "<script>
                        alert('Thêm loại sản phẩm thành công! Mã: $MaLSP');
                        window.location.href='../admin/index.php?page=CategoryAdmin';
                      </script>";
                exit;
            } else {
                $alert = "Lỗi khi thêm loại sản phẩm: " . htmlspecialchars($stmt->error);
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
                        Thêm loại sản phẩm mới
                    </h4>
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
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($MaLSP) ?>" disabled>
                        <div class="form-text">Mã được tự động tạo.</div>
                    </div>

                    <!-- Tên LSP -->
                    <div class="col-12">
                        <label class="form-label required">Tên loại sản phẩm</label>
                        <input type="text"
                               id="TenLSP"
                               name="TenLSP"
                               class="form-control"
                               placeholder="VD: Vợt cầu lông"
                               value="<?= isset($_POST['TenLSP']) ? htmlspecialchars($_POST['TenLSP']) : '' ?>">
                        <div class="text-danger mt-1" id="errorTenLSP"></div>
                    </div>

                    <!-- Mô tả (bắt buộc) -->
                    <div class="col-12">
                        <label class="form-label required">Mô tả</label>
                        <textarea name="MoTa"
                                  id="MoTa"
                                  class="form-control"
                                  placeholder="Nhập mô tả"><?= isset($_POST['MoTa']) ? htmlspecialchars($_POST['MoTa']) : '' ?></textarea>
                        <div class="text-danger mt-1" id="errorMoTa"></div>
                    </div>

                    <!-- Buttons -->
                    <div class="col-12">
                        <div class="text-center d-flex justify-content-center gap-3">
                            <button type="submit" class="btn btn-success px-4">Thêm loại sản phẩm</button>
                            <a href="../admin/index.php?page=CategoryAdmin" class="btn btn-secondary px-4">Quay lại</a>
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

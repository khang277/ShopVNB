<?php
// supplierAdmin/create.php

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
        // TẠO MÃ NCC TỰ ĐỘNG
        // =========================

        $sql = "SELECT MaNCC
                FROM NhaCungCap
                ORDER BY CAST(SUBSTRING(MaNCC, 4) AS UNSIGNED) DESC
                LIMIT 1";

        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {

            $row = $result->fetch_assoc();

            $lastNumber = intval(substr($row['MaNCC'], 3));

            $newNumber = $lastNumber + 1;

        } else {

            $newNumber = 1;
        }

        $MaNCC = 'NCC' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        // =========================
        // UPLOAD LOGO
        // =========================

        $Logo = null;

        if (!empty($_FILES['Logo']['name'])) {

            $fileName = basename($_FILES["Logo"]["name"]);

            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $safeName = preg_replace(
                '/[^a-zA-Z0-9_\-]/',
                '_',
                pathinfo($fileName, PATHINFO_FILENAME)
            );

            $saveName = $safeName . '.' . $ext;

            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {

                $alert = "Chỉ cho phép upload ảnh JPG, JPEG, PNG, WEBP.";
                $alert_type = 'danger';

            } else {

                $folder = __DIR__ . "/../../images/suppliers/";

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

                    $Logo = $saveName;

                } else {

                    $alert = "Upload logo thất bại.";
                    $alert_type = 'danger';
                }
            }
        }

        // =========================
        // INSERT DATABASE
        // =========================

        if ($alert_type !== 'danger') {

            $stmt = $conn->prepare("
                INSERT INTO NhaCungCap
                (MaNCC, TenNCC, DiaChi, SDT, Logo)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "sssss",
                $MaNCC,
                $TenNCC,
                $DiaChi,
                $SDT,
                $Logo
            );

            if ($stmt->execute()) {

                echo "
                <script>
                    alert('Thêm nhà cung cấp thành công! Mã NCC: $MaNCC');
                    window.location.href='../admin/index.php?page=SupplierAdmin';
                </script>
                ";

                exit;

            } else {

                $alert = "Lỗi khi thêm nhà cung cấp: " . htmlspecialchars($stmt->error);
                $alert_type = 'danger';
            }

            $stmt->close();
        }
    }
}
?>

<div class="container py-4">

    <div class="row justify-content-center">

        <div class="col-lg-9">

            <div class="card p-4">

                <!-- HEADER -->

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h4 class="mb-0 text-primary">
                        Thêm nhà cung cấp mới
                    </h4>

                </div>

                <!-- ALERT -->

                <?php if ($alert): ?>

                    <div class="alert alert-<?= $alert_type === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show">

                        <?= $alert ?>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="alert">
                        </button>

                    </div>

                <?php endif; ?>

                <!-- FORM -->

                <form method="POST" enctype="multipart/form-data" class="row g-3" novalidate>

                    <div class="col-md-8">

                        <!-- TÊN NCC -->

                        <div class="mb-3">

                            <label class="form-label required">
                                Tên nhà cung cấp
                            </label>

                            <input type="text"
                                   id="TenNCC"
                                   name="TenNCC"
                                   class="form-control"
                                   placeholder="VD: Yonex Việt Nam"
                                   value="<?= isset($_POST['TenNCC']) ? htmlspecialchars($_POST['TenNCC']) : '' ?>">

                            <div class="text-danger mt-1" id="errorTenNCC"></div>

                        </div>

                        <!-- ĐỊA CHỈ -->

                        <div class="mb-3">

                            <label class="form-label required">
                                Địa chỉ
                            </label>

                            <input type="text"
                                   id="DiaChi"
                                   name="DiaChi"
                                   class="form-control"
                                   placeholder="Nhập địa chỉ nhà cung cấp"
                                   value="<?= isset($_POST['DiaChi']) ? htmlspecialchars($_POST['DiaChi']) : '' ?>">

                            <div class="text-danger mt-1" id="errorDiaChi"></div>

                        </div>

                        <!-- SĐT -->

                        <div class="mb-3">

                            <label class="form-label required">
                                Số điện thoại
                            </label>

                            <input type="text"
                                   id="SDT"
                                   name="SDT"
                                   class="form-control"
                                   placeholder="VD: 0909123456"
                                   maxlength="10"
                                   value="<?= isset($_POST['SDT']) ? htmlspecialchars($_POST['SDT']) : '' ?>">

                            <div class="text-danger mt-1" id="errorSDT"></div>

                        </div>

                    </div>

                    <!-- RIGHT -->

                    <div class="col-md-4">

                        <div class="mb-3 text-center">

                            <label class="form-label d-block">
                                Logo nhà cung cấp
                            </label>

                            <div class="mb-2">

                                <img id="preview"
                                     class="img-preview"
                                     style="display:none;"
                                     alt="Preview">

                            </div>

                            <input type="file"
                                   name="Logo"
                                   id="Logo"
                                   accept="image/*"
                                   class="form-control">

                        </div>

                    </div>

                    <!-- BUTTON -->

                    <div class="col-12">

                        <div class="text-center d-flex justify-content-center gap-3">
                            <button type="submit" class="btn btn-success px-4">Thêm nhà cung cấp</button>
                            <a href="../admin/index.php?page=SupplierAdmin" class="btn btn-secondary px-4">Quay lại</a>
                        </div>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
<script>

// =========================
// PREVIEW LOGO
// =========================

document.getElementById('Logo').addEventListener('change', function(e){

    const file = e.target.files[0];

    const preview = document.getElementById('preview');

    if (!file) {

        preview.style.display = 'none';
        preview.src = '';

        return;
    }

    const reader = new FileReader();

    reader.onload = function(ev) {

        preview.src = ev.target.result;
        preview.style.display = 'inline-block';
    }

    reader.readAsDataURL(file);
});

// =========================
// VALIDATE INPUT
// =========================

function validateEmpty(inputId, errorId, message) {

    const input = document.getElementById(inputId);

    const error = document.getElementById(errorId);

    input.addEventListener('blur', function () {

        if (input.value.trim() === '') {

            error.innerText = message;

        } else {

            error.innerText = '';
        }
    });

    input.addEventListener('input', function () {

        if (input.value.trim() !== '') {

            error.innerText = '';
        }
    });
}

// Validate tên NCC

validateEmpty(
    'TenNCC',
    'errorTenNCC',
    'Tên nhà cung cấp không được để trống'
);

// Validate địa chỉ

validateEmpty(
    'DiaChi',
    'errorDiaChi',
    'Địa chỉ không được để trống'
);

// Validate SDT

validateEmpty(
    'SDT',
    'errorSDT',
    'Số điện thoại không được để trống'
);

// Validate số điện thoại

document.getElementById('SDT').addEventListener('blur', function () {

    const sdt = this.value.trim();

    const error = document.getElementById('errorSDT');

    if (sdt !== '' && !/^[0-9]{10}$/.test(sdt)) {

        error.innerText = 'Số điện thoại phải gồm đúng 10 chữ số';

    } else if (sdt !== '') {

        error.innerText = '';
    }
});

</script>

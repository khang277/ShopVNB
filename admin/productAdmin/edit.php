<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/ShopVNB/includes/connect.php';

// =========================
// HÀM TẠO MÃ SẢN PHẨM MỚI DỰA THEO LOẠI
// =========================
function generateMaSP($conn, $maLSP) {
    // Mapping mã loại -> tiền tố
    $prefixMap = [
        'LSP001' => 'AO',     // Áo cầu lông
        'LSP002' => 'VOT',    // Vợt cầu lông
        'LSP003' => 'QUAN',   // Quần cầu lông
        'LSP004' => 'VAY',    // Váy cầu lông
        'LSP005' => 'PHU',    // Phụ kiện
        'LSP006' => 'GIAY',   // Giày
        'LSP007' => 'BALO',   // Balo
    ];
    
    $prefix = isset($prefixMap[$maLSP]) ? $prefixMap[$maLSP] : 'SP';
    
    // Tìm mã sản phẩm lớn nhất theo prefix
    $sql = "SELECT MaSP FROM SanPham WHERE MaSP LIKE '$prefix%' ORDER BY CAST(SUBSTRING(MaSP, LENGTH('$prefix') + 1) AS UNSIGNED) DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $number = (int) substr($row['MaSP'], strlen($prefix));
        $newNumber = $number + 1;
    } else {
        $newNumber = 1;
    }
    
    return $prefix . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
}

$MaSP = $_GET["MaSP"] ?? '';

if (empty($MaSP)) {
    echo "<script>
        alert('Thiếu mã sản phẩm');
        window.location.href='../admin/index.php?page=productAdmin';
    </script>";
    exit();
}

$result = $conn->query("
    SELECT *
    FROM SanPham
    WHERE MaSP='$MaSP'
");

$sp = $result->fetch_assoc();

if (!$sp) {
    echo "<script>
        alert('Không tìm thấy sản phẩm');
        window.location.href='../admin/index.php?page=productAdmin';
    </script>";
    exit();
}

// DANH SÁCH NCC
$nccList = $conn->query("
    SELECT MaNCC, TenNCC
    FROM NhaCungCap
");

// DANH SÁCH LOẠI SẢN PHẨM
$loaiList = $conn->query("
    SELECT MaLSP, TenLSP
    FROM LoaiSanPham
    ORDER BY TenLSP
");

// =========================
// UPDATE
// =========================
$newMaSP = ''; // Biến lưu mã mới nếu có đổi loại
$shouldChangeCode = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $TenSP      = trim($_POST["TenSP"] ?? '');
    $GiaGoc     = trim($_POST["GiaGoc"] ?? '');
    $GiaGiam    = trim($_POST["GiaGiam"] ?? '');
    $MoTa       = trim($_POST["MoTa"] ?? '');
    $MaNCC      = trim($_POST["MaNCC"] ?? '');
    $MaLSP      = trim($_POST["MaLSP"] ?? '');
    $changeCode = isset($_POST["changeCode"]) ? true : false;
    
    // Xử lý giá giảm: nếu để trống thì set thành 0
    if ($GiaGiam === '') {
        $GiaGiam = 0;
    }
    
    $finalMaSP = $MaSP; // Mặc định giữ mã cũ
    
    // Nếu chọn đổi mã và loại sản phẩm thay đổi
    if ($changeCode && $MaLSP != $sp['MaLSP']) {
        $shouldChangeCode = true;
        $newMaSP = generateMaSP($conn, $MaLSP);
        $finalMaSP = $newMaSP;
    }

    // =========================
    // VALIDATE SERVER
    // =========================
    $errors = [];

    if (empty($TenSP)) {
        $errors[] = "Tên sản phẩm không được để trống";
    }
    if (empty($GiaGoc)) {
        $errors[] = "Giá gốc không được để trống";
    } elseif (!is_numeric($GiaGoc) || $GiaGoc <= 0) {
        $errors[] = "Giá gốc phải lớn hơn 0";
    }
    if (!is_numeric($GiaGiam) || $GiaGiam < 0) {
        $errors[] = "Giá giảm không hợp lệ";
    }
    if ($GiaGiam > $GiaGoc && $GiaGoc > 0) {
        $errors[] = "Giá giảm không được lớn hơn giá gốc";
    }
    if (empty($MoTa)) {
        $errors[] = "Mô tả không được để trống";
    }
    if (empty($MaNCC)) {
        $errors[] = "Vui lòng chọn nhà cung cấp";
    }
    if (empty($MaLSP)) {
        $errors[] = "Vui lòng chọn loại sản phẩm";
    }

    if (!empty($errors)) {
        echo "<script>alert('" . implode("\\n", $errors) . "');</script>";
    } else {
        $HinhAnh = $sp["HinhAnh"];

        // =========================
        // UPLOAD ẢNH
        // =========================
        if (!empty($_FILES["HinhAnh"]["name"])) {
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/ShopVNB/images/products/";
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = basename($_FILES["HinhAnh"]["name"]);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed)) {
                echo "<script>alert('Chỉ cho phép ảnh JPG, JPEG, PNG, WEBP');</script>";
            } else {
                $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
                $saveName = $safeName . '.' . $ext;
                $targetPath = $uploadDir . $saveName;
                if (file_exists($targetPath)) {
                    $count = 1;
                    while (file_exists($uploadDir . $safeName . "($count)." . $ext)) {
                        $count++;
                    }
                    $saveName = $safeName . "($count)." . $ext;
                    $targetPath = $uploadDir . $saveName;
                }
                // XÓA ẢNH CŨ
                $oldPath = $uploadDir . $sp["HinhAnh"];
                if (file_exists($oldPath) && !empty($sp["HinhAnh"])) {
                    unlink($oldPath);
                }
                // UPLOAD
                if (move_uploaded_file($_FILES["HinhAnh"]["tmp_name"], $targetPath)) {
                    $HinhAnh = $saveName;
                } else {
                    echo "<script>alert('Upload ảnh thất bại');</script>";
                }
            }
        }

        // Nếu đổi mã, cần cập nhật cả bảng SanPham_KichCo
        if ($shouldChangeCode && $finalMaSP != $MaSP) {
            $updateSize = $conn->prepare("UPDATE SanPham_KichCo SET MaSP = ? WHERE MaSP = ?");
            $updateSize->bind_param("ss", $finalMaSP, $MaSP);
            $updateSize->execute();
            $updateSize->close();
        }

        // =========================
        // UPDATE DATABASE
        // =========================
        $stmt = $conn->prepare("
            UPDATE SanPham
            SET
                MaSP=?,
                TenSP=?,
                MaNCC=?,
                MaLSP=?,
                GiaGoc=?,
                GiaGiam=?,
                MoTa=?,
                HinhAnh=?,
                NgayCapNhat=NOW()
            WHERE MaSP=?
        ");
        $stmt->bind_param("ssssddsss", $finalMaSP, $TenSP, $MaNCC, $MaLSP, $GiaGoc, $GiaGiam, $MoTa, $HinhAnh, $MaSP);
        if ($stmt->execute()) {
            $message = $shouldChangeCode ? "Cập nhật sản phẩm thành công. Mã đã đổi từ {$MaSP} thành {$finalMaSP}" : "Cập nhật sản phẩm thành công";
            echo "<script>
                alert('$message');
                window.location.href='../admin/index.php?page=productAdmin';
            </script>";
            exit();
        } else {
            echo "<script>alert('Lỗi cập nhật sản phẩm: " . addslashes($stmt->error) . "');</script>";
        }
        $stmt->close();
    }
}
?>

<div class="card-box">
    <h3 class="text-start text-primary mb-4">Chỉnh sửa sản phẩm</h3>
    
    <div class="code-change-box">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="changeCodeCheckbox" name="changeCode">
            <label class="form-check-label" for="changeCodeCheckbox">
                <strong>Tự động đổi mã sản phẩm theo loại mới</strong>
            </label>
        </div>
        <div id="codePreviewPanel" style="display: none; margin-top: 10px;">
            <div class="code-preview">
                <i class="bi bi-info-circle-fill"></i> 
                Khi thay đổi loại sản phẩm, hệ thống sẽ tự động tạo mã mới: 
                <strong id="previewNewCode">---</strong>
            </div>
        </div>
    </div>
    
    <form method="POST" enctype="multipart/form-data" id="productForm" novalidate>
        <div class="row">
            <!-- MÃ SP HIỆN TẠI -->
            <div class="col-md-6 mb-3">
                <label class="form-label">Mã sản phẩm hiện tại</label>
                <input type="text" class="form-control" id="currentMaSP" value="<?= htmlspecialchars($sp['MaSP']) ?>" readonly disabled>
                <small class="text-muted">Mã hiện tại sẽ được giữ nguyên nếu không tick chọn "Tự động đổi mã"</small>
            </div>
            
            <!-- MÃ SP MỚI (sẽ hiển thị nếu đổi) -->
            <div class="col-md-6 mb-3" id="newCodeContainer" style="display: none;">
                <label class="form-label">Mã sản phẩm mới</label>
                <input type="text" class="form-control" id="newMaSPDisplay" readonly disabled style="background:#e8f4fd; font-weight:bold;">
                <small class="text-muted">Mã mới sẽ được tự động tạo khi thay đổi loại sản phẩm</small>
            </div>

            <!-- TÊN SP -->
            <div class="col-md-6 mb-3">
                <label class="form-label required">Tên sản phẩm</label>
                <input type="text" id="TenSP" name="TenSP" class="form-control" value="<?= htmlspecialchars($sp['TenSP']) ?>">
                <div class="error-message" id="errorTenSP"></div>
            </div>

            <!-- NCC -->
            <div class="col-md-6 mb-3">
                <label class="form-label required">Nhà cung cấp</label>
                <select name="MaNCC" id="MaNCC" class="form-select">
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php while ($ncc = $nccList->fetch_assoc()): ?>
                        <option value="<?= $ncc['MaNCC'] ?>" <?= $ncc['MaNCC'] == $sp['MaNCC'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ncc['TenNCC']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <div class="error-message" id="errorMaNCC"></div>
            </div>

            <!-- LOẠI SẢN PHẨM -->
            <div class="col-md-6 mb-3">
                <label class="form-label required">Loại sản phẩm</label>
                <select name="MaLSP" id="MaLSP" class="form-select">
                    <option value="">-- Chọn loại sản phẩm --</option>
                    <?php while ($loai = $loaiList->fetch_assoc()): ?>
                        <option value="<?= $loai['MaLSP'] ?>" <?= $loai['MaLSP'] == $sp['MaLSP'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($loai['TenLSP']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <div class="error-message" id="errorMaLSP"></div>
            </div>

            <!-- GIÁ GỐC -->
            <div class="col-md-6 mb-3">
                <label class="form-label required">Giá gốc</label>
                <input type="number" id="GiaGoc" name="GiaGoc" class="form-control" step="1000" min="0" value="<?= htmlspecialchars($sp['GiaGoc']) ?>">
                <div class="error-message" id="errorGiaGoc"></div>
            </div>

            <!-- GIÁ GIẢM -->
            <div class="col-md-6 mb-3">
                <label class="form-label">Giá giảm</label>
                <input type="number" id="GiaGiam" name="GiaGiam" class="form-control" step="1000" min="0" value="<?= htmlspecialchars($sp['GiaGiam']) ?>">
                <div class="error-message" id="errorGiaGiam"></div>
                <small class="text-muted">Để trống nếu sản phẩm không giảm giá</small>
            </div>

            <!-- MÔ TẢ -->
            <div class="col-12 mb-3">
                <label class="form-label required">Mô tả</label>
                <textarea id="MoTa" name="MoTa" rows="4" class="form-control"><?= htmlspecialchars($sp['MoTa']) ?></textarea>
                <div class="error-message" id="errorMoTa"></div>
            </div>

            <!-- HÌNH ẢNH -->
            <div class="col-12 mb-3">
                <label class="form-label">Hình ảnh</label>
                <input type="file" name="HinhAnh" id="HinhAnh" class="form-control" accept="image/*">
                <small class="text-muted">Chọn ảnh mới để thay đổi (không bắt buộc)</small>
            </div>

            <div class="col-12 mb-4 text-center">
                <img id="preview" src="../images/products/<?= htmlspecialchars($sp['HinhAnh']) ?>" class="preview-img">
            </div>
        </div>

        <div class="text-center d-flex justify-content-center gap-3">
            <button type="submit" class="btn btn-success px-4">Lưu thay đổi</button>
            <a href="../admin/index.php?page=productAdmin" class="btn btn-secondary px-4">Quay lại</a>
        </div>
    </form>
</div>

<script>
// Mapping mã loại -> tiền tố
const prefixMap = {
    'LSP001': 'AO',
    'LSP002': 'VOT',
    'LSP003': 'QUAN',
    'LSP004': 'VAY',
    'LSP005': 'PHU',
    'LSP006': 'GIAY',
    'LSP007': 'BALO'
};

// Biến toàn cục
let currentMaSP = '<?= $sp['MaSP'] ?>';
let currentMaLSP = '<?= $sp['MaLSP'] ?>';
let changeCodeEnabled = false;

// Hàm lấy số lớn nhất theo prefix
async function getMaxNumber(prefix) {
    try {
        const response = await fetch(`getMaxMaSP.php?prefix=${prefix}`);
        const data = await response.json();
        return data.maxNumber || 0;
    } catch (error) {
        console.error('Error:', error);
        return 0;
    }
}

// Hàm tạo mã mới
async function generateNewCode(maLSP) {
    if (!maLSP || !changeCodeEnabled) return null;
    
    const prefix = prefixMap[maLSP];
    if (!prefix) return null;
    
    const maxNumber = await getMaxNumber(prefix);
    const newNumber = maxNumber + 1;
    return prefix + String(newNumber).padStart(3, '0');
}

// Hiển thị/ẩn panel đổi mã
const changeCodeCheckbox = document.getElementById('changeCodeCheckbox');
const codePreviewPanel = document.getElementById('codePreviewPanel');
const newCodeContainer = document.getElementById('newCodeContainer');
const newMaSPDisplay = document.getElementById('newMaSPDisplay');
const previewNewCode = document.getElementById('previewNewCode');

changeCodeCheckbox.addEventListener('change', function() {
    changeCodeEnabled = this.checked;
    if (changeCodeEnabled) {
        codePreviewPanel.style.display = 'block';
        // Kiểm tra nếu loại đã thay đổi thì hiển thị mã mới
        const selectedMaLSP = document.getElementById('MaLSP').value;
        if (selectedMaLSP && selectedMaLSP !== currentMaLSP) {
            generateAndShowNewCode(selectedMaLSP);
        } else {
            previewNewCode.textContent = 'Chọn loại sản phẩm khác để xem mã mới';
            newCodeContainer.style.display = 'none';
        }
    } else {
        codePreviewPanel.style.display = 'none';
        newCodeContainer.style.display = 'none';
    }
});

// Tạo và hiển thị mã mới
async function generateAndShowNewCode(maLSP) {
    if (!changeCodeEnabled) return;
    
    const newCode = await generateNewCode(maLSP);
    if (newCode) {
        previewNewCode.textContent = newCode;
        newMaSPDisplay.value = newCode;
        newCodeContainer.style.display = 'block';
    } else {
        previewNewCode.textContent = 'Không thể tạo mã';
        newCodeContainer.style.display = 'none';
    }
}

// Khi thay đổi loại sản phẩm
document.getElementById('MaLSP').addEventListener('change', async function() {
    const selectedMaLSP = this.value;
    
    if (changeCodeEnabled && selectedMaLSP && selectedMaLSP !== currentMaLSP) {
        await generateAndShowNewCode(selectedMaLSP);
    } else if (changeCodeEnabled && selectedMaLSP === currentMaLSP) {
        previewNewCode.textContent = 'Loại sản phẩm không thay đổi, mã sẽ giữ nguyên';
        newCodeContainer.style.display = 'none';
    } else if (!changeCodeEnabled) {
        newCodeContainer.style.display = 'none';
    }
});

// Preview ảnh
document.getElementById('HinhAnh').addEventListener('change', function(event){
    const file = event.target.files[0];
    if(file){
        document.getElementById('preview').src = URL.createObjectURL(file);
    }
});

// Validate functions
function validateField(inputId, errorId, message){
    const input = document.getElementById(inputId);
    const error = document.getElementById(errorId);
    if(input.value.trim() === ''){
        error.innerText = message;
        input.classList.add('is-invalid');
        return false;
    } else {
        error.innerText = '';
        input.classList.remove('is-invalid');
        return true;
    }
}

function validateSelect(selectId, errorId, message){
    const select = document.getElementById(selectId);
    const error = document.getElementById(errorId);
    if(select.value === ''){
        error.innerText = message;
        select.classList.add('is-invalid');
        return false;
    } else {
        error.innerText = '';
        select.classList.remove('is-invalid');
        return true;
    }
}

function validateGiaGoc(){
    const input = document.getElementById('GiaGoc');
    const error = document.getElementById('errorGiaGoc');
    const value = parseFloat(input.value);
    if(input.value.trim() === ''){
        error.innerText = 'Giá gốc không được để trống';
        input.classList.add('is-invalid');
        return false;
    }
    if(isNaN(value) || value <= 0){
        error.innerText = 'Giá gốc phải lớn hơn 0';
        input.classList.add('is-invalid');
        return false;
    }
    error.innerText = '';
    input.classList.remove('is-invalid');
    return true;
}

function validateGiaGiam(){
    const giaGoc = parseFloat(document.getElementById('GiaGoc').value);
    const input = document.getElementById('GiaGiam');
    const error = document.getElementById('errorGiaGiam');
    const value = input.value.trim();
    
    if (value === '') {
        error.innerText = '';
        input.classList.remove('is-invalid');
        return true;
    }
    
    const giamNum = parseFloat(value);
    if(isNaN(giamNum) || giamNum < 0){
        error.innerText = 'Giá giảm không hợp lệ';
        input.classList.add('is-invalid');
        return false;
    }
    if(giamNum > giaGoc){
        error.innerText = 'Giá giảm không được lớn hơn giá gốc';
        input.classList.add('is-invalid');
        return false;
    }
    error.innerText = '';
    input.classList.remove('is-invalid');
    return true;
}

// Blur events
document.getElementById('TenSP').addEventListener('blur', function(){
    validateField('TenSP', 'errorTenSP', 'Tên sản phẩm không được để trống');
});
document.getElementById('MoTa').addEventListener('blur', function(){
    validateField('MoTa', 'errorMoTa', 'Mô tả không được để trống');
});
document.getElementById('GiaGoc').addEventListener('blur', validateGiaGoc);
document.getElementById('GiaGiam').addEventListener('blur', validateGiaGiam);
document.getElementById('MaNCC').addEventListener('change', function(){
    validateSelect('MaNCC', 'errorMaNCC', 'Vui lòng chọn nhà cung cấp');
});
document.getElementById('MaLSP').addEventListener('change', function(){
    validateSelect('MaLSP', 'errorMaLSP', 'Vui lòng chọn loại sản phẩm');
});

// Input events
document.getElementById('TenSP').addEventListener('input', function(){
    validateField('TenSP', 'errorTenSP', 'Tên sản phẩm không được để trống');
});
document.getElementById('MoTa').addEventListener('input', function(){
    validateField('MoTa', 'errorMoTa', 'Mô tả không được để trống');
});
document.getElementById('GiaGoc').addEventListener('input', validateGiaGoc);
document.getElementById('GiaGiam').addEventListener('input', validateGiaGiam);

// Submit
document.getElementById('productForm').addEventListener('submit', function(e){
    let isValid = true;
    if(!validateField('TenSP', 'errorTenSP', 'Tên sản phẩm không được để trống')) isValid = false;
    if(!validateGiaGoc()) isValid = false;
    if(!validateGiaGiam()) isValid = false;
    if(!validateField('MoTa', 'errorMoTa', 'Mô tả không được để trống')) isValid = false;
    if(!validateSelect('MaNCC', 'errorMaNCC', 'Vui lòng chọn nhà cung cấp')) isValid = false;
    if(!validateSelect('MaLSP', 'errorMaLSP', 'Vui lòng chọn loại sản phẩm')) isValid = false;
    
    if(!isValid) e.preventDefault();
});
</script>

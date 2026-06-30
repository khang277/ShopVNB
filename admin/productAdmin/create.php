<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/ShopVNB/includes/connect.php';

// =========================
// TẠO MÃ SẢN PHẨM TỰ ĐỘNG DỰA THEO LOẠI SẢN PHẨM
// =========================
function generateMaSP($conn, $maLSP) {
    // Lấy tiền tố từ mã loại sản phẩm
    $prefixMap = [
        'LSP001' => 'VOT',    // Vợt cầu lông
        'LSP002' => 'GIAY',   // Giày cầu lông
        'LSP003' => 'AO',     // Áo cầu lông
        'LSP004' => 'QUAN',   // Quần cầu lông
        'LSP005' => 'VAY',    // Váy cầu lông
        'LSP006' => 'PHU',    // Phụ kiện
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

// =========================
// LẤY DANH SÁCH NCC
// =========================
$nccList = $conn->query("SELECT MaNCC, TenNCC FROM NhaCungCap");

// =========================
// LẤY DANH SÁCH LOẠI SẢN PHẨM
// =========================
$loaiList = $conn->query("SELECT MaLSP, TenLSP FROM LoaiSanPham ORDER BY TenLSP");

// =========================
// THÊM SẢN PHẨM
// =========================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $TenSP   = trim($_POST["TenSP"]);
    $GiaGoc  = trim($_POST["GiaGoc"]);
    $GiaGiam = trim($_POST["GiaGiam"]);
    $MoTa    = trim($_POST["MoTa"]);
    $MaNCC   = trim($_POST["MaNCC"]);
    $MaLSP   = trim($_POST["MaLSP"]);

    // Xử lý giá giảm: nếu để trống thì set thành 0
    if ($GiaGiam === '') {
        $GiaGiam = 0;
    }

    // Kiểm tra đã chọn loại sản phẩm chưa
    if (empty($MaLSP)) {
        echo "<script>alert('Vui lòng chọn loại sản phẩm!');</script>";
        goto skip_insert;
    }
    
    // Tự động tạo mã sản phẩm
    $MaSP = generateMaSP($conn, $MaLSP);

    // =========================
    // VALIDATE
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

    if (!empty($errors)) {
        echo "<script>alert('" . implode("\\n", $errors) . "');</script>";
    } else {
        // =========================
        // UPLOAD ẢNH
        // =========================
        $HinhAnh = '';
        if (!empty($_FILES["HinhAnh"]["name"])) {
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/ShopVNB/images/products/";
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileName = basename($_FILES["HinhAnh"]["name"]);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed)) {
                echo "<script>alert('Chỉ cho phép ảnh JPG, JPEG, PNG, WEBP');</script>";
                goto skip_insert;
            }
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
            $saveName = $safeName . '.' . $ext;
            $targetPath = $uploadDir . $saveName;
            if (file_exists($targetPath)) {
                $count = 1;
                while (file_exists($uploadDir . $safeName . "($count)." . $ext)) $count++;
                $saveName = $safeName . "($count)." . $ext;
                $targetPath = $uploadDir . $saveName;
            }
            if (move_uploaded_file($_FILES["HinhAnh"]["tmp_name"], $targetPath)) {
                $HinhAnh = $saveName;
            } else {
                echo "<script>alert('Upload ảnh thất bại');</script>";
                goto skip_insert;
            }
        }

        // =========================
        // INSERT DATABASE
        // =========================
        $stmt = $conn->prepare("INSERT INTO SanPham (MaSP, TenSP, MaNCC, MaLSP, GiaGoc, GiaGiam, MoTa, HinhAnh, NgayCapNhat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssddss", $MaSP, $TenSP, $MaNCC, $MaLSP, $GiaGoc, $GiaGiam, $MoTa, $HinhAnh);
        if ($stmt->execute()) {
            echo "<script>alert('Thêm sản phẩm thành công. Mã: $MaSP'); window.location.href='../admin/index.php?page=productAdmin';</script>";
            exit();
        } else {
            echo "<script>alert('Lỗi khi thêm sản phẩm: " . addslashes($stmt->error) . "');</script>";
        }
        $stmt->close();
    }
    skip_insert: // nhãn để bỏ qua insert khi có lỗi
}
?>

<div class="card-box">
    <h3 class="text-start text-primary mb-4">Thêm sản phẩm</h3>    
    <form method="POST" enctype="multipart/form-data" id="productForm">
        <div class="row">
            <!-- ĐÃ XÓA Ô NHẬP MÃ SẢN PHẨM -->
            
            <div class="col-md-6 mb-3">
                <label class="form-label required">Tên sản phẩm</label>
                <input type="text" id="TenSP" name="TenSP" class="form-control" value="<?= isset($_POST['TenSP']) ? htmlspecialchars($_POST['TenSP']) : '' ?>">
                <div class="error-message" id="errorTenSP"></div>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label required">Nhà cung cấp</label>
                <select name="MaNCC" id="MaNCC" class="form-select">
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php while ($ncc = $nccList->fetch_assoc()): ?>
                        <option value="<?= $ncc['MaNCC'] ?>" <?= (isset($_POST['MaNCC']) && $_POST['MaNCC'] == $ncc['MaNCC']) ? 'selected' : '' ?>><?= htmlspecialchars($ncc['TenNCC']) ?></option>
                    <?php endwhile; ?>
                </select>
                <div class="error-message" id="errorMaNCC"></div>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label required">Loại sản phẩm</label>
                <select name="MaLSP" id="MaLSP" class="form-select">
                    <option value="">-- Chọn loại sản phẩm --</option>
                    <?php while ($loai = $loaiList->fetch_assoc()): ?>
                        <option value="<?= $loai['MaLSP'] ?>" <?= (isset($_POST['MaLSP']) && $_POST['MaLSP'] == $loai['MaLSP']) ? 'selected' : '' ?>><?= htmlspecialchars($loai['TenLSP']) ?></option>
                    <?php endwhile; ?>
                </select>
                <div class="error-message" id="errorMaLSP"></div>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label required">Giá gốc</label>
                <input type="number" id="GiaGoc" name="GiaGoc" class="form-control" step="1000" min="0" value="<?= isset($_POST['GiaGoc']) ? htmlspecialchars($_POST['GiaGoc']) : '' ?>">
                <div class="error-message" id="errorGiaGoc"></div>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label">Giá giảm <span class="optional"></span></label>
                <input type="number" id="GiaGiam" name="GiaGiam" class="form-control" step="1000" min="0" value="<?= isset($_POST['GiaGiam']) ? htmlspecialchars($_POST['GiaGiam']) : '' ?>">
                <div class="error-message" id="errorGiaGiam"></div>
                <small class="text-muted">Để trống nếu sản phẩm không giảm giá</small>
            </div>
            
            <div class="col-12 mb-3">
                <label class="form-label required">Mô tả</label>
                <textarea id="MoTa" name="MoTa" rows="4" class="form-control"><?= isset($_POST['MoTa']) ? htmlspecialchars($_POST['MoTa']) : '' ?></textarea>
                <div class="error-message" id="errorMoTa"></div>
            </div>
            
            <div class="col-12 mb-3">
                <label class="form-label">Hình ảnh</label>
                <input type="file" name="HinhAnh" id="HinhAnh" class="form-control" accept="image/*">
                <small class="text-muted">Chọn ảnh sản phẩm</small>
            </div>
            
            <div class="col-12 mb-4 text-center">
                <img id="preview" class="preview-img">
            </div>
        </div>
        <div class="text-center d-flex justify-content-center gap-3">
            <button type="submit" class="btn btn-success px-4">Thêm sản phẩm</button>
            <a href="../admin/index.php?page=productAdmin" class="btn btn-secondary px-4">Quay lại</a>
        </div>
    </form>
</div>

<script>
// Mapping mã loại -> tiền tố
const prefixMap = {
    'LSP001': 'VOT',
    'LSP002': 'GIAY',
    'LSP003': 'AO',
    'LSP004': 'QUAN',
    'LSP005': 'VAY',
    'LSP006': 'PHU',
    'LSP007': 'BALO'
};

// Hàm lấy số lớn nhất theo prefix (gọi AJAX)
async function getMaxNumber(prefix) {
    try {
        const response = await fetch(`../admin/productadmin/getMaxMaSP.php?prefix=${prefix}`);
        const data = await response.json();
        return data.maxNumber || 0;
    } catch (error) {
        console.error('Error:', error);
        return 0;
    }
}

// Hàm tạo mã mới
async function generatePreviewCode() {
    const maLSP = document.getElementById('MaLSP').value;
    const codePreviewArea = document.getElementById('codePreviewArea');
    const previewCodeSpan = document.getElementById('previewCode');
    
    if (!maLSP) {
        codePreviewArea.style.display = 'none';
        return;
    }
    
    const prefix = prefixMap[maLSP];
    if (!prefix) {
        codePreviewArea.style.display = 'none';
        return;
    }
    
    // Lấy số lớn nhất hiện tại
    const maxNumber = await getMaxNumber(prefix);
    const newNumber = maxNumber + 1;
    const newCode = prefix + String(newNumber).padStart(3, '0');
    
    previewCodeSpan.textContent = newCode;
    codePreviewArea.style.display = 'block';
}

// Xem trước ảnh
document.getElementById('HinhAnh').addEventListener('change', function(e){
    const file = e.target.files[0];
    const preview = document.getElementById('preview');
    if(file){
        const reader = new FileReader();
        reader.onload = function(ev) { preview.src = ev.target.result; preview.style.display = 'block'; }
        reader.readAsDataURL(file);
    } else { preview.style.display = 'none'; preview.src = ''; }
});

// Validate field
function validateField(inputId, errorId, message, required = true){
    const input = document.getElementById(inputId);
    const error = document.getElementById(errorId);
    if(!input) return;
    const check = () => {
        if(required && input.value.trim() === ''){
            error.innerText = message;
            input.classList.add('is-invalid');
        } else {
            error.innerText = '';
            input.classList.remove('is-invalid');
        }
    };
    input.addEventListener('blur', check);
    input.addEventListener('input', check);
}

// Validate các trường bắt buộc
validateField('TenSP', 'errorTenSP', 'Tên sản phẩm không được để trống');
validateField('GiaGoc', 'errorGiaGoc', 'Giá gốc không được để trống');
validateField('MoTa', 'errorMoTa', 'Mô tả không được để trống');
validateField('MaNCC', 'errorMaNCC', 'Vui lòng chọn nhà cung cấp');
validateField('MaLSP', 'errorMaLSP', 'Vui lòng chọn loại sản phẩm');

// Validate giá giảm
const giaGiam = document.getElementById('GiaGiam');
const errorGiaGiam = document.getElementById('errorGiaGiam');
const giaGoc = document.getElementById('GiaGoc');

function validateGiaGiam() {
    const giam = giaGiam.value.trim();
    const goc = parseFloat(giaGoc.value);
    
    if (giam === '') {
        errorGiaGiam.innerText = '';
        giaGiam.classList.remove('is-invalid');
        return true;
    }
    
    const giamNum = parseFloat(giam);
    if (isNaN(giamNum) || giamNum < 0) {
        errorGiaGiam.innerText = 'Giá giảm không hợp lệ';
        giaGiam.classList.add('is-invalid');
        return false;
    }
    
    if (giamNum > goc && goc > 0) {
        errorGiaGiam.innerText = 'Giá giảm không được lớn hơn giá gốc';
        giaGiam.classList.add('is-invalid');
        return false;
    }
    
    errorGiaGiam.innerText = '';
    giaGiam.classList.remove('is-invalid');
    return true;
}

giaGiam.addEventListener('blur', validateGiaGiam);
giaGiam.addEventListener('input', validateGiaGiam);
giaGoc.addEventListener('input', validateGiaGiam);

// Khi chọn loại sản phẩm, hiển thị mã sẽ tạo
document.getElementById('MaLSP').addEventListener('change', generatePreviewCode);
</script>

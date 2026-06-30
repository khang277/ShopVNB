<?php
require('../includes/connect.php');
require('../includes/header.php');

$maSP = isset($_GET['MaSP']) ? trim($_GET['MaSP']) : '';

$masp_sql = $conn->real_escape_string($maSP);
$sql = "
    SELECT sp.*, lsp.MaLSP, ncc.TenNCC 
    FROM SanPham sp 
    LEFT JOIN LoaiSanPham lsp ON sp.MaLSP = lsp.MaLSP
    LEFT JOIN NhaCungCap ncc ON ncc.MaNCC = sp.MaNCC 
    WHERE sp.MaSP = '$masp_sql'
";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    echo "<div class='container my-5'><h4 class='text-center text-muted'>Không tìm thấy sản phẩm!</h4></div>";
    include('../includes/footer.html');
    exit;
}

$sp = $result->fetch_assoc();
$MaSP = $sp['MaSP'];
$result_sl = $conn->query("SELECT SUM(SoLuong) AS TongSL FROM SanPham_KichCo WHERE MaSP='$MaSP'");
$row_sl = $result_sl->fetch_assoc();
$tongSoLuong = $row_sl['TongSL'] ?? 0;

// Kiểm tra hết hàng
$isOutOfStock = ($tongSoLuong <= 0);

// Tạo URL tuyệt đối đến cart.php
$protocol = isset($_SERVER['HTTPS']) ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$cartUrl = $protocol . '://' . $host . '/ShopVNB/cart.php';
?>

<link rel="stylesheet" href="/SHOPVNB/includes/css/styles.css?v=<?php echo time(); ?>" type="text/css">

<style>
.toast-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background-color: #28a745;
    color: white;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideInRight 0.3s ease;
    font-size: 16px;
    font-weight: 500;
}

.toast-notification.error {
    background-color: #dc3545;
}

.toast-notification i {
    font-size: 20px;
}

.out-of-stock-message {
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    margin-top: 20px;
    width: 64%;
}

.out-of-stock-message i {
    font-size: 24px;
    color: #dc3545;
    margin-right: 10px;
}

.out-of-stock-message span {
    color: #721c24;
    font-size: 16px;
    font-weight: 500;
}

@keyframes slideInRight {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes fadeOut {
    from { opacity: 1; }
    to { opacity: 0; }
}
</style>

<div class="container my-5">
    <div class="detailproduct">
        <div class="row g-5">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="border rounded shadow-sm p-3 bg-white">
                    <img src="../images/products/<?php echo htmlspecialchars($sp['HinhAnh']); ?>"
                        class="img-fluid" alt="<?php echo htmlspecialchars($sp['TenSP']); ?>">
                </div>
                <div class="mt-4">
                    <strong class="p-3">Mô tả:</strong><hr class="my-2">   
                    <p class="mt-2"><?php echo nl2br(htmlspecialchars($sp['MoTa'] ?? '')); ?></p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-7 ">
                <h3 class="text-uppercase mb-3"><?php echo htmlspecialchars($sp['TenSP']); ?></h3>
                <p><strong>Mã: </strong><span class="text-danger"><?php echo htmlspecialchars($sp['MaSP']); ?></span></p>
                <p><strong>Thương hiệu: </strong> <span class="text-danger"><?php echo htmlspecialchars($sp['TenNCC']); ?></span> ||
                <strong>Tình trạng: </strong>
                    <?php echo $tongSoLuong > 0 ? '<span class="text-success">Còn hàng</span>' : '<span class="text-danger">Hết hàng</span>'; ?>

                <div class="d-flex align-items-center gap-3 my-3">
                    <?php if ($sp['GiaGiam'] > 0 && $sp['GiaGiam'] < $sp['GiaGoc']): ?>
                        <span class="fs-3 text-danger fw-bold"><?php echo number_format($sp['GiaGiam'], 0, ',', '.'); ?> đ</span>
                        <span class="fs-6 text-decoration-line-through text-secondary">Giá niêm yết: <?php echo number_format($sp['GiaGoc'], 0, ',', '.'); ?> đ</span>
                    <?php else: ?>
                        <span class="fs-3 text-dark fw-bold"><?php echo number_format($sp['GiaGoc'], 0, ',', '.'); ?> đ</span>
                    <?php endif; ?>
                </div>

                <div class="uu-dai-box mt-2 p-3 border rounded-3">
                    <h5 class="fw-bold text-danger mb-3"><i class="bi bi-gift-fill me-2 text-danger"></i> ƯU ĐÃI</h5>
                    <ul class="list-unstyled mb-3">
                        <li><i class="bi bi-check-circle-fill text-primary me-2"></i> Tặng 2 Quấn cán vợt Cầu Lông: <span class="text-danger">VNB 001, VS002</span> hoặc <span class="text-danger">Joto 001</span></li>
                        <li><i class="bi bi-check-circle-fill text-primary me-2"></i> Sản phẩm cam kết chính hãng</li>
                        <li><i class="bi bi-check-circle-fill text-primary me-2"></i> Một số sản phẩm được tặng bao hoặc bao nhung bảo vệ</li>
                        <li><i class="bi bi-check-circle-fill text-primary me-2"></i> Thanh toán sau khi kiểm tra hàng</li>
                        <li><i class="bi bi-check-circle-fill text-primary me-2"></i> Bảo hành chính hãng theo nhà sản xuất</li>
                    </ul>
                    <h6 class="fw-bold text-danger mb-2"><i class="bi bi-gift text-warning me-2"></i> Ưu đãi thêm khi mua tại <span class="text-danger">VNB Premium</span></h6>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-check2-square text-success me-2"></i> Sơn logo mặt vợt miễn phí</li>
                        <li><i class="bi bi-check2-square text-success me-2"></i> Bảo hành lưới đan trong 72 giờ</li>
                        <li><i class="bi bi-check2-square text-success me-2"></i> Thay gen vợt miễn phí trọn đời</li>
                        <li><i class="bi bi-check2-square text-success me-2"></i> Tích lũy điểm thành viên Premium</li>
                        <li><i class="bi bi-check2-square text-success me-2"></i> Voucher giảm giá cho lần sau</li>
                    </ul>
                </div>
                
                <?php if (!$isOutOfStock): ?>
                <!-- Form chỉ hiển thị khi còn hàng -->
                <form method="POST" id="productForm">
                    <input type="hidden" name="form_action" value="add">
                    <input type="hidden" name="MaSP" value="<?php echo $sp['MaSP']; ?>">
                    <input type="hidden" name="selectedSize" id="selectedSize" value="">
                    <input type="hidden" name="soluong" id="soluongInput" value="1">

                    <div class="mt-3">
                        <label class="fw-semibold">Kích cỡ:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php
                            $sql_size = "SELECT spk.MaSize, kc.TenSize, spk.SoLuong FROM SanPham_KichCo spk JOIN KichCo kc ON spk.MaSize = kc.MaSize WHERE spk.MaSP = '" . $conn->real_escape_string($sp['MaSP']) . "' AND spk.SoLuong > 0";
                            $rs_size = $conn->query($sql_size);
                            if ($rs_size && $rs_size->num_rows > 0) {
                                while ($sz = $rs_size->fetch_assoc()) {
                                    echo '<button type="button" class="btn btn-outline-danger btn-size" data-size="'.$sz['MaSize'].'" data-qty="'.$sz['SoLuong'].'">'.$sz['TenSize'].'</button>';
                                }
                            }
                            ?>
                        </div>
                        <div id="sizeError" class="text-danger mt-2" style="display: none; font-size: 14px;"> Vui lòng chọn size</div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-3">
                        <label for="soluong" class="fw-semibold">Số lượng:</label>
                        <div class="input-group" style="width:130px;">
                            <button type="button" class="btn btn-outline-danger" id="minusBtn">-</button>
                            <input type="number" name="soluong_display" id="soluong" value="0" max="<?php echo $tongSoLuong; ?>" class="form-control text-center">
                            <button type="button" class="btn btn-outline-danger" id="plusBtn">+</button>
                        </div>
                    </div>
                    
                    <div id="quantityError" class="text-danger mt-2" style="display: none; font-size: 14px;"> Vui lòng chọn số lượng</div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-success w-20">Thêm vào giỏ hàng</button>
                    </div>
                </form>
                <?php else: ?>
                <!-- Thông báo hết hàng - thay thế form -->
                <div class="out-of-stock-message">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>Sản phẩm này hiện đã hết hàng. Vui lòng quay lại sau!</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <hr class="custom-divider">
        <div class="mt-5">
            <h4 class="mb-4 text-center text-uppercase fw-bold text-danger">Sản phẩm tương tự</h4>
            <div id="similarProductsCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                <?php
                $sql_lq = "SELECT MaSP, TenSP, HinhAnh, GiaGoc, GiaGiam FROM SanPham WHERE MaLSP = '" . $conn->real_escape_string($sp['MaLSP']) . "' AND MaSP != '$maSP' LIMIT 8";
                $rs_lq = $conn->query($sql_lq);
                if ($rs_lq && $rs_lq->num_rows > 0) {
                    $count = 0;
                    while ($row = $rs_lq->fetch_assoc()) {
                        if ($count % 4 == 0) echo '<div class="carousel-item '.($count == 0 ? 'active' : '').'"><div class="row g-3 justify-content-center">';
                        echo '<div class="col-6 col-md-3"><div class="card h-100 shadow-sm border-0 small-product"><img src="../images/products/' . htmlspecialchars($row['HinhAnh']) . '" class="card-img-top" alt="' . htmlspecialchars($row['TenSP']) . '"><div class="card-body text-center p-2"><h6 class="card-title mb-1">' . htmlspecialchars($row['TenSP']) . '</h6><p class="text-danger fw-semibold mb-1 small">' . number_format($row['GiaGiam'], 0, ',', '.') . ' đ</p><a href="detail.php?MaSP=' . $row['MaSP'] . '" class="btn btn-outline-danger btn-sm py-0 px-2">Xem</a></div></div></div>';
                        if ($count % 4 == 3) echo '</div></div>';
                        $count++;
                    }
                    if ($count % 4 != 0) echo '</div></div>';
                } else {
                    echo '<p class="text-muted text-center">Không có sản phẩm tương tự.</p>';
                }
                ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#similarProductsCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                <button class="carousel-control-next" type="button" data-bs-target="#similarProductsCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
            </div>
        </div>
    </div>
</div>

<?php if (!$isOutOfStock): ?>
<script>
const form = document.getElementById('productForm');
const input = document.getElementById('soluong');
const selectedSizeInput = document.getElementById('selectedSize');
const quantityError = document.getElementById('quantityError');
const sizeError = document.getElementById('sizeError');

const CART_URL = '<?= $cartUrl ?>';

function showToast(message, isError = false) {
    const oldToast = document.querySelector('.toast-notification');
    if (oldToast) oldToast.remove();
    const toast = document.createElement('div');
    toast.className = 'toast-notification' + (isError ? ' error' : '');
    toast.innerHTML = `<i class="bi ${isError ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill'}"></i><span>${message}</span>`;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Hàm cập nhật số lượng giỏ hàng trên header
function updateCartCount(count) {
    // Tìm tất cả các phần tử hiển thị số lượng giỏ hàng
    const cartCountElements = document.querySelectorAll('.cart-count, .cart-badge, #cartCount');
    
    cartCountElements.forEach(element => {
        if (element) {
            element.textContent = count;
            if (count > 0) {
                element.style.display = 'inline-block';
            } else {
                element.style.display = 'none';
            }
        }
    });
    
    // Cập nhật cả trong localStorage nếu có
    localStorage.setItem('cartCount', count);
    
    console.log('Đã cập nhật số lượng giỏ hàng: ' + count);
}

function updateQuantity(value) {
    let newValue = value;
    const maxVal = parseInt(input.max);
    if (newValue > maxVal) {
        newValue = maxVal;
    } else if (newValue < 0) {
        newValue = 0;
    }
    input.value = newValue;
    document.getElementById('soluongInput').value = newValue;
}

function resetErrors() {
    quantityError.style.display = 'none';
    sizeError.style.display = 'none';
}

// Lấy số lượng giỏ hàng hiện tại từ server
function fetchCurrentCartCount() {
    fetch('/ShopVNB/cart.php?action=getCount', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.count !== undefined) {
            updateCartCount(data.count);
        }
    })
    .catch(error => console.error('Lỗi lấy số lượng giỏ hàng:', error));
}

document.querySelectorAll('.btn-size').forEach(btn => {
    btn.addEventListener('click', function() {
        resetErrors();
        document.querySelectorAll('.btn-size').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        selectedSizeInput.value = this.dataset.size;
        const maxQty = parseInt(this.dataset.qty);
        input.max = maxQty;
        let currentVal = parseInt(input.value);
        if (currentVal > maxQty) updateQuantity(maxQty);
        else if (currentVal < 1) {
            input.value = 0;
            document.getElementById('soluongInput').value = 0;
        }
    });
});

document.getElementById('plusBtn').addEventListener('click', () => {
    resetErrors();
    let currentVal = parseInt(input.value);
    if (isNaN(currentVal)) currentVal = 0;
    updateQuantity(currentVal + 1);
});

document.getElementById('minusBtn').addEventListener('click', () => {
    resetErrors();
    let currentVal = parseInt(input.value);
    if (isNaN(currentVal)) currentVal = 0;
    updateQuantity(currentVal - 1);
});

input.addEventListener('input', () => {
    resetErrors();
    let currentVal = parseInt(input.value);
    if (isNaN(currentVal)) { updateQuantity(0); return; }
    if (currentVal > parseInt(input.max)) {
        updateQuantity(parseInt(input.max));
        return;
    }
    if (currentVal < 0) { updateQuantity(0); return; }
    updateQuantity(currentVal);
});

input.addEventListener('blur', () => {
    let currentVal = parseInt(input.value);
    if (isNaN(currentVal) || currentVal < 1) {
        updateQuantity(0);
    }
});

form.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const sizeButtons = document.querySelectorAll('.btn-size');
    resetErrors();
    
    // Kiểm tra size
    if (sizeButtons.length > 0) {
        if (!selectedSizeInput.value || selectedSizeInput.value.trim() === "") {
            sizeError.style.display = 'block';
            sizeError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }
    } else {
        selectedSizeInput.value = "-";
    }
    
    // Kiểm tra số lượng
    let currentQuantity = parseInt(input.value);
    if (isNaN(currentQuantity) || currentQuantity < 1) {
        quantityError.style.display = 'block';
        quantityError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }
    
    // Kiểm tra số lượng vượt quá tồn kho
    if (currentQuantity > parseInt(input.max)) {
        quantityError.textContent = 'Số lượng bạn chọn vượt quá tồn kho của size này!';
        quantityError.style.display = 'block';
        return false;
    }
    
    const formData = new FormData(form);
    
    fetch(CART_URL, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message);
            
            // Cập nhật số lượng giỏ hàng ngay lập tức
            if (data.cartCount !== undefined) {
                updateCartCount(data.cartCount);
            } else {
                // Nếu server không trả về cartCount, gọi API riêng để lấy
                fetchCurrentCartCount();
            }
            
            // Reset số lượng về 0 sau khi thêm thành công
            updateQuantity(0);
            // Bỏ chọn size
            document.querySelectorAll('.btn-size').forEach(b => b.classList.remove('active'));
            selectedSizeInput.value = '';
        } else {
            showToast(data.message || 'Có lỗi xảy ra!', true);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Lỗi: ' + error.message, true);
    });
    
    return false;
});

document.querySelectorAll('.btn-size').forEach(btn => {
    btn.addEventListener('click', () => sizeError.style.display = 'none');
});
input.addEventListener('click', () => quantityError.style.display = 'none');

// Khởi tạo: lấy số lượng giỏ hàng hiện tại khi trang load
document.addEventListener('DOMContentLoaded', function() {
    fetchCurrentCartCount();
});
</script>
<?php endif; ?>

<?php require('../includes/footer.html'); ?>
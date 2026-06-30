<?php
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function jsonResponse($success, $message, $cartCount = null) {
    header('Content-Type: application/json');
    $response = ['success' => $success, 'message' => $message];
    if ($cartCount !== null) {
        $response['cartCount'] = $cartCount;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// Lấy số lượng giỏ hàng hiện tại
function getCartCount() {
    $total = 0;
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $total += intval($item['Soluong'] ?? 0);
        }
    }
    return $total;
}

// Action getCount - lấy số lượng giỏ hàng qua AJAX
if (isset($_GET['action']) && $_GET['action'] === 'getCount') {
    header('Content-Type: application/json');
    echo json_encode(['count' => getCartCount()]);
    exit;
}

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Xử lý thêm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_action']) && $_POST['form_action'] === 'add') {
    $MaSP = $_POST['MaSP'] ?? "";
    $Size = $_POST['selectedSize'] ?? "";
    $Soluong = max(1, intval($_POST['soluong'] ?? 1));

    if ($MaSP) {
        $Size = !empty($Size) ? $Size : 'default';
        $key = $MaSP . '-' . $Size;

        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['Soluong'] += $Soluong;
        } else {
            $_SESSION['cart'][$key] = [
                'MaSP' => $MaSP,
                'Size' => $Size,
                'Soluong' => $Soluong
            ];
        }
        
        $cartCount = getCartCount();
        
        if ($isAjax) {
            $tenSP = 'Sản phẩm';
            if (file_exists(__DIR__ . '/includes/connect.php')) {
                require(__DIR__ . '/includes/connect.php');
                $sql = "SELECT TenSP FROM SanPham WHERE MaSP = '" . $conn->real_escape_string($MaSP) . "'";
                $rs = $conn->query($sql);
                if ($rs && $row = $rs->fetch_assoc()) {
                    $tenSP = $row['TenSP'];
                }
                $conn->close();
            }
            jsonResponse(true, 'Đã thêm ' . $Soluong . ' ' . $tenSP . ' vào giỏ hàng!', $cartCount);
        }
    } else {
        if ($isAjax) jsonResponse(false, 'Không tìm thấy sản phẩm!');
    }
    
    if (!$isAjax) {
        header('Location: cart.php');
        exit;
    }
}

require(__DIR__ . '/includes/connect.php');

// Xử lý xóa sản phẩm
if (isset($_POST['action']) && $_POST['action'] === 'remove') {
    $key = $_POST['key'] ?? "";
    if (isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
    }
    
    if ($isAjax) {
        jsonResponse(true, 'Đã xóa sản phẩm!', getCartCount());
    }
    header('Location: cart.php');
    exit;
}

// Xử lý cập nhật số lượng
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    if (isset($_POST['soluong']) && is_array($_POST['soluong'])) {
        foreach ($_POST['soluong'] as $key => $sl) {
            if (isset($_SESSION['cart'][$key])) {
                $_SESSION['cart'][$key]['Soluong'] = max(1, intval($sl));
            }
        }
    }
    
    if ($isAjax) {
        jsonResponse(true, 'Đã cập nhật giỏ hàng!', getCartCount());
    }
    header('Location: cart.php');
    exit;
}

$successMsg = $_SESSION['successMsg'] ?? "";
$errorMsg   = $_SESSION['errorMsg'] ?? "";
unset($_SESSION['successMsg'], $_SESSION['errorMsg']);

$sanpham = [];
$tongtien = 0;

if (!empty($_SESSION['cart'])) {
    $keys = array_keys($_SESSION['cart']);
    $maSPs = array_unique(array_map(fn($k) => explode('-', $k)[0], $keys));
    
    if (!empty($maSPs)) {
        $sql = "SELECT MaSP, TenSP, GiaGoc, GiaGiam, HinhAnh FROM SanPham 
                WHERE MaSP IN ('" . implode("','", array_map([$conn, 'real_escape_string'], $maSPs)) . "')";
        $rs = $conn->query($sql);
        $dataSP = [];
        while ($row = $rs->fetch_assoc()) {
            $dataSP[$row['MaSP']] = $row;
        }

        foreach ($_SESSION['cart'] as $key => $item) {
            $MaSP = $item['MaSP'];
            if (!isset($dataSP[$MaSP])) continue;
            $sp = $dataSP[$MaSP];
            $gia = !empty($sp['GiaGiam']) && $sp['GiaGiam'] > 0 ? $sp['GiaGiam'] : $sp['GiaGoc'];
            
            if ($item['Size'] !== 'default') {
                $sql_size = "SELECT TenSize FROM KichCo WHERE MaSize = '" . $conn->real_escape_string($item['Size']) . "'";
                $rs_size = $conn->query($sql_size);
                $sp['TenSize'] = ($rs_size && $row_size = $rs_size->fetch_assoc()) ? $row_size['TenSize'] : $item['Size'];
            } else {
                $sp['TenSize'] = 'Không chọn size';
            }
            
            $sp['SoLuong'] = $item['Soluong'];
            $sp['ThanhTien'] = $gia * $item['Soluong'];
            $tongtien += $sp['ThanhTien'];
            $sanpham[$key] = $sp;
        }
    }
}
$conn->close();

require(__DIR__ . '/includes/header.php');
?>

<div class="container my-5">
    <h3 class="text-center mb-4 text-danger text-uppercase fw-bold">Giỏ hàng của bạn</h3>

    <?php if ($successMsg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($successMsg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($errorMsg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($errorMsg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($sanpham)): ?>
        <div class="text-center py-5">
            <img src="images/icon/tich.png" alt="Giỏ hàng trống" width="80" class="mb-4 opacity-50">
            <p class="text-muted fs-4">Giỏ hàng của bạn đang trống.</p>
            <a href="/SHOPVNB/index.php" class="btn btn-outline-danger btn-lg px-5">
                <i class="bi bi-cart-plus"></i> Tiếp tục mua sắm
            </a>
        </div>
    <?php else: ?>
        <form method="POST" action="cart.php" id="cartForm">
            <input type="hidden" name="action" value="update">
            <div class="table-responsive">
                <table class="table align-middle text-center table-hover">
                    <thead class="table-danger">
                        <tr>
                            <th>Hình</th>
                            <th>Tên sản phẩm</th>
                            <th>Size</th>
                            <th>Giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                            <th>Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sanpham as $key => $item): ?>
                        <tr>
                            <td>
                                <img src="images/products/<?= htmlspecialchars($item['HinhAnh']) ?>" 
                                     width="80" 
                                     class="rounded shadow-sm" 
                                     alt="<?= htmlspecialchars($item['TenSP']) ?>">
                            </td>
                            <td class="text-start fw-bold"><?= htmlspecialchars($item['TenSP']) ?></td>
                            <td><?= htmlspecialchars($item['TenSize']) ?></td>
                            <td><?= number_format($item['GiaGiam'] ?: $item['GiaGoc'], 0, ',', '.') ?> ₫</td>
                            <td style="width: 140px;">
                                <input type="number" 
                                       name="soluong[<?= $key ?>]" 
                                       value="<?= $item['SoLuong'] ?>" 
                                       min="1" 
                                       class="form-control text-center quantity-input"
                                       data-key="<?= $key ?>">
                            </td>
                            <td class="text-danger fw-bold fs-5"><?= number_format($item['ThanhTien'], 0, ',', '.') ?> ₫</td>
                            <td>
                                <button type="button" 
                                        class="btn btn-sm btn-outline-danger rounded-circle remove-item" 
                                        data-key="<?= $key ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-bold fs-5">Tổng cộng:</td>
                            <td class="text-danger fw-bold fs-5" id="totalAmount"><?= number_format($tongtien, 0, ',', '.') ?> ₫</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-3">
                <a href="/SHOPVNB/index.php" class="btn btn-outline-secondary btn-lg px-4">
                    <i class="bi bi-arrow-left"></i> Tiếp tục mua sắm
                </a>
                <div class="text-end">
                    <h4 class="mb-2">Tổng cộng: <span class="text-danger fw-bold"><?= number_format($tongtien, 0, ',', '.') ?> ₫</span></h4>
                    <?php if (isset($_SESSION['user'])): ?>
                        <a href="/SHOPVNB/checkout.php" class="btn btn-danger btn-lg px-5 py-3 fw-bold">
                            <i class="bi bi-bag-check-fill"></i> Thanh toán
                        </a>
                    <?php else: ?>
                        <a href="page/signin.php?redirect=cart" class="btn btn-warning btn-lg px-5 py-3 fw-bold">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập để đặt hàng
                        </a>
                        <p class="text-muted mt-2 small">Bạn cần đăng nhập để đặt hàng.</p>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
// Hàm cập nhật số lượng trên header
function updateHeaderCartCount(count) {
    // Tìm tất cả các phần tử hiển thị số lượng giỏ hàng
    const cartCountElements = document.querySelectorAll('.cart-count, .cart-badge, #cartCount, .cart-quantity');
    
    cartCountElements.forEach(el => {
        if (el) {
            el.textContent = count;
            if (count > 0) {
                el.style.display = 'inline-block';
                el.style.visibility = 'visible';
            } else {
                el.style.display = 'none';
            }
        }
    });
    
    // Lưu vào localStorage để đồng bộ giữa các tab
    localStorage.setItem('cartCount', count);
    
    console.log('Đã cập nhật số lượng giỏ hàng: ' + count);
}

// Hàm lấy số lượng giỏ hàng từ server
function fetchCartCount() {
    fetch('cart.php?action=getCount', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.count !== undefined) {
            updateHeaderCartCount(data.count);
        }
    })
    .catch(error => console.error('Lỗi lấy số lượng giỏ hàng:', error));
}

// Hàm cập nhật tổng tiền
function updateTotalAmount() {
    let total = 0;
    document.querySelectorAll('.quantity-input').forEach(input => {
        const row = input.closest('tr');
        const priceText = row.querySelector('td:nth-child(4)').innerText.replace('₫', '').replace(/\./g, '').trim();
        const price = parseInt(priceText);
        const quantity = parseInt(input.value);
        const thanhTien = price * quantity;
        
        const thanhTienCell = row.querySelector('td:nth-child(6)');
        thanhTienCell.innerHTML = thanhTien.toLocaleString('vi-VN') + ' ₫';
        thanhTienCell.classList.add('text-danger', 'fw-bold', 'fs-5');
        
        total += thanhTien;
    });
    
    const totalAmountSpan = document.querySelector('#totalAmount');
    if (totalAmountSpan) {
        totalAmountSpan.innerText = total.toLocaleString('vi-VN') + ' ₫';
    }
}

// Cập nhật số lượng với debounce
let updateTimeout;
document.querySelectorAll('.quantity-input').forEach(input => {
    input.addEventListener('change', function() {
        clearTimeout(updateTimeout);
        updateTimeout = setTimeout(() => {
            const formData = new FormData();
            formData.append('action', 'update');
            
            document.querySelectorAll('.quantity-input').forEach(inp => {
                const key = inp.getAttribute('data-key');
                formData.append(`soluong[${key}]`, inp.value);
            });
            
            fetch('cart.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateTotalAmount();
                    if (data.cartCount !== undefined) {
                        updateHeaderCartCount(data.cartCount);
                    } else {
                        fetchCartCount();
                    }
                }
            })
            .catch(error => console.error('Lỗi:', error));
        }, 500);
    });
});

// Xóa sản phẩm
document.querySelectorAll('.remove-item').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (confirm('Bạn có chắc muốn xóa sản phẩm này?')) {
            const key = this.getAttribute('data-key');
            const formData = new FormData();
            formData.append('action', 'remove');
            formData.append('key', key);
            
            fetch('cart.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Xóa dòng trong bảng
                    this.closest('tr').remove();
                    updateTotalAmount();
                    if (data.cartCount !== undefined) {
                        updateHeaderCartCount(data.cartCount);
                    } else {
                        fetchCartCount();
                    }
                    // Nếu giỏ hàng trống, reload trang
                    if (document.querySelectorAll('.quantity-input').length === 0) {
                        location.reload();
                    }
                }
            })
            .catch(error => console.error('Lỗi:', error));
        }
    });
});

// Lấy số lượng giỏ hàng khi trang load
document.addEventListener('DOMContentLoaded', function() {
    fetchCartCount();
});

// Lắng nghe sự kiện storage để đồng bộ giữa các tab
window.addEventListener('storage', function(e) {
    if (e.key === 'cartCount') {
        updateHeaderCartCount(e.newValue);
    }
});
</script>

<?php require(__DIR__ . '/includes/footer.html'); ?>

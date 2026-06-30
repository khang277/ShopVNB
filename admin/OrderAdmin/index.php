<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/ShopVNB/includes/connect.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/ShopVNB/includes/checkout_helpers.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['Role'] != 1) {
    echo "<script>
        alert('⚠️ BẠN KHÔNG CÓ QUYỀN TRUY CẬP TRANG NÀY!\n\nChức năng này chỉ dành cho quản trị viên.');
        window.location.href = '../login.php';
    </script>";
    exit();
}

ensureCheckoutSchema($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_order') {
    $maHDConfirm = trim($_POST['mahd'] ?? '');

    if ($maHDConfirm !== '') {
        $stmtConfirm = $conn->prepare("UPDATE HoaDon SET TrangThai = 'confirmed' WHERE MaHD = ? AND (TrangThai IS NULL OR TrangThai = '' OR TrangThai = 'pending')");
        if ($stmtConfirm) {
            $stmtConfirm->bind_param("s", $maHDConfirm);
            $stmtConfirm->execute();
            $stmtConfirm->close();
        }
    }

    $redirectParams = $_GET;
    $redirectParams['page'] = 'donhang';
    header('Location: index.php?' . http_build_query($redirectParams));
    exit();
}

// Khởi tạo biến lọc
$nam = isset($_GET['nam']) ? intval($_GET['nam']) : date('Y');
$thang = isset($_GET['thang']) ? intval($_GET['thang']) : 0;
$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$limit = 10;
$page_num = isset($_GET['p']) ? intval($_GET['p']) : 1;
$offset = ($page_num - 1) * $limit;

// Xây dựng điều kiện WHERE an toàn
$where = [];
$params = [];
$paramTypes = '';

// Lọc theo năm
if ($nam > 0) {
    $where[] = "YEAR(hd.NgayLap) = ?";
    $params[] = $nam;
    $paramTypes .= 'i';
}
// Lọc theo tháng (chỉ khi có năm và tháng >0)
if ($thang > 0 && $nam > 0) {
    $where[] = "MONTH(hd.NgayLap) = ?";
    $params[] = $thang;
    $paramTypes .= 'i';
}
// Lọc theo khoảng ngày
if ($from_date != '' && $to_date != '') {
    $where[] = "DATE(hd.NgayLap) BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
    $paramTypes .= 'ss';
} elseif ($from_date != '') {
    $where[] = "DATE(hd.NgayLap) >= ?";
    $params[] = $from_date;
    $paramTypes .= 's';
} elseif ($to_date != '') {
    $where[] = "DATE(hd.NgayLap) <= ?";
    $params[] = $to_date;
    $paramTypes .= 's';
}

$whereClause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Đếm tổng số bản ghi (dùng prepared statement)
$countSql = "SELECT COUNT(*) AS total FROM HoaDon hd LEFT JOIN Users u ON hd.UserID = u.UserID $whereClause";
if ($whereClause) {
    $stmtCount = $conn->prepare($countSql);
    if (!empty($params)) {
        $bindParams = array($paramTypes);
        for ($i = 0; $i < count($params); $i++) {
            $bindParams[] = &$params[$i];
        }
        call_user_func_array(array($stmtCount, 'bind_param'), $bindParams);
    }
    $stmtCount->execute();
    $total_result = $stmtCount->get_result();
    $total_row = $total_result->fetch_assoc();
    $total_records = $total_row['total'];
    $stmtCount->close();
} else {
    $total_result = $conn->query($countSql);
    $total_row = $total_result->fetch_assoc();
    $total_records = $total_row['total'];
}

$total_pages = ceil($total_records / $limit);

// Truy vấn dữ liệu với LIMIT
$sql = "SELECT hd.MaHD, hd.NgayLap, hd.TongTien, hd.TrangThai, u.UserID FROM HoaDon hd
        LEFT JOIN Users u ON hd.UserID = u.UserID
        $whereClause ORDER BY hd.NgayLap DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);

// Gộp tham số: params + limit, offset
$allTypes = $paramTypes . 'ii';
$allParams = $params;
$allParams[] = $limit;
$allParams[] = $offset;

$bindParams = array($allTypes);
for ($i = 0; $i < count($allParams); $i++) {
    $bindParams[] = &$allParams[$i];
}
call_user_func_array(array($stmt, 'bind_param'), $bindParams);
$stmt->execute();
$result = $stmt->get_result();
?>
<div class="container py-4">
    <!-- Tiêu đề -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
        <h2 class="text-danger fw-bold">
            DANH SÁCH HÓA ĐƠN 
            <?php if ($thang > 0 && $nam > 0): ?>
                THÁNG <?= $thang ?> NĂM <?= $nam ?>
            <?php elseif ($nam > 0): ?>
                NĂM <?= $nam ?>
            <?php elseif ($from_date || $to_date): ?>
            <?php else: ?>
                TẤT CẢ
            <?php endif; ?>
        </h2>
    </div>

    <!-- Bộ lọc (card) -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="GET" id="filterForm">
                <input type="hidden" name="page" value="donhang">
                
                <div class="row g-3 align-items-end">
                    <!-- Lọc theo năm -->
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Năm</label>
                        <select name="nam" class="form-select">
                            <option value="0">-- Tất cả --</option>
                            <?php for ($i = 2019; $i <= date('Y'); $i++): ?>
                                <option value="<?= $i ?>" <?= ($nam == $i) ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <!-- Lọc theo tháng -->
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Tháng</label>
                        <select name="thang" class="form-select">
                            <option value="0">-- Tất cả --</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= ($thang == $m) ? 'selected' : '' ?>><?= $m ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <!-- Từ ngày -->
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Từ ngày</label>
                        <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($from_date) ?>">
                    </div>
                    <!-- Đến ngày -->
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Đến ngày</label>
                        <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($to_date) ?>">
                    </div>
                    <!-- Nút thao tác -->
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="bi bi-search"></i> Lọc
                            </button>
                            <a href="?page=donhang" class="btn btn-outline-secondary flex-fill">
                                <i class="bi bi-x-circle"></i> Xóa lọc
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Các nút chọn nhanh -->
                <div class="row mt-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold me-2">Chọn nhanh:</label>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-info btn-sm" id="todayBtn">
                                <i class="bi bi-calendar-day"></i> Hôm nay
                            </button>
                            <button type="button" class="btn btn-outline-info btn-sm" id="last7Btn">
                                <i class="bi bi-calendar-week"></i> 7 ngày qua
                            </button>
                            <button type="button" class="btn btn-outline-info btn-sm" id="thisMonthBtn">
                                <i class="bi bi-calendar-month"></i> Tháng này
                            </button>
                            <button type="button" class="btn btn-outline-info btn-sm" id="thisYearBtn">
                                <i class="bi bi-calendar-year"></i> Năm nay
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Bảng danh sách -->
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle text-center">
            <thead class="table-dark">
                <tr>
                    <th>Mã hóa đơn</th>
                    <th>Ngày lập</th>
                    <th>Tổng Tiền (đ)</th>
                    <th>Mã Khách hàng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['MaHD'] ?></td>
                        <td><?= date('d/m/Y', strtotime($row['NgayLap'])) ?></td>
                        <td class="fw-bold text-danger"><?= number_format($row['TongTien'], 0, ',', '.') ?> ₫</td>
                        <td><?= $row['UserID'] ?? '<span class="badge bg-secondary">Khách lẻ</span>' ?></td>
                        <td>
                            <?php
                            $status = $row['TrangThai'] ?: 'pending';
                            if ($status === 'confirmed'): ?>
                                <span class="badge bg-primary">Đã được xác nhận</span>
                            <?php elseif ($status === 'completed'): ?>
                                <span class="badge bg-success">Đã giao</span>
                            <?php elseif ($status === 'cancelled'): ?>
                                <span class="badge bg-danger">Đã hủy</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Chờ xử lý</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="index.php?page=donhang_detail&mahd=<?= $row['MaHD'] ?>" class="btn btn-info btn-sm">
                                <i class="bi bi-eye"></i> Chi tiết
                            </a>
                            <?php if (($row['TrangThai'] ?: 'pending') === 'pending'): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Xác nhận đơn hàng này?');">
                                    <input type="hidden" name="action" value="confirm_order">
                                    <input type="hidden" name="mahd" value="<?= htmlspecialchars($row['MaHD']) ?>">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="bi bi-check2-circle"></i> Xác nhận
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Không có hóa đơn nào</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($total_pages > 1): ?>
    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                <li class="page-item <?= ($p == $page_num) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=donhang&nam=<?= $nam ?>&thang=<?= $thang ?>&from_date=<?= urlencode($from_date) ?>&to_date=<?= urlencode($to_date) ?>&p=<?= $p ?>">
                        <?= $p ?>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<script>
    // Hàm định dạng ngày YYYY-MM-DD
    function formatDate(date) {
        let year = date.getFullYear();
        let month = String(date.getMonth() + 1).padStart(2, '0');
        let day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    // Hàm gán giá trị và submit form
    function setDateAndSubmit(from, to) {
        document.querySelector('input[name="from_date"]').value = from;
        document.querySelector('input[name="to_date"]').value = to;
        // Xóa bỏ lọc năm/tháng để ưu tiên lọc ngày (tránh xung đột)
        document.querySelector('select[name="nam"]').value = 0;
        document.querySelector('select[name="thang"]').value = 0;
        document.getElementById('filterForm').submit();
    }

    // Nút Hôm nay
    document.getElementById('todayBtn').addEventListener('click', () => {
        let today = formatDate(new Date());
        setDateAndSubmit(today, today);
    });

    // Nút 7 ngày qua
    document.getElementById('last7Btn').addEventListener('click', () => {
        let to = new Date();
        let from = new Date();
        from.setDate(to.getDate() - 6);
        setDateAndSubmit(formatDate(from), formatDate(to));
    });

    // Nút Tháng này
    document.getElementById('thisMonthBtn').addEventListener('click', () => {
        let now = new Date();
        let firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
        let lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        setDateAndSubmit(formatDate(firstDay), formatDate(lastDay));
    });

    // Nút Năm nay
    document.getElementById('thisYearBtn').addEventListener('click', () => {
        let now = new Date();
        let firstDay = new Date(now.getFullYear(), 0, 1);
        let lastDay = new Date(now.getFullYear(), 11, 31);
        setDateAndSubmit(formatDate(firstDay), formatDate(lastDay));
    });
</script>

<?php
$stmt->close();
$conn->close();
?>

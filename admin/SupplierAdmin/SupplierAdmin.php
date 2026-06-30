<?php
require_once __DIR__ . '/../../includes/connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['Role'] != 1) {
    $_SESSION['error_message'] = 'Bạn không có quyền truy cập trang này! Chức năng chỉ dành cho Quản trị viên.';
    header('Location: ../login.php');
    exit();
}

// =========================
// PHÂN TRANG
// =========================

$rowsPerPage = 10;
$p = isset($_GET['p']) ? intval($_GET['p']) : 1;
if ($p < 1) $p = 1;
$offset = ($p - 1) * $rowsPerPage;

// =========================
// TÌM KIẾM
// =========================

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// =========================
// QUERY
// =========================

if ($search != '') {
    $sql = "
        SELECT *
        FROM NhaCungCap
        WHERE TenNCC LIKE '%$search%'
        ORDER BY MaNCC ASC
        LIMIT $offset, $rowsPerPage
    ";
    $countSql = "
        SELECT COUNT(*) AS total
        FROM NhaCungCap
        WHERE TenNCC LIKE '%$search%'
    ";
} else {
    $sql = "
        SELECT *
        FROM NhaCungCap
        ORDER BY MaNCC ASC
        LIMIT $offset, $rowsPerPage
    ";
    $countSql = "
        SELECT COUNT(*) AS total
        FROM NhaCungCap
    ";
}

$result = $conn->query($sql);
$countResult = $conn->query($countSql);
$totalRows = $countResult->fetch_assoc()['total'];
$maxPage = ceil($totalRows / $rowsPerPage);
?>

<div class="container">
    <h2 class="mb-4">Quản lý nhà cung cấp</h2>

    <!-- TOOLBAR: Tìm kiếm + Thêm mới -->
    <div class="d-flex justify-content-between align-items-center mb-3" style="gap: 20px;">
        <!-- Form tìm kiếm -->
        <form method="GET" action="../admin/index.php" class="d-flex" style="gap: 10px;">
            <input type="hidden" name="page" value="SupplierAdmin">
            <input type="text" 
                   name="search" 
                   class="form-control" 
                   placeholder="Nhập tên nhà cung cấp..." 
                   value="<?= htmlspecialchars($search) ?>"
                   style="width: 300px;">
            <button type="submit" class="btn-search">
                <i class="bi bi-search"></i> Tìm kiếm
            </button>
        </form>

        <!-- Nút thêm mới -->
        <form action="../admin/index.php" method="get">
            <input type="hidden" name="page" value="SupplierCreate">
            <button type="submit" class="btn-add">
                <i class="bi bi-plus-circle"></i> Thêm mới
            </button>
        </form>
    </div>

    <!-- Kết quả tìm kiếm -->
    <?php if (!empty($search)): ?>
    <div class="alert alert-info mb-3" style="background-color: #e3f2fd;">
        <i class="bi bi-info-circle"></i> 
        Tìm thấy <strong><?= $totalRows ?></strong> kết quả cho "<strong><?= htmlspecialchars($search) ?></strong>"
    </div>
    <?php endif; ?>

    <!-- Bảng danh sách -->
    <div class="card p-3 shadow-sm">
        <table class="table table-bordered table-striped align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Mã NCC</th>
                    <th>Logo</th>
                    <th>Tên nhà cung cấp</th>
                    <th>Địa chỉ</th>
                    <th>SĐT</th>
                    <th>Sản phẩm</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['MaNCC']) ?></td>
                    <td>
                        <?php 
                        // Hiển thị logo
                        $logoDir = __DIR__ . '/../../images/suppliers/';
                        $logoFile = !empty($row['Logo']) ? $row['Logo'] : 'default.jpg';
                        $logoPath = '../images/suppliers/' . $logoFile;
                        
                        if (!file_exists($logoDir . $logoFile)) {
                            $logoPath = '../images/suppliers/default.jpg';
                        }
                        ?>
                        <img src="<?= $logoPath ?>" alt="Logo <?= htmlspecialchars($row['TenNCC']) ?>">
                    </td>
                    <td><?= htmlspecialchars($row['TenNCC']) ?></td>
                    <td><?= !empty($row['DiaChi']) ? htmlspecialchars($row['DiaChi']) : '—' ?></td>
                    <td><?= !empty($row['SDT']) ? htmlspecialchars($row['SDT']) : '—' ?></td>
                    <td>
                        <?php
                        $MaNCC = $row['MaNCC'];
                        $countSP = $conn->query("SELECT COUNT(*) AS total FROM SanPham WHERE MaNCC = '$MaNCC'");
                        $totalSP = $countSP->fetch_assoc()['total'];
                        ?>
                        <span class="badge bg-primary"><?= $totalSP ?></span>
                    </td>
                    <td style="text-align: center;">
                        <!-- Nút Sửa -->
                        <form action="../admin/index.php" method="get" style="display:inline;">
                            <input type="hidden" name="page" value="SupplierEdit">
                            <input type="hidden" name="MaNCC" value="<?= $row['MaNCC'] ?>">
                            <button type="submit"><i class="bi bi-pencil-square"></i></button>
                        </form>
                        <!-- Nút Xóa -->
                        <form action="../admin/index.php" method="get" style="display:inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa nhà cung cấp này?');">
                            <input type="hidden" name="page" value="SupplierDelete">
                            <input type="hidden" name="MaNCC" value="<?= $row['MaNCC'] ?>">
                            <button type="submit"><i class="bi bi-trash-fill"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                
                <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px;">
                        <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p class="mt-2 text-muted">Không có dữ liệu nhà cung cấp nào.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($maxPage > 1): ?>
    <div class="pagination" style="text-align: center; margin-top: 20px;">
        <?php
        $searchParam = $search != '' ? '&search=' . urlencode($search) : '';

        // First + Prev
        if ($p > 1) {
            echo "<a href='index.php?page=SupplierAdmin&p=1$searchParam'>&lt;&lt;</a>";
            echo "<a href='index.php?page=SupplierAdmin&p=" . ($p - 1) . "$searchParam'>&lt;</a>";
        }

        // Page numbers
        $startPage = max(1, $p - 2);
        $endPage = min($maxPage, $p + 2);
        
        for ($i = $startPage; $i <= $endPage; $i++) {
            if ($i == $p) {
                echo "<b>$i</b>";
            } else {
                echo "<a href='index.php?page=SupplierAdmin&p=$i$searchParam'>$i</a>";
            }
        }

        // Next + Last
        if ($p < $maxPage) {
            echo "<a href='index.php?page=SupplierAdmin&p=" . ($p + 1) . "$searchParam'>&gt;</a>";
            echo "<a href='index.php?page=SupplierAdmin&p=$maxPage$searchParam'>&gt;&gt;</a>";
        }
        ?>
    </div>
    <?php endif; ?>
</div>

<?php
$conn->close();
?>

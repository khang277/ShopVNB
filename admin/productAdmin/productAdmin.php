<?php
require(__DIR__ . '/../../includes/connect.php');

$rowsPerPage = 10;
$p = isset($_GET['p']) ? intval($_GET['p']) : 1;
if ($p < 1) $p = 1;
$offset = ($p - 1) * $rowsPerPage;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$maLSP = isset($_GET['maLSP']) ? trim($_GET['maLSP']) : '';

$where = [];
$params = [];
$paramTypes = '';

if ($search != '') {
    $where[] = "TenSP LIKE ?";
    $params[] = "%$search%";
    $paramTypes .= 's';
}
if ($maLSP != '') {
    $where[] = "MaLSP = ?";
    $params[] = $maLSP;
    $paramTypes .= 's';
}
$whereClause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Đếm tổng số
$countSql = "SELECT COUNT(*) AS total FROM SanPham $whereClause";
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
    $totalRows = $stmtCount->get_result()->fetch_assoc()['total'];
    $stmtCount->close();
} else {
    $totalRows = $conn->query($countSql)->fetch_assoc()['total'];
}

$maxPage = ceil($totalRows / $rowsPerPage);

// ĐẢM BẢO p KHÔNG VƯỢT QUÁ maxPage
if ($p > $maxPage && $maxPage > 0) {
    $p = $maxPage;
    $offset = ($p - 1) * $rowsPerPage;
}

// Lấy dữ liệu với LIMIT - ĐÃ THÊM ORDER BY MaSP ASC
$sql = "SELECT * FROM SanPham $whereClause ORDER BY MaSP ASC LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$allTypes = $paramTypes . 'ii';
$allParams = $params;
$allParams[] = $offset;
$allParams[] = $rowsPerPage;

$bindParams = array($allTypes);
for ($i = 0; $i < count($allParams); $i++) {
    $bindParams[] = &$allParams[$i];
}
call_user_func_array(array($stmt, 'bind_param'), $bindParams);
$stmt->execute();
$result = $stmt->get_result();

$loaiList = $conn->query("SELECT MaLSP, TenLSP FROM LoaiSanPham ORDER BY TenLSP");
?>
<h2 class="mb-4 text-uppercase fw-bold text-primary">Danh sách sản phẩm</h2>

<div class="admin-toolbar">
    <form method="GET" action="../admin/index.php" class="filter-form">
        <input type="hidden" name="page" value="productAdmin">
        <input type="text" name="search" class="form-control" placeholder="Nhập tên sản phẩm..." 
               value="<?= htmlspecialchars($search) ?>" style="max-width: 250px;">
        <select name="maLSP" class="form-select" style="max-width: 180px;">
            <option value="">-- Tất cả loại --</option>
            <?php while ($loai = $loaiList->fetch_assoc()): ?>
                <option value="<?= $loai['MaLSP'] ?>" <?= ($maLSP == $loai['MaLSP']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($loai['TenLSP']) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search"></i> Tìm kiếm
        </button>
        <a href="../admin/index.php?page=productAdmin" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle"></i> Xóa lọc
        </a>
    </form>

    <form action="../admin/index.php" method="get">
        <input type="hidden" name="page" value="createsp">
        <button type="submit" class="btn btn-add">
            <i class="bi bi-plus-circle"></i> Thêm mới
        </button>
    </form>
</div>

<div class="admin-table-card card p-3">
<table class="table table-bordered table-hover align-middle text-center">
    <thead class="table-dark">
        <tr>
            <th>Mã SP</th>
            <th>Tên SP</th>
            <th>Giá Gốc</th>
            <th>Giá Giảm</th>
            <th>Hình Ảnh</th>
            <th>Tồn Kho</th>
            <th>Hành động</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($result->num_rows == 0): ?>
        <tr>
            <td colspan="7" class="text-center text-muted">Không có sản phẩm nào.</td>
        </tr>
    <?php else: ?>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['MaSP']) ?></td>
            <td><?= htmlspecialchars($row['TenSP']) ?></td>
            <td><?= number_format($row['GiaGoc'], 0, ',', '.') ?>₫</td>
            <td><?= number_format($row['GiaGiam'], 0, ',', '.') ?>₫</td>
            <td>
                <?php if (!empty($row['HinhAnh'])): ?>
                    <img src="../images/products/<?= htmlspecialchars($row['HinhAnh']) ?>" alt="Ảnh sản phẩm" style="width: 60px; height: auto;">
                <?php else: ?>
                    <span>Không có ảnh</span>
                <?php endif; ?>
               </td>
            <td>
                <?php
                $maSP = $row['MaSP'];
                $sqlSize = "SELECT k.TenSize, sk.SoLuong FROM SanPham_KichCo sk LEFT JOIN KichCo k ON sk.MaSize = k.MaSize WHERE sk.MaSP='$maSP'";
                $resSize = $conn->query($sqlSize);
                if ($resSize && $resSize->num_rows > 0) {
                    while($s = $resSize->fetch_assoc()) {
                        echo htmlspecialchars($s['TenSize']) . " : " . $s['SoLuong'] . "<br>";
                    }
                } else {
                    echo "Chưa có";
                }
                ?>
             </td>
            <td style="text-align: center;">
                <form action="../admin/index.php" method="get" style="display:inline;">
                    <input type="hidden" name="page" value="editsp">
                    <input type="hidden" name="MaSP" value="<?= htmlspecialchars($row['MaSP']) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></button>
                </form>
                <form action="../admin/index.php" method="get" style="display:inline;">
                    <input type="hidden" name="page" value="xoasp">
                    <input type="hidden" name="MaSP" value="<?= htmlspecialchars($row['MaSP']) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash-fill"></i></button>
                </form>
                <form action="../admin/index.php" method="get" style="display:inline;">
                    <input type="hidden" name="page" value="capnhattonkho">
                    <input type="hidden" name="MaSP" value="<?= htmlspecialchars($row['MaSP']) ?>">
                    <button type="submit" class="btn btn-sm btn-warning text-white" title="Cập nhật tồn kho">
                        <i class="bi bi-box-seam"></i>
                    </button>
                </form>
             </td>
         </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>

<div class="pagination" style="text-align:center; margin-top:15px;">
<?php
$searchParam = $search != '' ? '&search=' . urlencode($search) : '';
$loaiParam = $maLSP != '' ? '&maLSP=' . urlencode($maLSP) : '';
$queryParams = $searchParam . $loaiParam;

// Kiểm tra nếu không có sản phẩm thì không hiển thị phân trang
if ($totalRows > 0) {
    if ($p > 1) {
        echo "<a href='index.php?page=productAdmin&p=1$queryParams'>&lt;&lt;</a> ";
        echo "<a href='index.php?page=productAdmin&p=" . ($p - 1) . "$queryParams'>&lt;</a> ";
    }
    for ($i = 1; $i <= $maxPage; $i++) {
        if ($i == $p) echo "<b>$i</b> ";
        else echo "<a href='index.php?page=productAdmin&p=$i$queryParams'>$i</a> ";
    }
    if ($p < $maxPage) {
        echo "<a href='index.php?page=productAdmin&p=" . ($p + 1) . "$queryParams'>&gt;</a> ";
        echo "<a href='index.php?page=productAdmin&p=$maxPage$queryParams'>&gt;&gt;</a>";
    }
}
?>
</div>

<?php
$stmt->close();
$conn->close();
?>
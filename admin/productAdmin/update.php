<?php
include(__DIR__ . '/../../includes/connect.php');

if (!isset($_GET['MaSP'])) {
    die("<h3>Thiếu mã sản phẩm (MaSP)!</h3>");
}
$maSP = $conn->real_escape_string($_GET['MaSP']);

$sizeRules = [
    'AO'   => ['S', 'M', 'L', 'XL'],
    'VAY'  => ['Free Size'],
    'VOT'  => ['NoSize'],
    'GIAY' => ['33', '37', '38', '39', '40', '41'],
    'QUAN' => ['28', '29', '30', '31', '32']
];

if (preg_match('/^[A-Za-z]+/', $maSP, $m)) {
    $prefix = strtoupper($m[0]);
} else {
    $prefix = '';
}
$availableSizes = $sizeRules[$prefix] ?? ['NoSize'];

// Xử lý submit cập nhật tồn kho
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tonkho'])) {
    $conn->begin_transaction();
    try {
        foreach ($_POST['tonkho'] as $sizeName => $qtyRaw) {
            $qty = max(0, intval($qtyRaw));
            $sizeEscaped = $conn->real_escape_string($sizeName);
            $res = $conn->query("SELECT MaSize FROM KichCo WHERE TenSize = '$sizeEscaped' LIMIT 1");
            if ($res && $res->num_rows > 0) {
                $maSize = $res->fetch_assoc()['MaSize'];
                $maSP_e = $conn->real_escape_string($maSP);
                $sqlUpsert = "INSERT INTO SanPham_KichCo (MaSP, MaSize, SoLuong)
                              VALUES ('$maSP_e', $maSize, $qty)
                              ON DUPLICATE KEY UPDATE SoLuong = $qty";
                $conn->query($sqlUpsert);
            }
        }
        $conn->commit();
        echo "<script>alert('Cập nhật tồn kho thành công!'); window.location.href = 'index.php?page=productAdmin';</script>";
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Lỗi khi cập nhật tồn kho: " . addslashes($e->getMessage()) . "'); history.back();</script>";
        exit;
    }
}

// Lấy tồn kho hiện tại
$tonkhoData = [];
$resTK = $conn->query("SELECT k.TenSize, sk.SoLuong 
                       FROM SanPham_KichCo sk
                       LEFT JOIN KichCo k ON sk.MaSize = k.MaSize
                       WHERE sk.MaSP = '".$conn->real_escape_string($maSP)."'");
if ($resTK) {
    while ($r = $resTK->fetch_assoc()) {
        $ten = $r['TenSize'] ?? '';
        $tonkhoData[$ten] = intval($r['SoLuong']);
    }
}
?>

<div class="container">
    <h2 class="mt-4 text-center">Cập nhật tồn kho</h2>
    <p class="text-center"><strong>Mã sản phẩm:</strong> <?= htmlspecialchars($maSP) ?> — <strong>Loại:</strong> <?= htmlspecialchars($prefix) ?></p>

    <div class="card p-4 mx-auto" style="max-width: 520px;">
        <form method="post">
            <?php foreach ($availableSizes as $s): 
                $label = $s;
                $val = $tonkhoData[$label] ?? 0;
            ?>
            <div class="mb-3 row align-items-center">
                <label class="col-4 col-form-label"><?= htmlspecialchars($label) ?></label>
                <div class="col-8">
                    <input type="number" name="tonkho[<?= htmlspecialchars($label) ?>]" min="0" class="form-control size-input" value="<?= intval($val) ?>">
                </div>
            </div>
            <?php endforeach; ?>

            <div class="d-flex justify-content-between mt-4">
                <button type="submit" class="btn btn-success">Lưu tồn kho</button>
                <a href="index.php?page=productAdmin" class="btn btn-secondary">Quay lại</a>
            </div>
        </form>
    </div>
</div>

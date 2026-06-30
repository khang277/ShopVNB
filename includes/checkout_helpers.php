<?php

function checkoutColumnExists(mysqli $conn, string $table, string $column): bool
{
    $stmt = $conn->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    if (!$stmt) return false;
    $stmt->bind_param("s", $column);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}

function ensureCheckoutSchema(mysqli $conn): void
{
    $columns = [
        'NguoiNhan' => "ALTER TABLE HoaDon ADD COLUMN NguoiNhan VARCHAR(100) NULL AFTER TongTien",
        'SDTNhan' => "ALTER TABLE HoaDon ADD COLUMN SDTNhan VARCHAR(20) NULL AFTER NguoiNhan",
        'DiaChiNhan' => "ALTER TABLE HoaDon ADD COLUMN DiaChiNhan VARCHAR(255) NULL AFTER SDTNhan",
        'GhiChu' => "ALTER TABLE HoaDon ADD COLUMN GhiChu TEXT NULL AFTER DiaChiNhan",
        'PhuongThucThanhToan' => "ALTER TABLE HoaDon ADD COLUMN PhuongThucThanhToan VARCHAR(30) NULL DEFAULT 'cod' AFTER GhiChu",
        'TrangThaiThanhToan' => "ALTER TABLE HoaDon ADD COLUMN TrangThaiThanhToan VARCHAR(30) NULL DEFAULT 'unpaid' AFTER PhuongThucThanhToan",
        'TrangThai' => "ALTER TABLE HoaDon ADD COLUMN TrangThai VARCHAR(30) NULL DEFAULT 'pending' AFTER TrangThaiThanhToan",
    ];

    foreach ($columns as $column => $sql) {
        if (!checkoutColumnExists($conn, 'HoaDon', $column)) {
            @$conn->query($sql);
        }
    }

    if (!checkoutColumnExists($conn, 'ChiTietHoaDon', 'CTID')) {
        $primary = $conn->query("SHOW KEYS FROM ChiTietHoaDon WHERE Key_name = 'PRIMARY'");
        $primaryColumns = [];
        if ($primary) {
            while ($row = $primary->fetch_assoc()) {
                $primaryColumns[] = $row['Column_name'];
            }
        }

        if ($primaryColumns === ['MaHD', 'MaSP']) {
            @$conn->query("ALTER TABLE ChiTietHoaDon DROP PRIMARY KEY");
            @$conn->query("ALTER TABLE ChiTietHoaDon ADD COLUMN CTID INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
            @$conn->query("ALTER TABLE ChiTietHoaDon ADD INDEX idx_cthd_order_product_size (MaHD, MaSP, MaSize)");
        }
    }
}

function getCheckoutCart(mysqli $conn, array $cart): array
{
    $items = [];
    $subtotal = 0;

    if (empty($cart)) {
        return ['items' => [], 'subtotal' => 0, 'shippingFee' => 0, 'grandTotal' => 0];
    }

    $stmtProduct = $conn->prepare("SELECT MaSP, TenSP, GiaGoc, GiaGiam, HinhAnh FROM SanPham WHERE MaSP = ?");
    $stmtSize = $conn->prepare("SELECT TenSize FROM KichCo WHERE MaSize = ?");

    foreach ($cart as $key => $item) {
        $maSP = $item['MaSP'] ?? '';
        $qty = max(1, intval($item['Soluong'] ?? 1));
        if ($maSP === '') continue;

        $stmtProduct->bind_param("s", $maSP);
        $stmtProduct->execute();
        $product = $stmtProduct->get_result()->fetch_assoc();
        if (!$product) continue;

        $rawSize = $item['Size'] ?? 'default';
        $maSize = ctype_digit((string)$rawSize) ? intval($rawSize) : null;
        $tenSize = 'Không chọn size';

        if ($maSize !== null) {
            $stmtSize->bind_param("i", $maSize);
            $stmtSize->execute();
            $sizeRow = $stmtSize->get_result()->fetch_assoc();
            $tenSize = $sizeRow['TenSize'] ?? (string)$rawSize;
        }

        $price = (!empty($product['GiaGiam']) && $product['GiaGiam'] > 0) ? (float)$product['GiaGiam'] : (float)$product['GiaGoc'];
        $lineTotal = $price * $qty;
        $subtotal += $lineTotal;

        $items[] = [
            'key' => $key,
            'MaSP' => $maSP,
            'TenSP' => $product['TenSP'],
            'HinhAnh' => $product['HinhAnh'],
            'MaSize' => $maSize,
            'TenSize' => $tenSize,
            'SoLuong' => $qty,
            'DonGia' => $price,
            'ThanhTien' => $lineTotal,
        ];
    }

    $shippingFee = $subtotal >= 500000 || $subtotal <= 0 ? 0 : 30000;

    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'shippingFee' => $shippingFee,
        'grandTotal' => $subtotal + $shippingFee,
    ];
}

function reserveCheckoutStock(mysqli $conn, array $item): void
{
    $maSP = $item['MaSP'];
    $qty = intval($item['SoLuong']);

    if ($item['MaSize'] !== null) {
        $maSize = intval($item['MaSize']);
        $stmt = $conn->prepare("SELECT SoLuong FROM SanPham_KichCo WHERE MaSP = ? AND MaSize = ? FOR UPDATE");
        $stmt->bind_param("si", $maSP, $maSize);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || intval($row['SoLuong']) < $qty) {
            throw new Exception("Sản phẩm {$item['TenSP']} không đủ tồn kho.");
        }

        $stmtUpdate = $conn->prepare("UPDATE SanPham_KichCo SET SoLuong = SoLuong - ? WHERE MaSP = ? AND MaSize = ?");
        $stmtUpdate->bind_param("isi", $qty, $maSP, $maSize);
        $stmtUpdate->execute();
        $stmtUpdate->close();
        return;
    }

    $stmt = $conn->prepare("SELECT MaSize, SoLuong FROM SanPham_KichCo WHERE MaSP = ? AND SoLuong > 0 ORDER BY MaSize FOR UPDATE");
    $stmt->bind_param("s", $maSP);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $available = array_sum(array_map(fn($row) => intval($row['SoLuong']), $rows));
    if ($available < $qty) {
        throw new Exception("Sản phẩm {$item['TenSP']} không đủ tồn kho.");
    }

    foreach ($rows as $row) {
        if ($qty <= 0) break;
        $deduct = min($qty, intval($row['SoLuong']));
        $maSize = intval($row['MaSize']);
        $stmtUpdate = $conn->prepare("UPDATE SanPham_KichCo SET SoLuong = SoLuong - ? WHERE MaSP = ? AND MaSize = ?");
        $stmtUpdate->bind_param("isi", $deduct, $maSP, $maSize);
        $stmtUpdate->execute();
        $stmtUpdate->close();
        $qty -= $deduct;
    }
}

function generateOrderCode(mysqli $conn): string
{
    do {
        $code = 'HD' . date('YmdHis') . random_int(10, 99);
        $stmt = $conn->prepare("SELECT MaHD FROM HoaDon WHERE MaHD = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    } while ($exists);

    return $code;
}

?>

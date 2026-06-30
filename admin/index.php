<?php
session_start();
require('../includes/connect.php');
require_once('../includes/checkout_helpers.php');

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['Role'], [1, 2])) {
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Không có quyền truy cập - SHOPVNB Admin</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: Arial, Helvetica, sans-serif;
                padding: 20px;
            }
            .error-container { max-width: 500px; width: 100%; }
            .error-card {
                background: white;
                border-radius: 12px;
                padding: 40px;
                text-align: center;
                box-shadow: 0 20px 60px rgba(0,0,0,0.25);
            }
            .error-icon { font-size: 72px; color: #dc3545; margin-bottom: 18px; }
            .error-title { font-size: 28px; font-weight: 700; color: #333; margin-bottom: 12px; }
            .error-message { color: #666; margin-bottom: 22px; line-height: 1.6; }
            .user-info {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                margin: 20px 0;
                text-align: left;
            }
            .user-info-item { margin: 8px 0; }
            .btn-login {
                background: #dc2626;
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 8px;
                font-weight: 600;
                text-decoration: none;
                display: inline-block;
            }
            .btn-login:hover { background: #991b1b; color: white; }
            .badge-role {
                display: inline-block;
                padding: 5px 12px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
            }
            .badge-admin { background: #dc3545; color: white; }
            .badge-staff { background: #ffc107; color: #000; }
            .badge-customer { background: #28a745; color: white; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-card">
                <div class="error-icon"><i class="bi bi-shield-lock-fill"></i></div>
                <div class="error-title">Truy cập bị từ chối</div>
                <div class="error-message">
                    <strong>Bạn không có quyền truy cập vào khu vực quản trị.</strong><br>
                    Trang này chỉ dành cho <strong class="text-danger">Quản trị viên</strong>.
                </div>

                <?php if (isset($_SESSION['user'])): ?>
                <div class="user-info">
                    <div class="user-info-item">
                        <strong>Tài khoản hiện tại:</strong> <?= htmlspecialchars($_SESSION['user']['Email']) ?>
                    </div>
                    <div class="user-info-item">
                        <strong>Vai trò:</strong>
                        <?php
                        $role = $_SESSION['user']['Role'];
                        if ($role == 1) {
                            echo '<span class="badge-role badge-admin">Admin</span>';
                        } elseif ($role == 2) {
                            echo '<span class="badge-role badge-staff">Staff</span>';
                        } else {
                            echo '<span class="badge-role badge-customer">Customer</span>';
                        }
                        ?>
                    </div>
                    <div class="user-info-item mt-3">
                        <i class="bi bi-info-circle-fill text-info"></i>
                        <small>Bạn cần đăng nhập bằng tài khoản Admin để truy cập khu vực này.</small>
                    </div>
                </div>
                <?php else: ?>
                <div class="user-info">
                    <div class="user-info-item">
                        <i class="bi bi-info-circle-fill text-info"></i>
                        <strong>Bạn chưa đăng nhập.</strong>
                    </div>
                    <div class="user-info-item">
                        <small>Vui lòng đăng nhập bằng tài khoản Admin để tiếp tục.</small>
                    </div>
                </div>
                <?php endif; ?>

                <a href="../page/signin.php" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i> Đăng nhập Admin
                </a>

                <?php if (isset($_SESSION['user'])): ?>
                <div class="mt-3">
                    <a href="../page/logout.php" class="text-muted" style="text-decoration: none; font-size: 14px;">
                        <i class="bi bi-arrow-right-circle"></i> Đăng xuất tài khoản hiện tại
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$pageTitles = [
    'dashboard' => 'Dashboard',
    'productAdmin' => 'Sản phẩm',
    'createsp' => 'Thêm sản phẩm',
    'editsp' => 'Sửa sản phẩm',
    'xoasp' => 'Xóa sản phẩm',
    'capnhattonkho' => 'Cập nhật tồn kho',
    'CategoryAdmin' => 'Loại sản phẩm',
    'AddCategory' => 'Thêm loại sản phẩm',
    'editCategory' => 'Sửa loại sản phẩm',
    'deleteCategory' => 'Xóa loại sản phẩm',
    'SupplierAdmin' => 'Nhà cung cấp',
    'SupplierCreate' => 'Thêm nhà cung cấp',
    'SupplierEdit' => 'Sửa nhà cung cấp',
    'SupplierDelete' => 'Xóa nhà cung cấp',
    'UserAdmin' => 'Khách hàng',
    'EditUserAdmin' => 'Sửa khách hàng',
    'EditRoleAdmin' => 'Phân quyền',
    'DeleteUserAdmin' => 'Xóa khách hàng',
    'donhang' => 'Đơn hàng',
    'donhang_detail' => 'Chi tiết đơn hàng',
    'thongke' => 'Thống kê',
];
$pageTitle = $pageTitles[$page] ?? 'Dashboard';

if ($page === 'donhang' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_order') {
    ensureCheckoutSchema($conn);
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
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Quản trị SHOPVNB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="/SHOPVNB/includes/css/adminstyle.css" type="text/css">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <h4 class="text-center text-uppercase">ShopVNB Admin</h4>
        <a href="index.php?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i>Dashboard</a>
        <a href="index.php?page=productAdmin" class="<?= $page == 'productAdmin' ? 'active' : '' ?>"><i class="bi bi-bag-fill"></i>Sản phẩm</a>
        <a href="index.php?page=CategoryAdmin" class="<?= $page == 'CategoryAdmin' ? 'active' : '' ?>"><i class="bi bi-tags-fill"></i>Loại sản phẩm</a>
        <a href="index.php?page=SupplierAdmin" class="<?= $page == 'SupplierAdmin' ? 'active' : '' ?>"><i class="bi bi-truck"></i>Nhà cung cấp</a>
        <a href="index.php?page=donhang" class="<?= $page == 'donhang' ? 'active' : '' ?>"><i class="bi bi-receipt-cutoff"></i>Đơn hàng</a>
        <a href="index.php?page=UserAdmin" class="<?= $page == 'UserAdmin' ? 'active' : '' ?>"><i class="bi bi-people-fill"></i>Khách hàng</a>
        <a href="index.php?page=thongke" class="<?= $page == 'thongke' ? 'active' : '' ?>"><i class="bi bi-graph-up-arrow"></i>Thống kê</a>
        <a href="../index.php" class="<?= $page == 'trangchu' ? 'active' : '' ?>"><i class="bi bi-house"></i>Trang chủ</a>
        <a href="../page/logout.php" class="text-warning"><i class="bi bi-box-arrow-right"></i>Đăng xuất</a>
    </aside>

    <main class="content">
        <div class="admin-topbar">
            <h1 class="admin-topbar-title"><?= htmlspecialchars($pageTitle) ?></h1>
            <div class="admin-topbar-user">
                <i class="bi bi-person-circle"></i>
                <?= isset($_SESSION['user']['Email']) ? htmlspecialchars($_SESSION['user']['Email']) : 'Admin' ?>
            </div>
        </div>

        <?php
        switch ($page) {
            case 'productAdmin':
                include('productAdmin/productAdmin.php');
                break;
            case 'editsp':
                include('productAdmin/edit.php');
                break;
            case 'createsp':
                include('productAdmin/create.php');
                break;
            case 'xoasp':
                include('productAdmin/delete.php');
                break;
            case 'capnhattonkho':
                include('productAdmin/update.php');
                break;

            case 'CategoryAdmin':
                include('CategoryAdmin/CategoryAdmin.php');
                break;
            case 'AddCategory':
                include('CategoryAdmin/addCategory.php');
                break;
            case 'editCategory':
                include('CategoryAdmin/editCategory.php');
                break;
            case 'deleteCategory':
                include('CategoryAdmin/deleteCategory.php');
                break;

            case 'SupplierAdmin':
                include('SupplierAdmin/SupplierAdmin.php');
                break;
            case 'SupplierCreate':
                include('SupplierAdmin/create.php');
                break;
            case 'SupplierEdit':
                include('SupplierAdmin/edit.php');
                break;
            case 'SupplierDelete':
                include('SupplierAdmin/delete.php');
                break;

            case 'UserAdmin':
                include('UserAdmin/UserAdmin.php');
                break;
            case 'EditUserAdmin':
                include('UserAdmin/EditUserAdmin.php');
                break;
            case 'EditRoleAdmin':
                include('UserAdmin/EditRoleAdmin.php');
                break;
            case 'DeleteUserAdmin':
                include('UserAdmin/DeleteUserAdmin.php');
                break;

            case 'donhang':
                include('OrderAdmin/index.php');
                break;
            case 'donhang_detail':
                include('OrderAdmin/detail.php');
                break;

            case 'thongke':
                include('statistical.php');
                break;

            default:
                include('dashboard.php');
                break;
        }
        ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
session_start();

session_unset();
session_destroy();

$redirect_page = "../index.php";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng xuất - ShopVNB</title>
  <meta http-equiv="refresh" content="3;url=<?php echo $redirect_page; ?>">
  <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    body {
        font-family: "Segoe UI", Arial, sans-serif;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .logout-container {
        background: white;
        border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        text-align: center;
        padding: 40px 50px;
        animation: fadeIn 0.8s ease-in-out;
        max-width: 400px;
        margin: 20px;
    }
    .logout-container img {
        width: 90px;
        height: 90px;
        object-fit: contain;
        margin-bottom: 15px;
    }
    h1 {
        color: #dc3545;
        margin-bottom: 10px;
        font-size: 24px;
    }
    p {
        color: #555;
        margin-bottom: 10px;
    }
    .countdown {
        font-size: 18px;
        font-weight: bold;
        color: #dc3545;
        margin-top: 10px;
    }
    a {
        color: #dc3545;
        text-decoration: none;
        font-weight: bold;
    }
    a:hover {
        text-decoration: underline;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>
  <div class="logout-container">
      <img src="/SHOPVNB/images/logo/logo.png" alt="Logo" style="height: 60px;">
      <h1>Đăng xuất thành công!</h1>
      <p>Bạn sẽ được chuyển hướng về trang chủ sau <span id="countdownNumber">3</span> giây...</p>
      <p>Hoặc <a href="<?php echo $redirect_page; ?>">nhấn vào đây</a> nếu không muốn đợi.</p>
  </div>

  <script>
    let seconds = 3;
    const countdownElement = document.getElementById('countdownNumber');
    const interval = setInterval(() => {
        seconds--;
        if (countdownElement) {
            countdownElement.textContent = seconds;
        }
        if (seconds <= 0) {
            clearInterval(interval);
            window.location.href = '<?php echo $redirect_page; ?>';
        }
    }, 1000);
  </script>
</body>
</html>
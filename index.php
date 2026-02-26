<?php
include 'connect.php';
$err = $ok = '';
if (isset($_POST['login'])) {
  $r = $conn->query("SELECT * FROM users WHERE Email='" . $conn->real_escape_string($_POST['email']) . "' AND Password='" . md5($_POST['password']) . "' LIMIT 1");
  if ($r->num_rows) {
    $u = $r->fetch_assoc();
    $_SESSION['user_id'] = $u['id'];
    $_SESSION['name'] = $u['FirstName'];
    $_SESSION['is_admin'] = $u['is_admin'];
    header("Location: mobile.php");
    exit();
  } else
    $err = "ئیمێڵ یان پاسوۆرد هەڵەیە";
}
if (isset($_POST['register'])) {
  $em = $conn->real_escape_string($_POST['email']);
  if ($conn->query("SELECT id FROM users WHERE Email='$em' LIMIT 1")->num_rows)
    $err = "ئەم ئیمێڵە پێشتر تۆمارکراوە";
  else {
    $conn->query("INSERT INTO users(FirstName,LastName,Email,Password) VALUES('" . $conn->real_escape_string($_POST['firstName']) . "','" . $conn->real_escape_string($_POST['lastName']) . "','$em','" . md5($_POST['password']) . "')");
    $ok = "تۆمارکردن سەرکەوتووبوو!";
  }
}
?>
<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>MobileShop</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', sans-serif
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #0d0d14
    }

    .box {
      width: 100%;
      max-width: 380px;
      padding: 32px 28px;
      background: rgba(255, 255, 255, .04);
      border: 1px solid rgba(255, 255, 255, .08);
      border-radius: 16px
    }

    h1 {
      text-align: center;
      font-size: 1.3rem;
      color: #fff;
      margin-bottom: 24px
    }

    .tabs {
      display: flex;
      background: rgba(255, 255, 255, .05);
      border-radius: 8px;
      margin-bottom: 20px;
      overflow: hidden
    }

    .tab {
      flex: 1;
      padding: 9px;
      border: none;
      background: none;
      color: rgba(255, 255, 255, .4);
      font-size: 13px;
      font-weight: 700;
      cursor: pointer
    }

    .tab.on {
      background: #6c63ff;
      color: #fff
    }

    .form {
      display: none
    }

    .form.on {
      display: block
    }

    input {
      width: 100%;
      padding: 10px 12px;
      background: rgba(255, 255, 255, .06);
      border: 1px solid rgba(255, 255, 255, .1);
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
      outline: none;
      margin-bottom: 10px
    }

    input:focus {
      border-color: #6c63ff
    }

    input::placeholder {
      color: rgba(255, 255, 255, .25)
    }

    .btn {
      width: 100%;
      padding: 11px;
      background: #6c63ff;
      border: none;
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      margin-top: 4px
    }

    .err {
      color: #ff6b6b;
      font-size: 13px;
      text-align: center;
      margin-bottom: 12px
    }

    .ok {
      color: #00c864;
      font-size: 13px;
      text-align: center;
      margin-bottom: 12px
    }
  </style>
</head>

<body>
  <div class="box">
    <h1>📱 MobileShop</h1>
    <?php if ($err)
      echo "<div class='err'>$err</div>"; ?>
    <?php if ($ok)
      echo "<div class='ok'>$ok</div>"; ?>
    <div class="tabs">
      <button class="tab on" onclick="sw('lg',this)">داخلبوون</button>
      <button class="tab" onclick="sw('rg',this)">تۆمارکردن</button>
    </div>
    <form class="form on" id="lg" method="POST">
      <input type="email" name="email" placeholder="ئیمێڵ" required>
      <input type="password" name="password" placeholder="پاسوۆرد" required>
      <button class="btn" name="login">داخلبوون</button>
    </form>
    <form class="form" id="rg" method="POST">
      <input type="text" name="firstName" placeholder="ناوی یەکەم" required>
      <input type="text" name="lastName" placeholder="ناوی کۆتا" required>
      <input type="email" name="email" placeholder="ئیمێڵ" required>
      <input type="password" name="password" placeholder="پاسوۆرد" required>
      <button class="btn" name="register">تۆمارکردن</button>
    </form>
  </div>
  <script>
    function sw(id, btn) {
      document.querySelectorAll('.form').forEach(f => f.classList.remove('on'));
      document.querySelectorAll('.tab').forEach(t => t.classList.remove('on'));
      document.getElementById(id).classList.add('on');
      btn.classList.add('on');
    }
  </script>
</body>

</html>
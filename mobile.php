<?php
session_start();
$conn = new mysqli("localhost", "root", "", "login");
if ($conn->connect_error)
  die("Connection failed");

if (!isset($_SESSION['cart']))
  $_SESSION['cart'] = [];
if (!isset($_SESSION['lang']))
  $_SESSION['lang'] = 'ku';
if (!isset($_SESSION['dark']))
  $_SESSION['dark'] = true;

if (isset($_GET['lang'])) {
  $_SESSION['lang'] = $_GET['lang'];
  header("Location: mobile.php");
  exit();
}
if (isset($_GET['dark'])) {
  $_SESSION['dark'] = $_GET['dark'] == '1';
  header("Location: mobile.php");
  exit();
}
if (isset($_POST['add_to_cart'])) {
  $id = (int) $_POST['id'];
  if (!in_array($id, $_SESSION['cart']))
    $_SESSION['cart'][] = $id;
  header("Location: cart.php");
  exit();
}

$t = [
  'ku' => ['home' => 'سەرەکی', 'add_product' => 'زیادکردنی کاڵا', 'cart' => 'سەبەتە', 'search' => 'گەڕان بۆ مۆبایل...', 'all' => 'هەموو', 'products' => 'بەرهەمەکان', 'add_to_cart' => 'زیادکردن', 'no_products' => 'هیچ بەرهەمێک نەدۆزرایەوە'],
  'en' => ['home' => 'Home', 'add_product' => 'Add Product', 'cart' => 'Cart', 'search' => 'Search mobiles...', 'all' => 'All', 'products' => 'Products', 'add_to_cart' => 'Add to Cart', 'no_products' => 'No products found']
];
$lang = $_SESSION['lang'];
$tr = $t[$lang];
$dark = $_SESSION['dark'];
$cart_count = count($_SESSION['cart']);

$userData = null;
if (isset($_SESSION['user_id'])) {
  $uid = (int) $_SESSION['user_id'];
  $r = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1");
} elseif (isset($_SESSION['email'])) {
  $em = $conn->real_escape_string($_SESSION['email']);
  $r = $conn->query("SELECT * FROM users WHERE email='$em' LIMIT 1");
} else
  $r = null;
if ($r && $r->num_rows > 0) {
  $userData = $r->fetch_assoc();
  if (!isset($_SESSION['user_id']))
    $_SESSION['user_id'] = $userData['id'];
}

$products = $conn->query("SELECT p.*,CONCAT(u.FirstName,' ',u.LastName) AS added_by_name,u.is_verified FROM products p LEFT JOIN users u ON u.id=p.added_by WHERE p.status='approved' ORDER BY p.id DESC");
$total = $conn->query("SELECT COUNT(*) as c FROM products WHERE status='approved'")->fetch_assoc()['c'];
$brands = $conn->query("SELECT COUNT(DISTINCT brand) as c FROM products WHERE status='approved'")->fetch_assoc()['c'];

// بارکردنی هەموو وێنەکان بۆ بەرهەمەکان
$productImages = [];
$imgQuery = $conn->query("SELECT pi.product_id, pi.image FROM product_images pi INNER JOIN products p ON p.id=pi.product_id WHERE p.status='approved' ORDER BY pi.id ASC");
if ($imgQuery) {
  while ($imgRow = $imgQuery->fetch_assoc()) {
    $productImages[$imgRow['product_id']][] = $imgRow['image'];
  }
}
$pending_count = 0;
if ($userData && !empty($userData['is_admin']))
  $pending_count = (int) $conn->query("SELECT COUNT(*) as c FROM products WHERE status='pending'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" data-theme="<?= $dark ? 'dark' : 'light' ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>MobileShop</title>
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Noto+Sans+Arabic:wght@400;600;700&display=swap"
    rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --bg: #0a0a0f;
      --bg2: #12121a;
      --bg3: #1a1a26;
      --card: #16161f;
      --border: rgba(255, 255, 255, .07);
      --text: #f0f0f8;
      --text2: #8888aa;
      --ac: #6c63ff;
      --ac2: #ff6584;
      --green: #00d084;
      --r: 16px;
      --sh: 0 8px 32px rgba(0, 0, 0, .4)
    }

    [data-theme=light] {
      --bg: #f5f5fc;
      --bg2: #eeeef8;
      --bg3: #e8e8f5;
      --card: #fff;
      --border: rgba(0, 0, 0, .08);
      --text: #0a0a1a;
      --text2: #666688;
      --sh: 0 4px 20px rgba(0, 0, 0, .08)
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box
    }

    body {
      background: var(--bg);
      color: var(--text);
      font-family: 'Inter', sans-serif;
      min-height: 100vh
    }

    body[dir=rtl] {
      font-family: 'Noto Sans Arabic', 'Inter', sans-serif
    }

    nav {
      background: var(--bg2);
      border-bottom: 1px solid var(--border);
      padding: 0 24px;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 100;
      backdrop-filter: blur(10px)
    }

    .logo {
      font-size: 1.4rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--ac), var(--ac2));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      display: flex;
      align-items: center;
      gap: 8px;
      text-decoration: none
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 10px
    }

    .nav-btn {
      background: var(--bg3);
      border: 1px solid var(--border);
      color: var(--text);
      padding: 8px 14px;
      border-radius: 10px;
      text-decoration: none;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: .2s;
      display: flex;
      align-items: center;
      gap: 6px
    }

    .nav-btn:hover {
      background: var(--ac);
      color: #fff;
      border-color: var(--ac)
    }

    .cart-btn {
      position: relative
    }

    .badge {
      position: absolute;
      top: -6px;
      right: -6px;
      background: var(--ac2);
      color: #fff;
      font-size: 10px;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700
    }

    .notif-btn {
      position: relative
    }

    .notif-dot {
      position: absolute;
      top: -5px;
      right: -5px;
      background: #f39c12;
      color: #fff;
      font-size: 10px;
      min-width: 18px;
      height: 18px;
      border-radius: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      padding: 0 4px;
      animation: pulse 1.5s infinite
    }

    @keyframes pulse {

      0%,
      100% {
        box-shadow: 0 0 0 0 rgba(243, 156, 18, .6)
      }

      50% {
        box-shadow: 0 0 0 6px rgba(243, 156, 18, 0)
      }
    }

    .notif-popup {
      display: none;
      position: absolute;
      top: 48px;
      left: 0;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 14px;
      min-width: 260px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, .3);
      z-index: 200;
      overflow: hidden
    }

    .notif-popup.show {
      display: block
    }

    .notif-head {
      padding: 12px 14px;
      font-size: 12px;
      font-weight: 700;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 6px
    }

    .notif-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      border-bottom: 1px solid var(--border)
    }

    .notif-item:last-child {
      border: none
    }

    .notif-img {
      width: 36px;
      height: 36px;
      object-fit: contain;
      border-radius: 7px;
      background: var(--bg3);
      flex-shrink: 0
    }

    .notif-info {
      flex: 1;
      min-width: 0
    }

    .notif-name {
      font-size: 12px;
      font-weight: 700;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .notif-sub {
      font-size: 10px;
      color: var(--text2);
      margin-top: 2px
    }

    .notif-actions {
      display: flex;
      gap: 5px;
      margin-top: 5px
    }

    .na-ok {
      padding: 3px 9px;
      background: #00d084;
      color: #fff;
      border: none;
      border-radius: 6px;
      font-size: 10px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none
    }

    .na-rej {
      padding: 3px 9px;
      background: rgba(255, 101, 132, .15);
      color: #ff6584;
      border: 1px solid rgba(255, 101, 132, .3);
      border-radius: 6px;
      font-size: 10px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none
    }

    .notif-footer {
      padding: 10px 14px;
      text-align: center
    }

    .notif-footer a {
      font-size: 12px;
      color: var(--ac);
      text-decoration: none;
      font-weight: 700
    }

    .avatar {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid var(--ac)
    }

    .hero {
      background: linear-gradient(135deg, var(--bg2), var(--bg3));
      padding: 60px 24px;
      text-align: center;
      position: relative;
      overflow: hidden
    }

    .hero::before {
      content: '';
      position: absolute;
      width: 400px;
      height: 400px;
      background: radial-gradient(circle, rgba(108, 99, 255, .15), transparent);
      border-radius: 50%;
      top: -100px;
      right: -100px
    }

    .hero h1 {
      font-size: clamp(2rem, 5vw, 3.5rem);
      font-weight: 800;
      margin-bottom: 12px
    }

    .hero h1 span {
      background: linear-gradient(135deg, var(--ac), var(--ac2));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent
    }

    .hero p {
      color: var(--text2);
      font-size: 1.1rem;
      margin-bottom: 24px
    }

    .hero-stats {
      display: flex;
      gap: 32px;
      justify-content: center;
      flex-wrap: wrap;
      margin-top: 32px
    }

    .stat {
      background: var(--card);
      border: 1px solid var(--border);
      padding: 16px 24px;
      border-radius: var(--r);
      min-width: 100px
    }

    .stat-num {
      font-size: 1.8rem;
      font-weight: 800;
      color: var(--ac)
    }

    .stat-label {
      font-size: 12px;
      color: var(--text2);
      margin-top: 2px
    }

    .search-wrap {
      max-width: 600px;
      margin: 32px auto;
      padding: 0 24px;
      position: relative
    }

    .search-wrap input {
      width: 100%;
      padding: 14px 50px 14px 20px;
      background: var(--card);
      border: 1px solid var(--border);
      color: var(--text);
      border-radius: 50px;
      font-size: 15px;
      font-family: inherit;
      transition: .2s
    }

    .search-wrap input:focus {
      outline: none;
      border-color: var(--ac);
      box-shadow: 0 0 0 3px rgba(108, 99, 255, .15)
    }

    .search-wrap i {
      position: absolute;
      right: 36px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text2)
    }

    .filters {
      display: flex;
      gap: 8px;
      padding: 0 24px 20px;
      max-width: 1200px;
      margin: 0 auto;
      overflow-x: auto;
      scrollbar-width: none
    }

    .filters::-webkit-scrollbar {
      display: none
    }

    .filter-btn {
      padding: 8px 18px;
      border-radius: 50px;
      border: 1px solid var(--border);
      background: var(--card);
      color: var(--text2);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: .2s;
      white-space: nowrap;
      font-family: inherit;
      display: flex;
      align-items: center;
      gap: 6px
    }

    .filter-btn:hover,
    .filter-btn.active {
      background: var(--ac);
      color: #fff;
      border-color: var(--ac)
    }

    .banners {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 12px;
      padding: 0 24px 24px;
      max-width: 1200px;
      margin: 0 auto
    }

    .banner {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--r);
      padding: 20px;
      cursor: pointer;
      transition: .2s;
      overflow: hidden;
      position: relative
    }

    .banner:hover {
      border-color: rgba(108, 99, 255, .4);
      transform: translateY(-2px)
    }

    .banner-icon {
      font-size: 2rem;
      margin-bottom: 8px;
      display: block
    }

    .banner-title {
      font-weight: 800;
      font-size: 1rem;
      margin-bottom: 4px
    }

    .banner-sub {
      font-size: 12px;
      color: var(--text2)
    }

    .section-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 24px 16px;
      max-width: 1200px;
      margin: 0 auto
    }

    .section-title {
      font-size: 1.4rem;
      font-weight: 800
    }

    .section-title span {
      color: var(--ac)
    }

    .view-all {
      color: var(--ac);
      text-decoration: none;
      font-size: 13px;
      font-weight: 600
    }

    .products {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 16px;
      padding: 0 24px 40px;
      max-width: 1200px;
      margin: 0 auto
    }

    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--r);
      overflow: hidden;
      transition: .25s;
      position: relative;
      cursor: pointer
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: var(--sh);
      border-color: rgba(108, 99, 255, .3)
    }

    .card-badge {
      position: absolute;
      top: 10px;
      left: 10px;
      background: var(--ac2);
      color: #fff;
      font-size: 10px;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 20px;
      z-index: 2
    }

    .card-img {
      width: 100%;
      height: 160px;
      object-fit: contain;
      background: var(--bg3);
      padding: 16px;
      cursor: zoom-in;
      display: block
    }

    .card-img.hidden {
      display: none
    }

    .card-imgs {
      position: relative;
      height: 160px;
      background: var(--bg3);
      overflow: hidden
    }

    .sl-btn {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(0, 0, 0, .45);
      color: #fff;
      border: none;
      cursor: pointer;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      font-size: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 3;
      transition: .2s;
      padding: 0;
      line-height: 1
    }

    .sl-btn:hover {
      background: var(--ac)
    }

    .sl-prev {
      left: 6px
    }

    .sl-next {
      right: 6px
    }

    .sl-dots {
      position: absolute;
      bottom: 6px;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 4px;
      z-index: 3
    }

    .sl-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: rgba(255, 255, 255, .4);
      cursor: pointer;
      transition: .2s
    }

    .sl-dot.active {
      background: var(--ac);
      width: 14px;
      border-radius: 3px
    }

    .card-body {
      padding: 14px
    }

    .card-name {
      font-size: 14px;
      font-weight: 700;
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      gap: 6px;
      overflow: hidden
    }

    .card-name-text {
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      flex-shrink: 1
    }

    .adder-badge,
    .verified-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 10px;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 20px;
      white-space: nowrap;
      flex-shrink: 0
    }

    .adder-badge {
      background: rgba(108, 99, 255, .15);
      color: var(--ac);
      border: 1px solid rgba(108, 99, 255, .3)
    }

    .verified-badge {
      background: rgba(62, 207, 255, .15);
      color: #3ecfff;
      border: 1px solid rgba(62, 207, 255, .35)
    }

    .adder-badge i,
    .verified-badge i {
      font-size: 9px
    }

    .card-meta {
      display: flex;
      gap: 12px;
      color: var(--text2);
      font-size: 12px;
      margin-bottom: 12px
    }

    .card-price {
      font-size: 1.3rem;
      font-weight: 800;
      color: var(--green);
      margin-bottom: 12px
    }

    .card-actions {
      display: flex;
      gap: 8px
    }

    .btn-cart {
      flex: 1;
      padding: 9px;
      background: var(--ac);
      color: #fff;
      border: none;
      border-radius: 10px;
      font-weight: 700;
      font-size: 13px;
      cursor: pointer;
      transition: .2s;
      font-family: inherit;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px
    }

    .btn-cart:hover {
      background: #5548e0
    }

    .btn-wish {
      width: 36px;
      height: 36px;
      background: var(--bg3);
      border: 1px solid var(--border);
      color: var(--text2);
      border-radius: 10px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: .2s
    }

    .btn-wish:hover {
      color: var(--ac2);
      border-color: var(--ac2)
    }

    .toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      background: var(--green);
      color: #0a1a0a;
      padding: 12px 20px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 14px;
      z-index: 999;
      opacity: 0;
      transform: translateY(20px);
      transition: .3s;
      pointer-events: none
    }

    .toast.show {
      opacity: 1;
      transform: translateY(0)
    }

    footer {
      background: var(--bg2);
      border-top: 1px solid var(--border);
      padding: 40px 24px 24px;
      margin-top: 40px
    }

    .footer-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 32px;
      max-width: 1200px;
      margin: 0 auto 32px
    }

    .footer-logo {
      font-size: 1.5rem;
      font-weight: 800;
      background: linear-gradient(135deg, var(--ac), var(--ac2));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      margin-bottom: 10px
    }

    .footer-desc {
      color: var(--text2);
      font-size: 13px;
      line-height: 1.7
    }

    .footer-title {
      font-weight: 700;
      margin-bottom: 12px;
      font-size: 14px
    }

    .footer-links {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 8px
    }

    .footer-links a {
      color: var(--text2);
      text-decoration: none;
      font-size: 13px;
      transition: .15s
    }

    .footer-links a:hover {
      color: var(--ac)
    }

    .footer-bottom {
      text-align: center;
      color: var(--text2);
      font-size: 12px;
      border-top: 1px solid var(--border);
      padding-top: 20px;
      max-width: 1200px;
      margin: 0 auto
    }

    .social-links {
      display: flex;
      gap: 10px;
      margin-top: 12px
    }

    .social-link {
      width: 36px;
      height: 36px;
      background: var(--bg3);
      border: 1px solid var(--border);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--text2);
      text-decoration: none;
      transition: .2s
    }

    .social-link:hover {
      background: var(--ac);
      color: #fff;
      border-color: var(--ac)
    }

    @media(max-width:600px) {
      nav {
        padding: 0 12px
      }

      .hero {
        padding: 40px 16px
      }

      .products {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        padding: 0 12px 32px
      }

      .banners {
        padding: 0 12px 20px
      }
    }

    /* Modal */
    #imgModal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .92);
      z-index: 9999;
      align-items: center;
      justify-content: center;
      cursor: zoom-out
    }

    #imgModal img {
      max-width: 92vw;
      max-height: 88vh;
      border-radius: 12px;
      object-fit: contain
    }

    #imgModal .m-close {
      position: absolute;
      top: 16px;
      right: 16px;
      background: rgba(255, 255, 255, .15);
      color: #fff;
      border: none;
      border-radius: 50%;
      width: 36px;
      height: 36px;
      font-size: 18px;
      cursor: pointer
    }

    #imgModal .m-prev,
    #imgModal .m-next {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(255, 255, 255, .15);
      color: #fff;
      border: none;
      border-radius: 50%;
      width: 44px;
      height: 44px;
      font-size: 22px;
      cursor: pointer
    }

    #imgModal .m-prev {
      left: 16px
    }

    #imgModal .m-next {
      right: 16px
    }

    #imgModal .m-counter {
      position: absolute;
      bottom: 16px;
      left: 50%;
      transform: translateX(-50%);
      color: rgba(255, 255, 255, .6);
      font-size: 13px
    }
  </style>
</head>

<body dir="<?= $lang == 'ku' ? 'rtl' : 'ltr' ?>">

  <!-- Modal بۆ گەورەکردنەوەی وێنە -->
  <div id="imgModal" onclick="closeModal()">
    <button class="m-close" onclick="closeModal()">✕</button>
    <button class="m-prev" onclick="modalNav(-1,event)">&#8249;</button>
    <img id="modalImg" src="">
    <button class="m-next" onclick="modalNav(1,event)">&#8250;</button>
    <div class="m-counter" id="modalCounter"></div>
  </div>

  <nav>
    <a href="mobile.php" class="logo"><i class="fas fa-mobile-alt"></i> MobileShop</a>
    <div class="nav-actions">
      <a href="?dark=<?= $dark ? '0' : '1' ?>" class="nav-btn"><i class="fas fa-<?= $dark ? 'sun' : 'moon' ?>"></i></a>
      <a href="?lang=<?= $lang == 'ku' ? 'en' : 'ku' ?>" class="nav-btn"><?= $lang == 'ku' ? 'EN' : 'کو' ?></a>
      <a href="cart.php" class="nav-btn cart-btn">
        <i class="fas fa-shopping-cart"></i>
        <?php if ($cart_count > 0): ?><span class="badge"><?= $cart_count ?></span><?php endif; ?>
      </a>
      <?php if ($userData):
        $av = (!empty($userData['profile_image']) && file_exists($userData['profile_image'])) ? $userData['profile_image'] : "https://ui-avatars.com/api/?name=" . urlencode($userData['FirstName'] . '+' . $userData['LastName']) . "&size=34&background=6c63ff&color=fff";
        ?>
        <a href="profile.php" class="nav-btn" style="padding:5px 12px;gap:8px">
          <img src="<?= $av ?>" class="avatar"> <?= htmlspecialchars($userData['FirstName']) ?>
        </a>
      <?php else: ?>
        <a href="profile.php" class="nav-btn"><i class="fas fa-user"></i></a>
      <?php endif; ?>
      <?php if ($userData && !empty($userData['is_admin']) && $pending_count > 0):
        $pend_items = $conn->query("SELECT p.*,CONCAT(u.FirstName,' ',u.LastName) AS uname FROM products p LEFT JOIN users u ON u.id=p.added_by WHERE p.status='pending' ORDER BY p.id DESC LIMIT 5");
        ?>
        <div class="notif-btn" id="notifBtn" onclick="toggleNotif()">
          <button class="nav-btn" style="color:#f39c12;border-color:rgba(243,156,18,.3);position:relative">
            <i class="fas fa-bell"></i><span class="notif-dot"><?= $pending_count ?></span>
          </button>
          <div class="notif-popup" id="notifPopup">
            <div class="notif-head">🔔 <?= $pending_count ?> بەرهەمی چاوەڕوان</div>
            <?php while ($ni = $pend_items->fetch_assoc()):
              $ni_img = (!empty($ni['image']) && file_exists("uploads/" . $ni['image'])) ? "uploads/" . $ni['image'] : "https://via.placeholder.com/36/1e1e2e/6c63ff?text=📱";
              ?>
              <div class="notif-item">
                <img src="<?= $ni_img ?>" class="notif-img">
                <div class="notif-info">
                  <div class="notif-name"><?= htmlspecialchars($ni['brand'] . ' ' . $ni['name']) ?></div>
                  <div class="notif-sub">👤 <?= htmlspecialchars($ni['uname'] ?? 'نەزانراو') ?> ·
                    $<?= number_format($ni['price'], 2) ?></div>
                  <div class="notif-actions">
                    <a href="admin.php?approve=<?= $ni['id'] ?>" class="na-ok">✅ ئەکسێپت</a>
                    <a href="admin.php?reject=<?= $ni['id'] ?>" class="na-rej" onclick="return confirm('ڕەدبکرێت؟')">❌
                      ڕەد</a>
                  </div>
                </div>
              </div>
            <?php endwhile; ?>
            <div class="notif-footer"><a href="admin.php?tab=pending">بینینی هەمووی ←</a></div>
          </div>
        </div>
      <?php endif; ?>
      <a href="add_product.php" class="nav-btn"><i class="fas fa-plus"></i></a>
      <a href="logout.php" class="nav-btn" style="color:#ff6584;border-color:rgba(255,101,132,.3)"><i
          class="fas fa-sign-out-alt"></i></a>
    </div>
  </nav>

  <section class="hero">
    <h1><?= $lang == 'ku' ? 'بەرهەمی <span>باشترین</span> مۆبایل' : 'Find Your <span>Perfect</span> Mobile' ?></h1>
    <p>
      <?= $lang == 'ku' ? 'کوالیتی بەرز • نرخی گونجاو • گەیاندنی خێرا' : 'Premium Quality • Best Prices • Fast Delivery' ?>
    </p>
    <div class="hero-stats">
      <div class="stat">
        <div class="stat-num"><?= $total ?>+</div>
        <div class="stat-label"><?= $tr['products'] ?></div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= $brands ?>+</div>
        <div class="stat-label"><?= $lang == 'ku' ? 'براند' : 'Brands' ?></div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= $cart_count ?></div>
        <div class="stat-label"><?= $tr['cart'] ?></div>
      </div>
    </div>
  </section>

  <div class="search-wrap">
    <input id="searchInput" type="text" placeholder="🔍 <?= $tr['search'] ?>" oninput="filterAll()">
    <i class="fas fa-search"></i>
  </div>

  <div class="filters">
    <button class="filter-btn active" onclick="setFilter('all',this)"><?= $tr['all'] ?></button>
    <button class="filter-btn" onclick="setFilter('apple',this)"><i class="fab fa-apple"></i> Apple</button>
    <button class="filter-btn" onclick="setFilter('samsung',this)"><i class="fas fa-mobile-alt"></i> Samsung</button>
    <button class="filter-btn" onclick="setFilter('xiaomi',this)"><i class="fas fa-fire"></i> Xiaomi</button>
    <button class="filter-btn" onclick="setFilter('huawei',this)">Huawei</button>
  </div>

  <div class="banners">
    <div class="banner" onclick="setFilter('apple',document.querySelector('[onclick*=apple]'))">
      <i class="fab fa-apple banner-icon"></i>
      <div class="banner-title"><?= $lang == 'ku' ? 'ئایفۆنی تازە' : 'Latest iPhone' ?></div>
      <div class="banner-sub"><?= $lang == 'ku' ? 'ئایفۆن ١٥ پرۆ مەکس' : 'iPhone 15 Pro Max Series' ?></div>
    </div>
    <div class="banner" onclick="setFilter('samsung',document.querySelector('[onclick*=samsung]'))">
      <i class="fas fa-mobile-alt banner-icon"></i>
      <div class="banner-title"><?= $lang == 'ku' ? 'گەلەکسی S24' : 'Galaxy S24' ?></div>
      <div class="banner-sub"><?= $lang == 'ku' ? 'ئەی ئای دروستکراو' : 'AI-Powered' ?></div>
    </div>
    <div class="banner" onclick="setFilter('xiaomi',document.querySelector('[onclick*=xiaomi]'))">
      <i class="fas fa-fire banner-icon"></i>
      <div class="banner-title"><?= $lang == 'ku' ? 'شیاۆمی' : 'Xiaomi' ?></div>
      <div class="banner-sub"><?= $lang == 'ku' ? 'بەرزترین ئاستی تەکنەلۆجیا' : 'Top Tech, Smart Price' ?></div>
    </div>
  </div>

  <div class="section-header">
    <div class="section-title"><?= $tr['products'] ?> <span>(<?= $total ?>)</span></div>
    <a href="add_product.php" class="view-all"><i class="fas fa-plus"></i> <?= $tr['add_product'] ?></a>
  </div>

  <div class="products" id="productsGrid">
    <?php if ($products && $products->num_rows > 0):
      $i = 0;
      while ($row = $products->fetch_assoc()):
        $img = "uploads/" . $row['image'];
        if (!file_exists($img) || empty($row['image']))
          $img = "https://via.placeholder.com/300x200/1a1a26/6c63ff?text=" . urlencode($row['brand']);
        $badges = ['NEW', 'HOT', '🔥'];
        $i++;
        ?>
        <?php
        // کۆکردنەوەی هەموو وێنەکان
        $allImgs = [];
        if (!empty($productImages[$row['id']])) {
          foreach ($productImages[$row['id']] as $pi) {
            $allImgs[] = "uploads/$pi";
          }
        }
        // ئەگەر هیچ وێنەیەک نەبوو لە product_images، وێنەی سەرەکی بەکاربهێنە
        if (empty($allImgs))
          $allImgs[] = $img;
        $hasMultiple = count($allImgs) > 1;
        $sid = 'sl' . $row['id'];
        ?>
        <div class="card" data-cat="<?= strtolower($row['brand']) ?>"
          data-name="<?= strtolower($row['brand'] . ' ' . $row['name'] . ' ' . $row['storage'] . ' ' . $row['color']) ?>">
          <div class="card-badge"><?= $badges[$i % 3] ?></div>
          <div class="card-imgs" data-imgs='<?= htmlspecialchars(json_encode($allImgs), ENT_QUOTES) ?>'>
            <?php foreach ($allImgs as $si => $simg): ?>
              <img src="<?= $simg ?>" loading="lazy" class="card-img<?= $si > 0 ? ' hidden' : '' ?>" data-idx="<?= $si ?>">
            <?php endforeach; ?>
            <?php if ($hasMultiple): ?>
              <button class="sl-btn sl-prev">&#8249;</button>
              <button class="sl-btn sl-next">&#8250;</button>
              <div class="sl-dots"><?php for ($d = 0; $d < count($allImgs); $d++): ?><span
                    class="sl-dot<?= $d == 0 ? ' active' : '' ?>"></span><?php endfor; ?></div>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <div class="card-name">
              <span class="card-name-text"><?= htmlspecialchars($row['brand'] . ' ' . $row['name']) ?></span>
              <?php if (!empty($row['added_by_name'])): ?>
                <span class="adder-badge"><i class="fas fa-user"></i> <?= htmlspecialchars($row['added_by_name']) ?></span>
              <?php endif; ?>
              <?php if (!empty($row['is_verified']) && $row['is_verified'] == 1): ?>
                <span class="verified-badge"><i class="fas fa-check-circle"></i>
                  <?= $lang == 'ku' ? 'ڤێریفاید' : 'Verified' ?></span>
              <?php endif; ?>
            </div>
            <div class="card-meta">
              <span><i class="fas fa-hdd"></i> <?= htmlspecialchars($row['storage']) ?></span>
              <span><i class="fas fa-circle"
                  style="color:<?= strtolower($row['color']) ?>;-webkit-text-fill-color:initial"></i>
                <?= htmlspecialchars($row['color']) ?></span>
            </div>
            <div class="card-price">$<?= number_format($row['price'], 2) ?></div>
            <div class="card-actions">
              <form method="POST" style="flex:1">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button type="submit" name="add_to_cart" class="btn-cart"><i class="fas fa-cart-plus"></i>
                  <?= $tr['add_to_cart'] ?></button>
              </form>
              <button class="btn-wish" onclick="toggleWish(this)"><i class="far fa-heart"></i></button>
            </div>
          </div>
        </div>
      <?php endwhile; else: ?>
      <div style="grid-column:1/-1;text-align:center;padding:60px;color:var(--text2)">
        <i class="fas fa-box-open" style="font-size:3rem;margin-bottom:16px;display:block"></i><?= $tr['no_products'] ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="toast" id="toast">✓ <?= $lang == 'ku' ? 'زیادکرا بۆ سەبەتە' : 'Added to Cart' ?></div>

  <footer>
    <div class="footer-grid">
      <div>
        <div class="footer-logo">📱 MobileShop</div>
        <p class="footer-desc">
          <?= $lang == 'ku' ? 'باشترین شوێن بۆ کڕینی مۆبایل لە سلێمانی.' : 'Best place to buy mobiles in Sulaymaniyah.' ?>
        </p>
        <div class="social-links">
          <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
          <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
          <a href="#" class="social-link"><i class="fab fa-tiktok"></i></a>
          <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
        </div>
      </div>
      <div>
        <div class="footer-title"><?= $lang == 'ku' ? 'بەستەرەکان' : 'Quick Links' ?></div>
        <ul class="footer-links">
          <li><a href="mobile.php"><i class="fas fa-home"></i> <?= $tr['home'] ?></a></li>
          <li><a href="cart.php"><i class="fas fa-cart-shopping"></i> <?= $tr['cart'] ?></a></li>
          <li><a href="add_product.php"><i class="fas fa-plus"></i> <?= $tr['add_product'] ?></a></li>
          <li><a href="about.html"><i class="fas fa-info-circle"></i> <?= $lang == 'ku' ? 'دەربارە' : 'About' ?></a>
          </li>
        </ul>
      </div>
      <div>
        <div class="footer-title"><?= $lang == 'ku' ? 'پەیوەندی' : 'Contact' ?></div>
        <ul class="footer-links">
          <li><a href="tel:+9647501234567"><i class="fas fa-phone"></i> +964 750 123 4567</a></li>
          <li><a href="mailto:info@mobileshop.iq"><i class="fas fa-envelope"></i> info@mobileshop.iq</a></li>
          <li><a href="#"><i class="fas fa-map-marker-alt"></i>
              <?= $lang == 'ku' ? 'سلێمانی، عێراق' : 'Sulaymaniyah, Iraq' ?></a></li>
        </ul>
      </div>
      <div>
        <div class="footer-title"><?= $lang == 'ku' ? 'خزمەتگوزاریەکان' : 'Services' ?></div>
        <ul class="footer-links">
          <li><a href="#"><i class="fas fa-shield-alt"></i> <?= $lang == 'ku' ? 'واڕانتی' : 'Warranty' ?></a></li>
          <li><a href="#"><i class="fas fa-truck"></i> <?= $lang == 'ku' ? 'گەیاندن' : 'Delivery' ?></a></li>
          <li><a href="#"><i class="fas fa-tools"></i> <?= $lang == 'ku' ? 'چاکردنەوە' : 'Repair' ?></a></li>
          <li><a href="#"><i class="fas fa-exchange-alt"></i> <?= $lang == 'ku' ? 'گۆڕینەوە' : 'Exchange' ?></a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">© 2024 MobileShop
      <?= $lang == 'ku' ? '· هەموو مافەکان پارێزراون' : '· All Rights Reserved' ?>
    </div>
  </footer>

  <script>
    // فلتەر و گەڕان
    let af = 'all';
    function setFilter(c, b) { af = c; document.querySelectorAll('.filter-btn').forEach(x => x.classList.remove('active')); if (b) b.classList.add('active'); filterAll(); }
    function filterAll() { const q = document.getElementById('searchInput').value.toLowerCase(); document.querySelectorAll('.card').forEach(c => { c.style.display = (af === 'all' || c.dataset.cat === af) && (!q || c.dataset.name.includes(q)) ? '' : 'none'; }); }
    function toggleNotif() { const p = document.getElementById('notifPopup'); if (p) p.classList.toggle('show'); }
    document.addEventListener('click', e => { const nb = document.getElementById('notifBtn'); if (nb && !nb.contains(e.target)) { const p = document.getElementById('notifPopup'); if (p) p.classList.remove('show'); } });
    function toggleWish(b) { const i = b.querySelector('i'); i.classList.toggle('far'); i.classList.toggle('fas'); i.style.color = i.classList.contains('fas') ? 'var(--ac2)' : ''; b.style.borderColor = i.classList.contains('fas') ? 'var(--ac2)' : ''; }

    // سلایدەر و Modal — هەموو لە یەک جیاتی
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('.card-imgs').forEach(wrap => {
        const imgs = wrap.querySelectorAll('.card-img');
        const dots = wrap.querySelectorAll('.sl-dot');
        let cur = 0;
        const go = n => { imgs[cur].classList.add('hidden'); dots[cur] && dots[cur].classList.remove('active'); cur = (n + imgs.length) % imgs.length; imgs[cur].classList.remove('hidden'); dots[cur] && dots[cur].classList.add('active'); };
        wrap.querySelector('.sl-prev') && wrap.querySelector('.sl-prev').addEventListener('click', e => { e.stopPropagation(); go(cur - 1); });
        wrap.querySelector('.sl-next') && wrap.querySelector('.sl-next').addEventListener('click', e => { e.stopPropagation(); go(cur + 1); });
        dots.forEach((d, i) => d.addEventListener('click', e => { e.stopPropagation(); go(i); }));
        // کلیک لەسەر وێنە → modal
        imgs.forEach((img, i) => img.addEventListener('click', () => {
          const all = JSON.parse(wrap.dataset.imgs);
          openModal(all, i);
        }));
      });
    });

    // Modal
    let mImgs = [], mIdx = 0;
    const modal = document.getElementById('imgModal');
    const modalImg = document.getElementById('modalImg');
    const modalCnt = document.getElementById('modalCounter');
    function openModal(imgs, idx) { mImgs = imgs; mIdx = idx; modal.style.display = 'flex'; modalImg.src = mImgs[mIdx]; modalCnt.textContent = mImgs.length > 1 ? (mIdx + 1) + '/' + mImgs.length : ''; }
    function closeModal() { modal.style.display = 'none'; }
    function modalNav(d, e) { e.stopPropagation(); mIdx = (mIdx + d + mImgs.length) % mImgs.length; modalImg.src = mImgs[mIdx]; modalCnt.textContent = mImgs.length > 1 ? (mIdx + 1) + '/' + mImgs.length : ''; }
    document.addEventListener('keydown', e => { if (!modal.style.display || modal.style.display === 'none') return; if (e.key === 'Escape') closeModal(); if (e.key === 'ArrowLeft') modalNav(-1, e); if (e.key === 'ArrowRight') modalNav(1, e); });
  </script>
</body>

</html>
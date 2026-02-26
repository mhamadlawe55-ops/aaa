<?php
include 'connect.php';
if (!isLoggedIn() || !isAdmin()) {
  header("Location: mobile.php");
  exit();
}

$uid = (int) $_SESSION['user_id'];
$msg = '';

// ئەکسێپت
if (isset($_GET['approve'])) {
  $pid = (int) $_GET['approve'];
  $conn->query("UPDATE products SET status='approved' WHERE id=$pid");
  header("Location: admin.php?tab=pending");
  exit();
}
// ڕەدکردنەوە
if (isset($_GET['reject'])) {
  $pid = (int) $_GET['reject'];
  $conn->query("UPDATE products SET status='rejected' WHERE id=$pid");
  header("Location: admin.php?tab=pending");
  exit();
}
// سڕینەوەی بەرهەم
if (isset($_GET['delete'])) {
  $pid = (int) $_GET['delete'];
  $conn->query("DELETE FROM product_images WHERE product_id=$pid");
  $conn->query("DELETE FROM products WHERE id=$pid");
  header("Location: admin.php");
  exit();
}
// سڕینەوەی ئەکاونت
if (isset($_GET['del_user'])) {
  $duid = (int) $_GET['del_user'];
  if ($duid != $uid) {
    $conn->query("DELETE FROM product_images WHERE product_id IN (SELECT id FROM products WHERE added_by=$duid)");
    $conn->query("DELETE FROM products WHERE added_by=$duid");
    $conn->query("DELETE FROM users WHERE id=$duid AND is_admin=0");
  }
  header("Location: admin.php");
  exit();
}

// ڤێریفایدکردنی ئەکاونت
if (isset($_GET['verify'])) {
  $vuid = (int) $_GET['verify'];
  $conn->query("UPDATE users SET is_verified=1 WHERE id=$vuid AND is_admin=0");
  header("Location: admin.php?tab=users");
  exit();
}
// لابردنی ڤێریفاید
if (isset($_GET['unverify'])) {
  $vuid = (int) $_GET['unverify'];
  $conn->query("UPDATE users SET is_verified=0 WHERE id=$vuid AND is_admin=0");
  header("Location: admin.php?tab=users");
  exit();
}

$tab = $_GET['tab'] ?? 'pending';

$pending = $conn->query("SELECT p.*,CONCAT(u.FirstName,' ',u.LastName) AS uname FROM products p LEFT JOIN users u ON u.id=p.added_by WHERE p.status='pending' ORDER BY p.id DESC");
$approved = $conn->query("SELECT p.*,CONCAT(u.FirstName,' ',u.LastName) AS uname FROM products p LEFT JOIN users u ON u.id=p.added_by WHERE p.status='approved' ORDER BY p.id DESC");
$allProds = $conn->query("SELECT p.*,CONCAT(u.FirstName,' ',u.LastName) AS uname FROM products p LEFT JOIN users u ON u.id=p.added_by ORDER BY p.id DESC");
$users = $conn->query("SELECT u.*,(SELECT COUNT(*) FROM products WHERE added_by=u.id) as pcount FROM users u ORDER BY u.is_admin DESC,u.id ASC");

$cnt_pending = $pending->num_rows;
$cnt_approved = $approved->num_rows;
$cnt_all = $allProds->num_rows;
$cnt_users = $users->num_rows;
?>
<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>پانێلی ئەدمین</title>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;700&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Noto Sans Arabic', sans-serif
    }

    body {
      background: #0f0f18;
      color: #e0e0f0;
      min-height: 100vh
    }

    nav {
      background: #16161f;
      border-bottom: 1px solid rgba(255, 255, 255, .07);
      padding: 0 20px;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 100
    }

    .logo {
      font-size: 1rem;
      font-weight: 700;
      color: #6c63ff
    }

    .nav-links {
      display: flex;
      gap: 8px
    }

    .nb {
      background: #1e1e2e;
      border: 1px solid rgba(255, 255, 255, .1);
      color: #ccc;
      padding: 7px 12px;
      border-radius: 9px;
      text-decoration: none;
      font-size: 12px;
      font-weight: 600;
      transition: .2s
    }

    .nb:hover {
      background: #6c63ff;
      color: #fff;
      border-color: #6c63ff
    }

    .wrap {
      max-width: 1000px;
      margin: 0 auto;
      padding: 20px 14px
    }

    .stats {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
      margin-bottom: 20px
    }

    .stat {
      background: #16161f;
      border: 1px solid rgba(255, 255, 255, .07);
      border-radius: 12px;
      padding: 14px;
      text-align: center;
      cursor: pointer;
      transition: .2s
    }

    .stat:hover {
      border-color: #6c63ff
    }

    .stat.active {
      border-color: #6c63ff;
      background: #1a1a2e
    }

    .stat-n {
      font-size: 1.7rem;
      font-weight: 800
    }

    .stat-n.orange {
      color: #f39c12
    }

    .stat-n.green {
      color: #00d084
    }

    .stat-n.purple {
      color: #6c63ff
    }

    .stat-n.blue {
      color: #3ecfff
    }

    .stat-l {
      font-size: 11px;
      color: #777;
      margin-top: 3px
    }

    /* تابەکان */
    .tabs {
      display: flex;
      gap: 6px;
      margin-bottom: 16px;
      flex-wrap: wrap
    }

    .tab {
      padding: 8px 16px;
      border-radius: 9px;
      border: 1px solid rgba(255, 255, 255, .1);
      background: #16161f;
      color: #888;
      font-family: inherit;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      transition: .2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px
    }

    .tab:hover {
      border-color: #6c63ff;
      color: #6c63ff
    }

    .tab.active {
      background: #6c63ff;
      color: #fff;
      border-color: #6c63ff
    }

    .tab .badge {
      background: rgba(255, 255, 255, .25);
      border-radius: 20px;
      padding: 1px 7px;
      font-size: 10px
    }

    /* کارتی بەرهەمی pending */
    .pcard {
      background: #16161f;
      border: 1px solid rgba(255, 165, 0, .2);
      border-radius: 14px;
      overflow: hidden;
      margin-bottom: 10px
    }

    .pcard-top {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px
    }

    .pcard-img {
      width: 70px;
      height: 70px;
      object-fit: contain;
      border-radius: 10px;
      background: #1e1e2e;
      flex-shrink: 0
    }

    .pcard-info {
      flex: 1;
      min-width: 0
    }

    .pcard-name {
      font-size: 14px;
      font-weight: 700
    }

    .pcard-meta {
      font-size: 11px;
      color: #777;
      margin-top: 3px
    }

    .pcard-owner {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      background: rgba(108, 99, 255, .15);
      color: #a09cff;
      border: 1px solid rgba(108, 99, 255, .25);
      font-size: 11px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px;
      margin-top: 5px
    }

    .pcard-price {
      font-size: 15px;
      font-weight: 800;
      color: #00d084;
      white-space: nowrap
    }

    .pcard-actions {
      display: flex;
      gap: 8px;
      padding: 0 14px 14px
    }

    .btn-approve {
      flex: 1;
      padding: 10px;
      background: #00d084;
      color: #fff;
      border: none;
      border-radius: 9px;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      transition: .2s;
      text-decoration: none;
      text-align: center
    }

    .btn-approve:hover {
      background: #00b870
    }

    .btn-reject {
      flex: 1;
      padding: 10px;
      background: rgba(255, 101, 132, .15);
      color: #ff6584;
      border: 1px solid rgba(255, 101, 132, .3);
      border-radius: 9px;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      transition: .2s;
      text-decoration: none;
      text-align: center
    }

    .btn-reject:hover {
      background: #ff6584;
      color: #fff
    }

    .pending-tag {
      background: rgba(243, 156, 18, .15);
      color: #f39c12;
      border: 1px solid rgba(243, 156, 18, .3);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px
    }

    /* تەیبڵ */
    .tbl {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px
    }

    .tbl th {
      padding: 10px 12px;
      font-size: 11px;
      font-weight: 700;
      color: #666;
      text-align: right;
      border-bottom: 1px solid rgba(255, 255, 255, .06)
    }

    .tbl td {
      padding: 10px 12px;
      border-bottom: 1px solid rgba(255, 255, 255, .04);
      vertical-align: middle
    }

    .tbl tr:last-child td {
      border: none
    }

    .tbl tr:hover td {
      background: rgba(255, 255, 255, .02)
    }

    .timg {
      width: 40px;
      height: 40px;
      object-fit: contain;
      border-radius: 7px;
      background: #1e1e2e
    }

    .price {
      color: #00d084;
      font-weight: 700
    }

    .approved-tag {
      background: rgba(0, 208, 132, .1);
      color: #00d084;
      border: 1px solid rgba(0, 208, 132, .2);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px
    }

    .rejected-tag {
      background: rgba(255, 101, 132, .1);
      color: #ff6584;
      border: 1px solid rgba(255, 101, 132, .2);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px
    }

    .btn-sm-del {
      padding: 5px 10px;
      background: rgba(255, 101, 132, .1);
      color: #ff6584;
      border: 1px solid rgba(255, 101, 132, .3);
      border-radius: 7px;
      font-family: inherit;
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      transition: .2s
    }

    .btn-sm-del:hover {
      background: #ff6584;
      color: #fff
    }

    /* یوزەرەکان */
    .urow {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #16161f;
      border-radius: 10px;
      padding: 10px 12px;
      margin-bottom: 8px;
      border: 1px solid rgba(255, 255, 255, .05)
    }

    .uav {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #6c63ff;
      flex-shrink: 0
    }

    .uinfo {
      flex: 1;
      min-width: 0
    }

    .uname {
      font-size: 13px;
      font-weight: 700
    }

    .uemail {
      font-size: 11px;
      color: #666;
      margin-top: 1px
    }

    .ubadge-a {
      background: rgba(108, 99, 255, .2);
      color: #6c63ff;
      border: 1px solid rgba(108, 99, 255, .3);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px
    }

    .ubadge-u {
      background: rgba(0, 208, 132, .1);
      color: #00d084;
      border: 1px solid rgba(0, 208, 132, .2);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px
    }

    .upc {
      font-size: 11px;
      color: #666;
      white-space: nowrap
    }

    .ubadge-v {
      background: rgba(62, 207, 255, .15);
      color: #3ecfff;
      border: 1px solid rgba(62, 207, 255, .3);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px
    }

    .btn-verify {
      padding: 6px 10px;
      background: rgba(62, 207, 255, .1);
      color: #3ecfff;
      border: 1px solid rgba(62, 207, 255, .3);
      border-radius: 8px;
      font-family: inherit;
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      transition: .2s;
      text-decoration: none
    }

    .btn-verify:hover {
      background: #3ecfff;
      color: #000
    }

    .btn-unverify {
      padding: 6px 10px;
      background: rgba(243, 156, 18, .1);
      color: #f39c12;
      border: 1px solid rgba(243, 156, 18, .3);
      border-radius: 8px;
      font-family: inherit;
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      transition: .2s;
      text-decoration: none
    }

    .btn-unverify:hover {
      background: #f39c12;
      color: #fff
    }

    .sec {
      background: #16161f;
      border: 1px solid rgba(255, 255, 255, .07);
      border-radius: 14px;
      overflow: hidden;
      margin-bottom: 12px
    }

    .sec-head {
      padding: 12px 16px;
      border-bottom: 1px solid rgba(255, 255, 255, .07);
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 13px;
      font-weight: 700
    }

    .empty {
      text-align: center;
      padding: 40px;
      color: #555;
      font-size: 13px
    }

    /* modal */
    .modal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .7);
      z-index: 999;
      align-items: center;
      justify-content: center;
      padding: 16px
    }

    .modal.open {
      display: flex
    }

    .mbox {
      background: #1e1e2e;
      border: 1px solid rgba(255, 255, 255, .1);
      border-radius: 20px;
      padding: 28px;
      width: 100%;
      max-width: 340px;
      text-align: center
    }

    .mbox-icon {
      font-size: 3rem;
      margin-bottom: 12px
    }

    .mbox h3 {
      font-size: 1rem;
      font-weight: 700;
      margin-bottom: 8px
    }

    .mbox p {
      font-size: 12px;
      color: #777;
      margin-bottom: 20px;
      line-height: 1.6
    }

    .mbtns {
      display: flex;
      gap: 10px
    }

    .mbtns a,
    .mbtns button {
      flex: 1;
      padding: 10px;
      border-radius: 10px;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      text-align: center;
      border: none;
      transition: .2s
    }

    .mb-cancel {
      background: #2a2a3e;
      color: #ccc
    }

    .mb-del {
      background: #ff6584;
      color: #fff
    }
  </style>
</head>

<body>
  <nav>
    <div class="logo">🛡 پانێلی ئەدمین</div>
    <div class="nav-links">
      <a href="mobile.php" class="nb">🏪 فرۆشگا</a>
      <a href="profile.php" class="nb">👤 پرۆفایل</a>
      <a href="logout.php" class="nb" style="color:#ff6584">چوونەدەرەوە</a>
    </div>
  </nav>

  <div class="wrap">
    <!-- ئامارەکان -->
    <div class="stats">
      <div class="stat <?= $tab == 'pending' ? 'active' : '' ?>" onclick="location.href='?tab=pending'">
        <div class="stat-n orange"><?= $cnt_pending ?></div>
        <div class="stat-l">⏳ چاوەڕوان</div>
      </div>
      <div class="stat <?= $tab == 'approved' ? 'active' : '' ?>" onclick="location.href='?tab=approved'">
        <div class="stat-n green"><?= $cnt_approved ?></div>
        <div class="stat-l">✅ ئەکسێپتکراو</div>
      </div>
      <div class="stat <?= $tab == 'all' ? 'active' : '' ?>" onclick="location.href='?tab=all'">
        <div class="stat-n purple"><?= $cnt_all ?></div>
        <div class="stat-l">📦 هەموو بەرهەم</div>
      </div>
      <div class="stat <?= $tab == 'users' ? 'active' : '' ?>" onclick="location.href='?tab=users'">
        <div class="stat-n blue"><?= $cnt_users ?></div>
        <div class="stat-l">👥 ئەکاونت</div>
      </div>
    </div>

    <!-- تابەکان -->
    <div class="tabs">
      <a href="?tab=pending" class="tab <?= $tab == 'pending' ? 'active' : '' ?>">⏳ چاوەڕوان
        <?php if ($cnt_pending > 0): ?><span class="badge"><?= $cnt_pending ?></span><?php endif ?></a>
      <a href="?tab=approved" class="tab <?= $tab == 'approved' ? 'active' : '' ?>">✅ ئەکسێپتکراو</a>
      <a href="?tab=all" class="tab <?= $tab == 'all' ? 'active' : '' ?>">📦 هەموو بەرهەم</a>
      <a href="?tab=users" class="tab <?= $tab == 'users' ? 'active' : '' ?>">👥 ئەکاونتەکان</a>
    </div>

    <?php if ($tab == 'pending'): ?>
      <!-- بەرهەمی چاوەڕوان -->
      <?php if ($cnt_pending == 0): ?>
        <div class="sec">
          <div class="empty">✅ هیچ بەرهەمێک چاوەڕوان نییە</div>
        </div>
      <?php else:
        while ($pp = $pending->fetch_assoc()):
          $pimg = (!empty($pp['image']) && file_exists('uploads/' . $pp['image'])) ? 'uploads/' . $pp['image'] : 'https://via.placeholder.com/70/1e1e2e/6c63ff?text=📱';
          ?>
          <div class="pcard">
            <div class="pcard-top">
              <img src="<?= $pimg ?>" class="pcard-img">
              <div class="pcard-info">
                <div class="pcard-name"><?= htmlspecialchars($pp['brand'] . ' ' . $pp['name']) ?></div>
                <div class="pcard-meta"><?= htmlspecialchars($pp['storage']) ?> · <?= htmlspecialchars($pp['color']) ?></div>
                <div style="margin-top:5px"><span class="pcard-owner">👤
                    <?= htmlspecialchars($pp['uname'] ?? 'نەزانراو') ?></span></div>
              </div>
              <div>
                <div class="pcard-price">$<?= number_format($pp['price'], 2) ?></div>
                <div style="text-align:center;margin-top:6px"><span class="pending-tag">⏳ چاوەڕوان</span></div>
              </div>
            </div>
            <div class="pcard-actions">
              <a href="?approve=<?= $pp['id'] ?>" class="btn-approve">✅ ئەکسێپت</a>
              <a href="?reject=<?= $pp['id'] ?>" class="btn-reject" onclick="return confirm('دڵنیایت لە ڕەدکردنەوە؟')">❌
                ڕەدکردنەوە</a>
              <button class="btn-sm-del"
                onclick="doConfirm('?delete=<?= $pp['id'] ?>','<?= htmlspecialchars($pp['brand'] . ' ' . $pp['name']) ?>')">🗑</button>
            </div>
          </div>
        <?php endwhile; endif; ?>

    <?php elseif ($tab == 'approved'): ?>
      <div class="sec">
        <div class="sec-head"><span>✅ بەرهەمی ئەکسێپتکراو</span><span class="approved-tag"><?= $cnt_approved ?></span>
        </div>
        <?php if ($cnt_approved == 0): ?>
          <div class="empty">هیچ بەرهەمێک نییە</div>
        <?php else: ?>
          <table class="tbl">
            <thead>
              <tr>
                <th>وێنە</th>
                <th>ناو</th>
                <th>زیادکەر</th>
                <th>نرخ</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php while ($pp = $approved->fetch_assoc()):
                $pimg = (!empty($pp['image']) && file_exists('uploads/' . $pp['image'])) ? 'uploads/' . $pp['image'] : 'https://via.placeholder.com/40/1e1e2e/6c63ff?text=📱';
                ?>
                <tr>
                  <td><img src="<?= $pimg ?>" class="timg"></td>
                  <td><?= htmlspecialchars($pp['brand'] . ' ' . $pp['name']) ?><br><span
                      style="font-size:11px;color:#555"><?= htmlspecialchars($pp['storage']) ?> ·
                      <?= htmlspecialchars($pp['color']) ?></span></td>
                  <td><span class="pcard-owner">👤 <?= htmlspecialchars($pp['uname'] ?? 'نەزانراو') ?></span></td>
                  <td class="price">$<?= number_format($pp['price'], 2) ?></td>
                  <td><button class="btn-sm-del"
                      onclick="doConfirm('?delete=<?= $pp['id'] ?>','<?= htmlspecialchars($pp['brand'] . ' ' . $pp['name']) ?>')">🗑
                      سڕینەوە</button></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table><?php endif; ?>
      </div>

    <?php elseif ($tab == 'all'): ?>
      <div class="sec">
        <div class="sec-head"><span>📦 هەموو بەرهەمەکان</span><span
            style="color:#6c63ff;font-weight:700"><?= $cnt_all ?></span></div>
        <?php if ($cnt_all == 0): ?>
          <div class="empty">هیچ بەرهەمێک نییە</div>
        <?php else: ?>
          <table class="tbl">
            <thead>
              <tr>
                <th>وێنە</th>
                <th>ناو</th>
                <th>زیادکەر</th>
                <th>باری</th>
                <th>نرخ</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php while ($pp = $allProds->fetch_assoc()):
                $pimg = (!empty($pp['image']) && file_exists('uploads/' . $pp['image'])) ? 'uploads/' . $pp['image'] : 'https://via.placeholder.com/40/1e1e2e/6c63ff?text=📱';
                $stag = $pp['status'] == 'approved' ? '<span class="approved-tag">✅ ئەکسێپت</span>' : ($pp['status'] == 'rejected' ? '<span class="rejected-tag">❌ ڕەدکرا</span>' : '<span class="pending-tag">⏳ چاوەڕوان</span>');
                ?>
                <tr>
                  <td><img src="<?= $pimg ?>" class="timg"></td>
                  <td><?= htmlspecialchars($pp['brand'] . ' ' . $pp['name']) ?></td>
                  <td><span class="pcard-owner">👤 <?= htmlspecialchars($pp['uname'] ?? 'نەزانراو') ?></span></td>
                  <td><?= $stag ?></td>
                  <td class="price">$<?= number_format($pp['price'], 2) ?></td>
                  <td><button class="btn-sm-del"
                      onclick="doConfirm('?delete=<?= $pp['id'] ?>','<?= htmlspecialchars($pp['brand'] . ' ' . $pp['name']) ?>')">🗑</button>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table><?php endif; ?>
      </div>

    <?php elseif ($tab == 'users'): ?>
      <?php while ($uu = $users->fetch_assoc()):
        $uav = (!empty($uu['profile_image']) && file_exists($uu['profile_image'])) ? $uu['profile_image'] : "https://ui-avatars.com/api/?name=" . urlencode($uu['FirstName'] . ' ' . $uu['LastName']) . "&size=36&background=6c63ff&color=fff";
        ?>
        <div class="urow">
          <img src="<?= $uav ?>" class="uav">
          <div class="uinfo">
            <div class="uname"><?= htmlspecialchars($uu['FirstName'] . ' ' . $uu['LastName']) ?></div>
            <div class="uemail"><?= htmlspecialchars($uu['Email']) ?></div>
          </div>
          <span
            class="<?= $uu['is_admin'] ? 'ubadge-a' : 'ubadge-u' ?>"><?= $uu['is_admin'] ? '🛡 ئەدمین' : '👤 یوزەر' ?></span>
          <?php if (!$uu['is_admin']): ?>
            <?php if (!empty($uu['is_verified']) && $uu['is_verified'] == 1): ?>
              <span class="ubadge-v">✔ ڤێریفاید</span>
              <a href="?unverify=<?= $uu['id'] ?>" class="btn-unverify">❌ لابردنی ڤێریفاید</a>
            <?php else: ?>
              <span
                style="background:rgba(255,255,255,.05);color:#555;border:1px solid rgba(255,255,255,.08);font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px">—
                ڤێریفایدنییە</span>
              <a href="?verify=<?= $uu['id'] ?>" class="btn-verify">✔ ڤێریفایدکردن</a>
            <?php endif; ?>
          <?php endif; ?>
          <span class="upc">📦 <?= $uu['pcount'] ?></span>
          <?php if (!$uu['is_admin']): ?>
            <button class="btn-del-u"
              onclick="doConfirmUser('?del_user=<?= $uu['id'] ?>','<?= htmlspecialchars($uu['FirstName'] . ' ' . $uu['LastName']) ?>',<?= $uu['pcount'] ?>)">🗑
              سڕینەوە</button>
          <?php endif; ?>
        </div>
      <?php endwhile; ?>
    <?php endif; ?>
  </div>

  <!-- Modal -->
  <div class="modal" id="cm">
    <div class="mbox">
      <div class="mbox-icon" id="cIcon">⚠️</div>
      <h3 id="cTitle"></h3>
      <p id="cDesc"></p>
      <div class="mbtns">
        <button class="mb-cancel"
          onclick="document.getElementById('cm').classList.remove('open')">پاشگەزبوونەوە</button>
        <a class="mb-del" id="cBtn" href="#">بەڵێ، بسڕەوە</a>
      </div>
    </div>
  </div>

  <script>
    function doConfirm(url, name) {
      document.getElementById('cIcon').textContent = '📦';
      document.getElementById('cTitle').textContent = 'سڕینەوەی بەرهەم';
      document.getElementById('cDesc').textContent = 'دڵنیایت لە سڕینەوەی ' + name + '؟';
      document.getElementById('cBtn').href = url;
      document.getElementById('cm').classList.add('open');
    }
    function doConfirmUser(url, name, pc) {
      document.getElementById('cIcon').textContent = '👤';
      document.getElementById('cTitle').textContent = 'سڕینەوەی ئەکاونت';
      document.getElementById('cDesc').textContent = 'دڵنیایت لە سڕینەوەی ئەکاونتی ' + name + '؟' + (pc > 0 ? ' (' + pc + ' بەرهەمیشی دەسڕێتەوە)' : '');
      document.getElementById('cBtn').href = url;
      document.getElementById('cm').classList.add('open');
    }
    document.getElementById('cm').addEventListener('click', function (e) { if (e.target === this) this.classList.remove('open'); });
  </script>
</body>

</html>
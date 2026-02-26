<?php
include 'connect.php';
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$uid = (int) $_SESSION['user_id'];
$u = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
$msg = '';

if (isset($_GET['delete'])) {
    $pid = (int) $_GET['delete'];
    $conn->query("DELETE FROM product_images WHERE product_id=$pid");
    if (isAdmin()) {
        $conn->query("DELETE FROM products WHERE id=$pid");
    } else {
        $conn->query("DELETE FROM products WHERE id=$pid AND added_by=$uid");
    }
    header("Location: profile.php");
    exit();
}

if (isset($_GET['del_img'])) {
    $iid = (int) $_GET['del_img'];
    $r2 = $conn->query("SELECT pi.image FROM product_images pi JOIN products p ON p.id=pi.product_id WHERE pi.id=$iid AND p.added_by=$uid");
    if ($r2 && $row2 = $r2->fetch_assoc()) {
        @unlink("uploads/" . $row2['image']);
        $conn->query("DELETE FROM product_images WHERE id=$iid");
    }
    header("Location: profile.php");
    exit();
}

if (isset($_POST['update'])) {
    $fn = $conn->real_escape_string($_POST['firstName']);
    $ln = $conn->real_escape_string($_POST['lastName']);
    $img = $u['profile_image'] ?? '';
    if (isset($_FILES['pimg']) && $_FILES['pimg']['error'] == 0) {
        $img = 'uploads/' . uniqid() . '_' . basename($_FILES['pimg']['name']);
        move_uploaded_file($_FILES['pimg']['tmp_name'], $img);
    }
    $sql = "UPDATE users SET FirstName='$fn',LastName='$ln',profile_image='$img'";
    if (!empty($_POST['pw']))
        $sql .= ",Password='" . md5($_POST['pw']) . "'";
    $conn->query("$sql WHERE id=$uid");
    $_SESSION['name'] = $fn;
    $u = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
    $msg = '✓ پرۆفایلەکەت نوێکرایەوە';
}

if (isset($_POST['edit_product'])) {
    $pid = (int) $_POST['pid'];
    $brand = $conn->real_escape_string($_POST['brand']);
    $pname = $conn->real_escape_string($_POST['pname']);
    $stor = $conn->real_escape_string($_POST['storage']);
    $col = $conn->real_escape_string($_POST['color']);
    $price = (float) $_POST['price'];
    $conn->query("UPDATE products SET brand='$brand',name='$pname',storage='$stor',color='$col',price='$price' WHERE id=$pid AND added_by=$uid");
    if (isset($_FILES['main_img']) && $_FILES['main_img']['error'] == 0) {
        $fn2 = uniqid() . '_' . basename($_FILES['main_img']['name']);
        move_uploaded_file($_FILES['main_img']['tmp_name'], "uploads/$fn2");
        $conn->query("UPDATE products SET image='$fn2' WHERE id=$pid AND added_by=$uid");
    }
    if (!empty($_FILES['extra_imgs']['name'][0])) {
        foreach ($_FILES['extra_imgs']['tmp_name'] as $k => $tmp) {
            if ($_FILES['extra_imgs']['error'][$k] == 0) {
                $fn3 = uniqid() . '_' . basename($_FILES['extra_imgs']['name'][$k]);
                move_uploaded_file($tmp, "uploads/$fn3");
                $conn->query("INSERT INTO product_images(product_id,image)VALUES($pid,'$fn3')");
            }
        }
    }
    $msg = '✓ بەرهەمەکە نوێکرایەوە';
}

$imgSrc = (!empty($u['profile_image']) && file_exists($u['profile_image'])) ? $u['profile_image'] : "https://ui-avatars.com/api/?name=" . urlencode($u['FirstName'] . ' ' . $u['LastName']) . "&size=120&background=6c63ff&color=fff&bold=true";
if (isAdmin()) {
    $products = $conn->query("SELECT p.*, CONCAT(u.FirstName,' ',u.LastName) AS uname FROM products p LEFT JOIN users u ON u.id=p.added_by ORDER BY p.id DESC");
} else {
    $products = $conn->query("SELECT *,NULL AS uname FROM products WHERE added_by=$uid ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>پڕۆفایل</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Noto Sans Arabic', sans-serif
        }

        body {
            background: #f0eff5;
            min-height: 100vh;
            padding: 30px 16px
        }

        .wrap {
            max-width: 500px;
            margin: 0 auto
        }

        .card {
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0, 0, 0, .08);
            margin-bottom: 16px
        }

        .hero {
            background: linear-gradient(135deg, #6c63ff, #3ecfff);
            padding: 28px 20px;
            text-align: center
        }

        .av {
            position: relative;
            display: inline-block;
            margin-bottom: 10px
        }

        .av img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255, 255, 255, .5);
            display: block
        }

        .av-btn {
            position: absolute;
            bottom: 2px;
            left: 2px;
            width: 28px;
            height: 28px;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            cursor: pointer;
            border: 2px solid #6c63ff
        }

        .av input {
            display: none
        }

        .hero-name {
            color: #fff;
            font-size: 1.2rem;
            font-weight: 700
        }

        .hero-email {
            color: rgba(255, 255, 255, .7);
            font-size: 13px;
            margin-top: 3px
        }

        .hbadge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(255, 255, 255, .2);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
            margin-top: 8px
        }

        .form-body {
            padding: 20px
        }

        .ok {
            background: #edfaf6;
            color: #00b894;
            padding: 10px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 14px;
            text-align: center
        }

        .row2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px
        }

        .f {
            margin-bottom: 12px
        }

        .f label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #999;
            letter-spacing: 1px;
            margin-bottom: 5px
        }

        .f input {
            width: 100%;
            padding: 10px 12px;
            background: #f5f5fa;
            border: 1.5px solid transparent;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            color: #111;
            outline: none;
            transition: .2s
        }

        .f input:focus {
            border-color: #6c63ff;
            background: #fff
        }

        .sep {
            text-align: center;
            color: #ccc;
            font-size: 11px;
            letter-spacing: 2px;
            margin: 14px 0;
            display: flex;
            align-items: center;
            gap: 8px
        }

        .sep::before,
        .sep::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #eee
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: #111;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s
        }

        .btn:hover {
            background: #6c63ff
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 12px;
            font-size: 13px;
            color: #999;
            text-decoration: none
        }

        .prod-head {
            padding: 14px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .prod-head b {
            font-size: 14px
        }

        .cnt {
            background: #f0eff5;
            padding: 2px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            color: #666
        }

        .prod-list {
            padding: 0 16px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px
        }

        .pi {
            background: #f5f5fa;
            border-radius: 12px;
            overflow: hidden
        }

        .pi-top {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px
        }

        .img-slider {
            position: relative;
            width: 72px;
            height: 72px;
            flex-shrink: 0
        }

        .img-slider img {
            width: 72px;
            height: 72px;
            object-fit: contain;
            border-radius: 8px;
            background: #e8e8f0;
            display: none;
            position: absolute;
            top: 0;
            left: 0
        }

        .img-slider img.active {
            display: block
        }

        .sl-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(108, 99, 255, .8);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2
        }

        .sl-nav.prev {
            left: 0
        }

        .sl-nav.next {
            right: 0
        }

        .sl-dots {
            display: flex;
            gap: 3px;
            justify-content: center;
            position: absolute;
            bottom: -12px;
            left: 0;
            right: 0
        }

        .sl-dots span {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #ccc;
            cursor: pointer;
            transition: .2s
        }

        .sl-dots span.on {
            background: #6c63ff
        }

        .pi-info {
            flex: 1;
            min-width: 0;
            padding-bottom: 4px
        }

        .pi-name {
            font-size: 13px;
            font-weight: 700;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap
        }

        .pi-meta {
            font-size: 11px;
            color: #999;
            margin-top: 3px
        }

        .pi-price {
            font-size: 14px;
            font-weight: 700;
            color: #00b894;
            white-space: nowrap;
            align-self: flex-start
        }

        .pi-actions {
            display: flex;
            gap: 6px;
            padding: 0 10px 10px
        }

        .btn-edit {
            flex: 1;
            padding: 8px;
            background: #6c63ff;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s
        }

        .btn-edit:hover {
            background: #5a52e0
        }

        .btn-del {
            padding: 8px 14px;
            background: #fff0f3;
            color: #ff6584;
            border: 1px solid #ffccd5;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s
        }

        .btn-del:hover {
            background: #ff6584;
            color: #fff
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .55);
            z-index: 999;
            align-items: center;
            justify-content: center;
            padding: 16px
        }

        .modal.open {
            display: flex
        }

        .mbox {
            background: #fff;
            border-radius: 20px;
            padding: 20px;
            width: 100%;
            max-width: 420px;
            max-height: 90vh;
            overflow-y: auto
        }

        .mtitle {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .mclose {
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            color: #999;
            line-height: 1
        }

        .mf {
            margin-bottom: 10px
        }

        .mf label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #999;
            margin-bottom: 4px
        }

        .mf input {
            width: 100%;
            padding: 9px 12px;
            background: #f5f5fa;
            border: 1.5px solid transparent;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            color: #111;
            outline: none;
            transition: .2s
        }

        .mf input:focus {
            border-color: #6c63ff;
            background: #fff
        }

        .mrow {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px
        }

        .cur-imgs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px
        }

        .cimg {
            position: relative;
            width: 60px;
            height: 60px
        }

        .cimg img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #eee
        }

        .cimg a {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff6584;
            color: #fff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-weight: 700;
            line-height: 1
        }

        .empty-msg {
            text-align: center;
            padding: 30px;
            color: #aaa;
            font-size: 13px
        }
    </style>
</head>

<body>
    <div class="wrap">
        <div class="card">
            <div class="hero">
                <div class="av">
                    <label for="imgInput">
                        <img src="<?= $imgSrc ?>" id="avImg" alt="">
                        <div class="av-btn">📷</div>
                    </label>
                </div>
                <div class="hero-name"><?= htmlspecialchars($u['FirstName'] . ' ' . $u['LastName']) ?></div>
                <div class="hero-email"><?= htmlspecialchars($u['Email']) ?></div>
                <?php if (isAdmin()): ?>
                    <div class="hbadge">🛡 ئەدمین</div><?php endif ?>
            </div>

            <div class="form-body">
                <?php if ($msg): ?>
                    <div class="ok"><?= $msg ?></div><?php endif ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" id="imgInput" name="pimg" accept="image/*" onchange="prevAv(this)">
                    <div class="row2">
                        <div class="f"><label>ناوی یەکەم</label><input type="text" name="firstName"
                                value="<?= htmlspecialchars($u['FirstName']) ?>" required></div>
                        <div class="f"><label>ناوی کۆتا</label><input type="text" name="lastName"
                                value="<?= htmlspecialchars($u['LastName']) ?>" required></div>
                    </div>
                    <div class="sep">پاسوۆرد</div>
                    <div class="f"><label>پاسوۆردی نوێ (ئیختیاری)</label><input type="password" name="pw"
                            placeholder="بەتاڵ بهێڵە ئەگەر نەتەوێت بگۆڕیت"></div>
                    <button type="submit" name="update" class="btn">نوێکردنەوە</button>
                </form>
                <a href="mobile.php" class="back">← گەڕانەوە بۆ فرۆشگا</a>
                <?php if (isAdmin()): ?><a href="admin.php" class="back" style="color:#6c63ff;margin-top:6px">🛡 پانێلی
                        ئەدمین</a><?php endif; ?>
            </div>

            <div class="prod-head">
                <b>📦 <?= isAdmin() ? 'هەموو بەرهەمەکان' : 'بەرهەمەکانم' ?></b>
                <span class="cnt"><?= $products ? $products->num_rows : 0 ?></span>
            </div>
            <div class="prod-list">
                <?php if ($products && $products->num_rows > 0):
                    while ($p = $products->fetch_assoc()):
                        $pid = (int) $p['id'];
                        $mainSrc = (!empty($p['image']) && file_exists('uploads/' . $p['image'])) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/72/eeeeee/6c63ff?text=📱';
                        $extras = $conn->query("SELECT * FROM product_images WHERE product_id=$pid");
                        $allImgs = [['src' => $mainSrc, 'id' => 0]];
                        if ($extras)
                            while ($ex = $extras->fetch_assoc())
                                if (file_exists('uploads/' . $ex['image']))
                                    $allImgs[] = ['src' => 'uploads/' . $ex['image'], 'id' => $ex['id']];
                        ?>
                        <div class="pi">
                            <div class="pi-top">
                                <div class="img-slider" id="sl<?= $pid ?>">
                                    <?php foreach ($allImgs as $idx => $im): ?>
                                        <img src="<?= $im['src'] ?>" class="<?= $idx == 0 ? 'active' : '' ?>">
                                    <?php endforeach; ?>
                                    <?php if (count($allImgs) > 1): ?>
                                        <button type="button" class="sl-nav prev" onclick="slide(<?= $pid ?>,-1)">‹</button>
                                        <button type="button" class="sl-nav next" onclick="slide(<?= $pid ?>,1)">›</button>
                                    <?php endif; ?>
                                </div>
                                <div class="pi-info">
                                    <div class="pi-name"><?= htmlspecialchars($p['brand'] . ' ' . $p['name']) ?></div>
                                    <div class="pi-meta"><?= htmlspecialchars($p['storage']) ?> ·
                                        <?= htmlspecialchars($p['color']) ?></div>
                                    <div class="pi-meta" style="color:#6c63ff;font-weight:700;margin-top:4px">🖼
                                        <?= count($allImgs) ?> وێنە</div>
                                    <?php if (isAdmin() && !empty($p['uname'])): ?>
                                        <div class="pi-meta" style="color:#ff9f43;margin-top:3px">👤
                                            <?= htmlspecialchars($p['uname']) ?></div><?php endif; ?>
                                </div>
                                <div class="pi-price">$<?= number_format($p['price'], 2) ?></div>
                            </div>
                            <div class="pi-actions">
                                <button class="btn-edit"
                                    onclick='openEdit(<?= json_encode(["id" => $p["id"], "brand" => $p["brand"], "name" => $p["name"], "storage" => $p["storage"], "color" => $p["color"], "price" => $p["price"]]) ?>, <?= $pid ?>)'>✏️
                                    دەستکاری</button>
                                <button class="btn-del"
                                    onclick="if(confirm('دڵنیایت لە سڕینەوەی ئەم بەرهەمە؟'))location.href='profile.php?delete=<?= $pid ?>'">🗑
                                    سڕینەوە</button>
                            </div>
                            <!-- وێنەی ئێستا بۆ modal — شاراوە -->
                            <div id="curImgs<?= $pid ?>" style="display:none">
                                <?php
                                $extras2 = $conn->query("SELECT * FROM product_images WHERE product_id=$pid");
                                if ($extras2 && $extras2->num_rows > 0): ?>
                                    <div class="cur-imgs">
                                        <?php while ($ex2 = $extras2->fetch_assoc()):
                                            if (!file_exists('uploads/' . $ex2['image']))
                                                continue; ?>
                                            <div class="cimg">
                                                <img src="uploads/<?= htmlspecialchars($ex2['image']) ?>">
                                                <a href="profile.php?del_img=<?= $ex2['id'] ?>"
                                                    onclick="return confirm('وێنەکە بسڕێتەوە؟')">×</a>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; else: ?>
                    <div class="empty-msg">📭 هیچ بەرهەمێکت زیاد نەکردووە</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal دەستکاری -->
    <div class="modal" id="editModal">
        <div class="mbox">
            <div class="mtitle"><span>✏️ دەستکاریکردنی بەرهەم</span><button class="mclose"
                    onclick="closeEdit()">×</button></div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="pid" id="epid">
                <div class="mrow">
                    <div class="mf"><label>براند</label><input type="text" name="brand" id="ebrand" required></div>
                    <div class="mf"><label>ناو</label><input type="text" name="pname" id="ename" required></div>
                </div>
                <div class="mrow">
                    <div class="mf"><label>مێموری</label><input type="text" name="storage" id="estorage" required></div>
                    <div class="mf"><label>ڕەنگ</label><input type="text" name="color" id="ecolor" required></div>
                </div>
                <div class="mf"><label>نرخ ($)</label><input type="number" name="price" id="eprice" step="0.01"
                        required></div>
                <div class="mf"><label>🖼 وێنەی سەرەکی گۆڕین (ئیختیاری)</label><input type="file" name="main_img"
                        accept="image/*"></div>
                <div class="mf">
                    <label>➕ وێنەی زیاتر زیادبکە</label>
                    <input type="file" name="extra_imgs[]" accept="image/*" multiple>
                </div>
                <div id="modalCurImgs" style="margin-top:8px"></div>
                <button type="submit" name="edit_product" class="btn" style="margin-top:12px">✓ پاشەکەوتکردن</button>
            </form>
        </div>
    </div>

    <script>
        function prevAv(i) { if (!i.files[0]) return; const r = new FileReader(); r.onload = e => document.getElementById('avImg').src = e.target.result; r.readAsDataURL(i.files[0]); }
        const si = {};
        function slide(pid, d) {
            const sl = document.getElementById('sl' + pid), imgs = sl.querySelectorAll('img');
            if (!si[pid]) si[pid] = 0;
            imgs[si[pid]].classList.remove('active');
            si[pid] = (si[pid] + d + imgs.length) % imgs.length;
            imgs[si[pid]].classList.add('active');
        }
        function openEdit(p, pid) {
            document.getElementById('epid').value = p.id;
            document.getElementById('ebrand').value = p.brand;
            document.getElementById('ename').value = p.name;
            document.getElementById('estorage').value = p.storage;
            document.getElementById('ecolor').value = p.color;
            document.getElementById('eprice').value = p.price;
            const el = document.getElementById('curImgs' + pid);
            document.getElementById('modalCurImgs').innerHTML = el ? el.innerHTML : '';
            document.getElementById('editModal').classList.add('open');
        }
        function closeEdit() { document.getElementById('editModal').classList.remove('open'); }
        document.getElementById('editModal').addEventListener('click', function (e) { if (e.target === this) closeEdit(); });
    </script>
</body>

</html>
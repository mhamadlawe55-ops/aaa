<?php
include 'connect.php';
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$uid = (int) $_SESSION['user_id'];
$done = false;

if (isset($_POST['submit'])) {
    $brand = $conn->real_escape_string($_POST['brand']);
    $name = $conn->real_escape_string($_POST['name']);
    $storage = $conn->real_escape_string($_POST['storage']);
    $color = $conn->real_escape_string($_POST['color']);
    $price = (float) $_POST['price'];
    // وێنەی سەرەکی (یەکەم وێنە)
    $img = '';
    $uploadedImages = [];

    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['error'] as $key => $error) {
            if ($error == 0) {
                $filename = uniqid() . '_' . basename($_FILES['images']['name'][$key]);
                if (move_uploaded_file($_FILES['images']['tmp_name'][$key], "uploads/$filename")) {
                    $uploadedImages[] = $filename;
                    if (empty($img))
                        $img = $filename; // یەکەم وێنە = وێنەی سەرەکی
                }
            }
        }
    }

    // status = pending — چاوەڕوانی ئەکسێپتی ئەدمین
    $conn->query("INSERT INTO products (brand,name,storage,color,price,image,added_by,status)
                  VALUES ('$brand','$name','$storage','$color','$price','$img',$uid,'pending')");
    $pid = $conn->insert_id;

    // پاراستنی هەموو وێنەکان لە product_images
    if ($pid && !empty($uploadedImages)) {
        foreach ($uploadedImages as $imgFile) {
            $imgEsc = $conn->real_escape_string($imgFile);
            $conn->query("INSERT INTO product_images (product_id, image) VALUES ($pid, '$imgEsc')");
        }
    }

    $done = true;
}
?>
<!DOCTYPE html>
<html lang="ku" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>زیادکردنی بەرهەم</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px
        }

        .card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, .08);
            overflow: hidden;
            width: 100%;
            max-width: 420px
        }

        .head {
            background: linear-gradient(135deg, #6c63ff, #3ecfff);
            padding: 24px 20px;
            text-align: center;
            color: #fff
        }

        .head h2 {
            font-size: 1.2rem;
            font-weight: 700
        }

        .head p {
            font-size: 12px;
            opacity: .8;
            margin-top: 4px
        }

        .body {
            padding: 24px 20px
        }

        .who {
            background: #f0eeff;
            border-radius: 9px;
            padding: 10px 12px;
            font-size: 13px;
            color: #6c63ff;
            margin-bottom: 16px;
            text-align: center;
            font-weight: 700
        }

        label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #999;
            letter-spacing: 1px;
            margin-bottom: 5px
        }

        input {
            width: 100%;
            padding: 10px 12px;
            background: #f5f5fa;
            border: 1.5px solid transparent;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            color: #111;
            outline: none;
            transition: .2s;
            margin-bottom: 12px
        }

        input:focus {
            border-color: #6c63ff;
            background: #fff
        }

        input[type=file] {
            padding: 8px 12px;
            color: #666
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

        /* پەیامی سەرکەوتن */
        .success {
            text-align: center;
            padding: 30px 20px
        }

        .success-icon {
            font-size: 4rem;
            margin-bottom: 16px
        }

        .success h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #111;
            margin-bottom: 8px
        }

        .success p {
            font-size: 13px;
            color: #888;
            line-height: 1.7;
            margin-bottom: 20px
        }

        .pending-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff8e1;
            color: #f39c12;
            border: 1px solid #f0c040;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 20px;
            margin-bottom: 20px
        }

        .s-btns {
            display: flex;
            flex-direction: column;
            gap: 8px
        }

        .s-btn {
            padding: 11px;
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

        .s-btn.primary {
            background: #6c63ff;
            color: #fff
        }

        .s-btn.secondary {
            background: #f5f5fa;
            color: #666
        }
    </style>
</head>

<body>
    <div class="card">
        <?php if ($done): ?>
            <!-- پەیامی سەرکەوتن -->
            <div class="head">
                <h2>✅ زیادکرا!</h2>
            </div>
            <div class="body">
                <div class="success">
                    <div class="success-icon">⏳</div>
                    <div class="pending-badge">🔔 چاوەڕوانی ئەکسێپت</div>
                    <h3>بەرهەمەکەت نێردرا بۆ ئەدمین</h3>
                    <p>بەرهەمەکەت تۆمارکرا و ئێستا چاوەڕوانی پەسەندکردنی ئەدمینە. دوای ئەکسێپت لە فرۆشگادا دەردەکەوێت.</p>
                    <div class="s-btns">
                        <a href="add_product.php" class="s-btn primary">➕ بەرهەمێکی تر زیاد بکە</a>
                        <a href="mobile.php" class="s-btn secondary">← گەڕانەوە بۆ فرۆشگا</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="head">
                <h2>➕ زیادکردنی بەرهەم</h2>
                <p>دوای زیادکردن ئەدمین پەسەند دەکات</p>
            </div>
            <div class="body">
                <div class="who">👤 زیادکەر: <b><?= htmlspecialchars($_SESSION['name'] ?? 'نەزانراو') ?></b></div>
                <form method="POST" enctype="multipart/form-data">
                    <label>براند</label>
                    <input type="text" name="brand" placeholder="نموونە: Apple" required>
                    <label>ناو</label>
                    <input type="text" name="name" placeholder="نموونە: iPhone 15" required>
                    <label>مێموری</label>
                    <input type="text" name="storage" placeholder="نموونە: 128GB" required>
                    <label>ڕەنگ</label>
                    <input type="text" name="color" placeholder="نموونە: سپی" required>
                    <label>نرخ ($)</label>
                    <input type="number" name="price" placeholder="0.00" step="0.01" required>
                    <label>وێنەکان (دەتوانی چەندین وێنە هەڵبژێریت)</label>
                    <input type="file" name="images[]" accept="image/*" required multiple onchange="previewImgs(this)">
                    <div id="imgPreview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px"></div>
                    <button type="submit" name="submit" class="btn">📤 نێردن بۆ ئەدمین</button>
                </form>
                <a href="mobile.php" class="back">← گەڕانەوە</a>
            </div>
        <?php endif; ?>
    </div>
    <script>
        function previewImgs(input) {
            const preview = document.getElementById('imgPreview');
            preview.innerHTML = '';
            Array.from(input.files).forEach((file, i) => {
                const reader = new FileReader();
                reader.onload = e => {
                    const div = document.createElement('div');
                    div.style.cssText = 'position:relative;width:70px;height:70px;border-radius:8px;overflow:hidden;border:1.5px solid #6c63ff';
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.cssText = 'width:100%;height:100%;object-fit:cover';
                    if (i === 0) {
                        const badge = document.createElement('span');
                        badge.textContent = '⭐';
                        badge.title = 'وێنەی سەرەکی';
                        badge.style.cssText = 'position:absolute;bottom:2px;right:2px;background:#6c63ff;color:#fff;font-size:9px;padding:1px 4px;border-radius:3px';
                        div.appendChild(badge);
                    }
                    div.appendChild(img);
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        }
    </script>
</body>

</html>
<?php
include 'connect.php';
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}
if (!isset($_SESSION['cart']))
    $_SESSION['cart'] = [];
if (!isset($_SESSION['lang']))
    $_SESSION['lang'] = 'ku';

if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    header("Location: cart.php");
    exit();
}
if (isset($_GET['remove'])) {
    $k = array_search((int) $_GET['remove'], $_SESSION['cart']);
    if ($k !== false) {
        unset($_SESSION['cart'][$k]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header("Location: cart.php");
    exit();
}
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}

$lang = $_SESSION['lang'];
$isKu = ($lang == 'ku');
$tr = [
    'ku' => [
        'title' => 'سەبەتەی من',
        'empty' => 'سەبەتەکەت بەتاڵە',
        'continue' => 'بەردەوامی کڕین',
        'total' => 'کۆی گشتی',
        'clear' => 'سڕینەوەی هەموو',
        'remove' => 'سڕینەوە',
        'checkout' => 'پارەدان',
        'home' => 'سەرەکی',
        'items' => 'بەرهەم',
        'pay_fib' => 'پارەدان بە FIB',
        'pay_place' => 'پارەدان بە شوێن',
        'address' => 'ئادرەسی تۆ',
        'order' => 'ناردنی داواکاری',
        'success' => 'داواکارییەکەت نێردرا!',
        'fib_hint' => 'ئاپی FIB کەرەکەت بکەرەوە و QR بکەوێنە',
        'payment' => 'ڕێگای پارەدان'
    ],
    'en' => [
        'title' => 'My Cart',
        'empty' => 'Your cart is empty',
        'continue' => 'Continue Shopping',
        'total' => 'Total',
        'clear' => 'Clear All',
        'remove' => 'Remove',
        'checkout' => 'Checkout',
        'home' => 'Home',
        'items' => 'items',
        'pay_fib' => 'Pay with FIB',
        'pay_place' => 'Pay at Location',
        'address' => 'Your Address',
        'order' => 'Place Order',
        'success' => 'Order placed successfully!',
        'fib_hint' => 'Open FIB app and scan the QR code',
        'payment' => 'Payment Method'
    ]
];
$t = $tr[$lang];

$products = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_map('intval', $_SESSION['cart']));
    $r = $conn->query("SELECT * FROM products WHERE id IN ($ids)");
    if ($r)
        while ($row = $r->fetch_assoc()) {
            $products[] = $row;
            $total += $row['price'];
        }
}
$cart_count = count($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $isKu ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $t['title'] ?> — MobileShop</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
:root{--bg:#0a0c10;--s:#13161d;--s2:#1a1e28;--bd:#22293a;--ac:#00e5a0;--ac2:#00b8ff;--danger:#ff4d6d;--text:#e8eaf0;--muted:#6b7280}
body{background:var(--bg);color:var(--text);min-height:100vh}
nav{position:sticky;top:0;z-index:100;background:rgba(10,12,16,.9);backdrop-filter:blur(20px);
    border-bottom:1px solid var(--bd);padding:12px 24px;display:flex;align-items:center;justify-content:space-between}
.brand{font-size:1.2rem;font-weight:700;color:var(--text);text-decoration:none;display:flex;align-items:center;gap:8px}
.brand-dot{width:8px;height:8px;border-radius:50%;background:var(--ac);box-shadow:0 0 10px var(--ac)}
.nav-r{display:flex;align-items:center;gap:10px}
.nb{background:var(--s2);border:1px solid var(--bd);color:var(--text);padding:7px 14px;border-radius:20px;
    text-decoration:none;font-size:13px;font-weight:600;transition:.2s;display:flex;align-items:center;gap:6px}
.nb:hover{border-color:var(--ac);color:var(--ac)}
main{max-width:1200px;margin:0 auto;padding:40px 24px}
.ph{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:32px}
.ph h1{font-size:1.8rem;font-weight:700;display:flex;align-items:center;gap:10px}
.ph .ring{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--ac),var(--ac2));
           display:flex;align-items:center;justify-content:center;color:#000;font-size:.9rem}
.btn-clear{background:transparent;border:1px solid var(--danger);color:var(--danger);padding:7px 16px;
           border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;
           display:flex;align-items:center;gap:6px;transition:.2s}
.btn-clear:hover{background:var(--danger);color:#fff}
.grid{display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start}
@media(max-width:900px){.grid{grid-template-columns:1fr}}
.list{display:flex;flex-direction:column;gap:12px}
.pcard{background:var(--s);border:1px solid var(--bd);border-radius:14px;padding:16px;
       display:flex;align-items:center;gap:16px;transition:.2s}
.pcard:hover{border-color:rgba(0,229,160,.3);transform:translateY(-1px)}
.pimg{width:70px;height:70px;min-width:70px;background:var(--s2);border-radius:10px;overflow:hidden;
      display:flex;align-items:center;justify-content:center}
.pimg img{width:100%;height:100%;object-fit:contain;padding:5px}
.pinfo{flex:1;min-width:0}
.pname{font-weight:600;font-size:.95rem;margin-bottom:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pmeta{display:flex;flex-wrap:wrap;gap:6px}
.pill{background:var(--s2);border:1px solid var(--bd);padding:2px 9px;border-radius:20px;font-size:11px;color:var(--muted)}
.pprice{font-size:1.1rem;font-weight:700;color:var(--ac);white-space:nowrap}
.btn-rm{background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.1rem;padding:6px;border-radius:8px;transition:.2s;text-decoration:none}
.btn-rm:hover{color:var(--danger);background:rgba(255,77,109,.1)}
.summary{background:var(--s);border:1px solid var(--bd);border-radius:18px;padding:24px;position:sticky;top:80px}
.sum-title{font-size:1rem;font-weight:700;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--bd)}
.sum-row{display:flex;justify-content:space-between;margin-bottom:10px;font-size:.88rem;color:var(--muted)}
.sum-total{display:flex;justify-content:space-between;font-size:1.3rem;font-weight:700;padding-top:14px;border-top:1px solid var(--bd);margin-top:6px}
.sum-total .amt{color:var(--ac)}
.pay-label{font-size:.75rem;font-weight:700;color:var(--muted);letter-spacing:.08em;text-transform:uppercase;margin:20px 0 10px}
.pay-btns{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px}
.pb{border:1px solid var(--bd);background:var(--s2);color:var(--text);border-radius:10px;padding:12px 8px;
    cursor:pointer;font-size:.78rem;font-weight:600;transition:.2s;display:flex;flex-direction:column;align-items:center;gap:6px}
.pb i{font-size:1.2rem}
.pb:hover,.pb.active{border-color:var(--ac);color:var(--ac);background:rgba(0,229,160,.07)}
.pb.active{box-shadow:0 0 0 2px rgba(0,229,160,.2)}
.panel{display:none;animation:fi .3s ease}
.panel.show{display:block}
@keyframes fi{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}
.qr-wrap{background:#fff;border-radius:12px;padding:14px;display:flex;justify-content:center;margin-bottom:10px}
.qr-wrap img{width:120px;height:120px}
.fib-logo{background:linear-gradient(135deg,#009a4e,#00c861);color:#fff;border-radius:8px;padding:8px 16px;font-weight:700;font-size:1.1rem;letter-spacing:2px;text-align:center;margin-bottom:12px}
.hint{font-size:.78rem;color:var(--muted);text-align:center;line-height:1.5}
.pf-form label{display:block;font-size:.75rem;color:var(--muted);margin-bottom:6px}
.pf-form textarea{width:100%;background:var(--s2);border:1px solid var(--bd);color:var(--text);border-radius:9px;padding:10px;font-family:inherit;font-size:.85rem;resize:vertical;min-height:70px;outline:none;transition:.2s}
.pf-form textarea:focus{border-color:var(--ac)}
.btn-order{width:100%;padding:14px;border:none;border-radius:11px;font-size:.95rem;font-weight:700;cursor:pointer;margin-top:14px;transition:.2s;display:flex;align-items:center;justify-content:center;gap:8px}
.bo-fib{background:linear-gradient(135deg,#009a4e,#00c861);color:#fff}
.bo-place{background:linear-gradient(135deg,var(--ac2),#0090e7);color:#fff}
.btn-order:hover{opacity:.88;transform:translateY(-1px)}
.btn-cont{display:flex;align-items:center;gap:6px;color:var(--muted);text-decoration:none;font-size:.85rem;margin-top:14px;justify-content:center;transition:.2s}
.btn-cont:hover{color:var(--ac)}
.empty{text-align:center;padding:80px 20px}
.empty-icon{width:80px;height:80px;border-radius:50%;background:var(--s);border:1px solid var(--bd);
             display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2rem;color:var(--muted)}
.empty h2{font-size:1.4rem;margin-bottom:8px}
.empty p{color:var(--muted);margin-bottom:24px}
.btn-shop{background:linear-gradient(135deg,var(--ac),var(--ac2));color:#000;padding:13px 28px;border-radius:11px;text-decoration:none;font-weight:700;display:inline-flex;align-items:center;gap:7px}
#toast{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--s);border:1px solid var(--ac);color:var(--ac);padding:13px 24px;border-radius:11px;font-weight:600;font-size:.9rem;transition:.4s;z-index:999;opacity:0;display:flex;align-items:center;gap:8px;white-space:nowrap}
#toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
</style>
</head>
<body>
<nav>
  <a href="mobile.php" class="brand"><span class="brand-dot"></span> MobileShop</a>
  <div class="nav-r">
    <a href="mobile.php" class="nb"><i class="fas fa-home"></i> <?= $t['home'] ?></a>
    <a href="?lang=<?= $isKu ? 'en' : 'ku' ?>" class="nb"><?= $isKu ? 'EN' : 'کو' ?></a>
  </div>
</nav>
<main>
<?php if (empty($products)): ?>
      <div class="empty">
        <div class="empty-icon"><i class="fas fa-shopping-cart"></i></div>
        <h2><?= $t['empty'] ?></h2>
        <p><?= $isKu ? 'هێشتا هیچ بەرهەمێکت زیاد نەکردووە' : 'You haven\'t added any products yet' ?></p>
        <a href="mobile.php" class="btn-shop"><i class="fas fa-store"></i> <?= $t['continue'] ?></a>
      </div>
<?php else: ?>
      <div class="ph">
        <div>
          <h1><span class="ring"><i class="fas fa-shopping-cart"></i></span><?= $t['title'] ?></h1>
          <p style="color:var(--muted);font-size:.9rem;margin-top:5px"><?= $cart_count . ' ' . $t['items'] ?></p>
        </div>
        <a href="?clear=1" class="btn-clear" onclick="return confirm('<?= $isKu ? 'دڵنیایت؟' : 'Are you sure?' ?>')"><i class="fas fa-trash-alt"></i> <?= $t['clear'] ?></a>
      </div>
      <div class="grid">
        <div class="list">
          <?php foreach ($products as $i => $p):
              $img = "uploads/" . $p['image'];
              if (!file_exists($img) || empty($p['image']))
                  $img = "https://via.placeholder.com/80?text=" . urlencode($p['brand']); ?>
              <div class="pcard" style="animation:fi .4s <?= $i * .07 ?>s both">
                <div class="pimg"><img src="<?= $img ?>" alt=""></div>
                <div class="pinfo">
                  <div class="pname"><?= htmlspecialchars($p['name']) ?></div>
                  <div class="pmeta">
                    <span class="pill"><i class="fas fa-tag"></i> <?= htmlspecialchars($p['brand']) ?></span>
                    <span class="pill"><i class="fas fa-hdd"></i> <?= htmlspecialchars($p['storage']) ?></span>
                    <span class="pill"><?= htmlspecialchars($p['color']) ?></span>
                  </div>
                </div>
                <div class="pprice">$<?= number_format($p['price'], 2) ?></div>
                <a href="?remove=<?= $p['id'] ?>" class="btn-rm" onclick="return confirm('<?= $isKu ? 'دڵنیایت؟' : 'Sure?' ?>')"><i class="fas fa-times"></i></a>
              </div>
          <?php endforeach ?>
        </div>
        <div class="summary">
          <div class="sum-title"><i class="fas fa-receipt" style="color:var(--ac);margin-<?= $isKu ? 'left' : 'right' ?>:8px"></i><?= $t['total'] ?></div>
          <?php foreach ($products as $p): ?>
              <div class="sum-row"><span><?= htmlspecialchars($p['name']) ?></span><span>$<?= number_format($p['price'], 2) ?></span></div>
          <?php endforeach ?>
          <div class="sum-total"><span><?= $t['total'] ?></span><span class="amt">$<?= number_format($total, 2) ?></span></div>
          <p class="pay-label"><?= $t['payment'] ?></p>
          <div class="pay-btns">
            <button class="pb" id="bFib" onclick="selPay('fib')"><i class="fas fa-mobile-alt"></i> FIB</button>
            <button class="pb" id="bPlace" onclick="selPay('place')"><i class="fas fa-map-marker-alt"></i> <?= $isKu ? 'شوێن' : 'Location' ?></button>
          </div>
          <div class="panel" id="pFib">
            <div class="fib-logo">FIB</div>
            <div class="qr-wrap"><img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=fib://pay?amount=<?= $total ?>&merchant=mobileshop" alt="QR"></div>
            <p class="hint"><?= $t['fib_hint'] ?></p>
            <button class="btn-order bo-fib" onclick="placeOrder()"><i class="fas fa-check-circle"></i> <?= $t['pay_fib'] ?> — $<?= number_format($total, 2) ?></button>
          </div>
          <div class="panel" id="pPlace">
            <div class="pf-form">
              <label><?= $t['address'] ?></label>
              <textarea id="addr" placeholder="<?= $isKu ? 'ناوچە، شەقام، ژمارەی خانوو...' : 'Area, street, house number...' ?>"></textarea>
            </div>
            <button class="btn-order bo-place" onclick="placeOrder()"><i class="fas fa-paper-plane"></i> <?= $t['order'] ?> — $<?= number_format($total, 2) ?></button>
          </div>
          <a href="mobile.php" class="btn-cont"><i class="fas fa-arrow-<?= $isKu ? 'right' : 'left' ?>"></i> <?= $t['continue'] ?></a>
        </div>
      </div>
<?php endif ?>
</main>
<div id="toast"><i class="fas fa-check-circle"></i> <?= $t['success'] ?></div>
<script>
function selPay(t){
  document.getElementById('pFib').classList.remove('show'); document.getElementById('pPlace').classList.remove('show');
  document.getElementById('bFib').classList.remove('active'); document.getElementById('bPlace').classList.remove('active');
  if(t==='fib'){document.getElementById('pFib').classList.add('show');document.getElementById('bFib').classList.add('active');}
  else{document.getElementById('pPlace').classList.add('show');document.getElementById('bPlace').classList.add('active');}
}
function placeOrder(){const t=document.getElementById('toast');t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3500);}
</script>
</body>
</html>
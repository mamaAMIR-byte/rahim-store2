<?php
// متجر رحيم للمجوهرات والعطور — ملف واحد: ارفعه إلى استضافة PHP وافتحه.
const SHOP_A = 'رحيم', SHOP_B = 'للمجوهرات والعطور';
// الإعدادات (رقم الهاتف، فيسبوك، إنستغرام، قاعدة البيانات) في ملف config.php بجانب هذا الملف
if (is_file(__DIR__ . '/config.php')) require __DIR__ . '/config.php';
defined('CONTACT_PHONE') || define('CONTACT_PHONE', '0674429011');
defined('FB_URL') || define('FB_URL', 'https://www.facebook.com/search/top?q=%D8%B1%D8%AD%D9%8A%D9%85%20%D9%84%D9%84%D9%85%D8%AC%D9%88%D9%87%D8%B1%D8%A7%D8%AA%20%D9%88%D8%A7%D9%84%D8%B9%D8%B7%D9%88%D8%B1');
defined('IG_URL') || define('IG_URL', 'https://www.instagram.com/explore/search/keyword/?q=%D8%B1%D8%AD%D9%8A%D9%85%20%D9%84%D9%84%D9%85%D8%AC%D9%88%D9%87%D8%B1%D8%A7%D8%AA%20%D9%88%D8%A7%D9%84%D8%B9%D8%B7%D9%88%D8%B1');
session_start();
$CATS = ['ذهب' => 'fa-coins', 'فضة' => 'fa-gem', 'بلاكيور' => 'fa-ring', 'عطور' => 'fa-spray-can-sparkles'];
$DESC = ['ذهب' => 'خواتم وأطقم وسلاسل ذهبية بعيار مضمون وتصاميم راقية.', 'فضة' => 'خواتم وأساور وسلاسل فضة 925 بتصاميم عصرية وتقليدية.', 'بلاكيور' => 'طلاء ذهبي عالي الجودة يدوم طويلا ولا يتغير لونه.', 'عطور' => 'عطور مركزة ومسك وعود بثبات عال يأسر الحواس.'];
$W = ['أدرار','الشلف','الأغواط','أم البواقي','باتنة','بجاية','بسكرة','بشار','البليدة','البويرة','تمنراست','تبسة','تلمسان','تيارت','تيزي وزو','الجزائر','الجلفة','جيجل','سطيف','سعيدة','سكيكدة','سيدي بلعباس','عنابة','قالمة','قسنطينة','المدية','مستغانم','المسيلة','معسكر','ورقلة','وهران','البيض','إليزي','برج بوعريريج','بومرداس','الطارف','تندوف','تيسمسيلت','الوادي','خنشلة','سوق أهراس','تيبازة','ميلة','عين الدفلى','النعامة','عين تيموشنت','غرداية','غليزان','تيميمون','برج باجي مختار','أولاد جلال','بني عباس','عين صالح','عين قزام','تقرت','جانت','المغير','المنيعة'];

if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0755);
if (!file_exists(__DIR__ . '/.htaccess')) file_put_contents(__DIR__ . '/.htaccess', "<FilesMatch \"\\.(db|sqlite)$\">\nRequire all denied\n</FilesMatch>\n");
// قاعدة البيانات: SQLite تلقائيا. إذا ملأت بيانات MySQL في config.php تُستعمل MySQL بدلها.
foreach (['MYSQL_HOST', 'MYSQL_NAME', 'MYSQL_USER', 'MYSQL_PASS'] as $k) defined($k) || define($k, '');
if (MYSQL_HOST !== '') {
    $db = new PDO('mysql:host=' . MYSQL_HOST . ';dbname=' . MYSQL_NAME . ';charset=utf8mb4', MYSQL_USER, MYSQL_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("CREATE TABLE IF NOT EXISTS admins(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(100) UNIQUE,pass VARCHAR(255),phone VARCHAR(30)) CHARACTER SET utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS products(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(255),cat VARCHAR(50),price INT,descr TEXT,img VARCHAR(500),avail TINYINT DEFAULT 1) CHARACTER SET utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS orders(id INT AUTO_INCREMENT PRIMARY KEY,pid INT,pname VARCHAR(255),qty INT,cname VARCHAR(255),phone VARCHAR(30),wilaya VARCHAR(100),commune VARCHAR(150),delivery VARCHAR(50),status VARCHAR(50) DEFAULT 'جديد',created VARCHAR(20)) CHARACTER SET utf8mb4");
} else {
    $db = new PDO('sqlite:' . __DIR__ . '/data.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("CREATE TABLE IF NOT EXISTS admins(id INTEGER PRIMARY KEY,username TEXT UNIQUE,pass TEXT,phone TEXT);
CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY,name TEXT,cat TEXT,price INTEGER,descr TEXT,img TEXT,avail INTEGER DEFAULT 1);
CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY,pid INTEGER,pname TEXT,qty INTEGER,cname TEXT,phone TEXT,wilaya TEXT,commune TEXT,delivery TEXT,status TEXT DEFAULT 'جديد',created TEXT);");
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function q($sql, $a = []) { global $db; $s = $db->prepare($sql); $s->execute($a); return $s; }
function intl($p) { $p = preg_replace('/\D/', '', $p); if (substr($p, 0, 2) === '00') $p = substr($p, 2); if (substr($p, 0, 1) === '0') $p = '213' . substr($p, 1); return $p; }
function okphone($p) { return preg_match('/^\+?\d{9,13}$/', preg_replace('/[\s\-.]/', '', $p)); }
function go($u) { header('Location: ' . $u); exit; }

if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
$me = $_SESSION['admin'] ?? null;
$hasAdmin = (int)q('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['t'], $_POST['t'] ?? '')) die('طلب غير صالح');
    $a = $_POST['a'] ?? '';

    if ($a === 'setup' && !$hasAdmin) { // إنشاء حساب المسؤول: مرة واحدة فقط
        $u = trim($_POST['u'] ?? ''); $pw = $_POST['pw'] ?? ''; $ph = trim($_POST['ph'] ?? '');
        if ($u === '' || strlen($pw) < 6 || !okphone($ph)) { $err = 'أدخل اسم مستخدم، وكلمة سر من 6 أحرف على الأقل، ورقم هاتف صحيح.'; }
        else {
            q('INSERT INTO admins(username,pass,phone) VALUES(?,?,?)', [$u, password_hash($pw, PASSWORD_DEFAULT), $ph]);
            if (!(int)q('SELECT COUNT(*) FROM products')->fetchColumn()) { // سلع تجريبية يمكنك تعديلها أو حذفها
                foreach ([['خاتم فضة ملكي مرصع', 'فضة', 4500, 'photo-1605100804763-247f67b3557e'], ['سلسلة مع قلادة ذهبية ناعمة', 'بلاكيور', 2800, 'photo-1599643478518-a784e5dc4c8f'], ['عطر عود الليل الملكي - 100 مل', 'عطور', 3200, 'photo-1594035910387-fea47794261f'], ['سوار يد فضي إيطالي', 'فضة', 5200, 'photo-1611591437281-460bfbe1220a']] as $s)
                    q('INSERT INTO products(name,cat,price,descr,img) VALUES(?,?,?,?,?)', [$s[0], $s[1], $s[2], '', 'https://images.unsplash.com/' . $s[3] . '?auto=format&fit=crop&w=600&q=80']);
            }
            session_regenerate_id(true); $_SESSION['admin'] = $u; $_SESSION['t'] = bin2hex(random_bytes(16)); go('?p=admin');
        }
        $_GET['p'] = 'admin';
    }
    elseif ($a === 'login') {
        $r = q('SELECT * FROM admins WHERE username=?', [trim($_POST['u'] ?? '')])->fetch(PDO::FETCH_ASSOC);
        if ($r && password_verify($_POST['pw'] ?? '', $r['pass'])) { session_regenerate_id(true); $_SESSION['admin'] = $r['username']; $_SESSION['t'] = bin2hex(random_bytes(16)); go('?p=admin'); }
        $err = 'اسم المستخدم أو كلمة السر غير صحيحة.'; $_GET['p'] = 'admin';
    }
    elseif ($a === 'logout') { session_destroy(); go('./'); }
    elseif ($a === 'order') {
        $p = q('SELECT * FROM products WHERE id=? AND avail=1', [(int)($_POST['pid'] ?? 0)])->fetch(PDO::FETCH_ASSOC);
        $n = trim($_POST['cname'] ?? ''); $ph = trim($_POST['phone'] ?? ''); $w = $_POST['wilaya'] ?? ''; $c = trim($_POST['commune'] ?? '');
        $d = $_POST['delivery'] ?? ''; $qty = max(1, min(20, (int)($_POST['qty'] ?? 1)));
        if (!$p || $n === '' || !okphone($ph) || !in_array($w, $W) || $c === '' || !in_array($d, ['مكتب البريد', 'باب الدار'])) go('./?e=1#products');
        q('INSERT INTO orders(pid,pname,qty,cname,phone,wilaya,commune,delivery,created) VALUES(?,?,?,?,?,?,?,?,?)', [$p['id'], $p['name'], $qty, $n, $ph, $w, $c, $d, date('Y-m-d H:i')]);
        $adm = q('SELECT phone FROM admins ORDER BY id LIMIT 1')->fetchColumn();
        $txt = "طلب جديد من " . SHOP_A . " " . SHOP_B . "\nالسلعة: {$p['name']} ×$qty\nالاسم: $n\nالهاتف: $ph\nالولاية: $w\nالبلدية: $c\nالتوصيل: $d";
        $_SESSION['wa'] = $adm ? 'https://wa.me/' . intl($adm) . '?text=' . rawurlencode($txt) : '';
        go('?p=done');
    }
    elseif ($me) { // عمليات المسؤول فقط
        if ($a === 'save') {
            $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $cat = isset($CATS[$_POST['cat'] ?? '']) ? $_POST['cat'] : 'ذهب';
            $price = max(0, (int)($_POST['price'] ?? 0)); $descr = trim($_POST['descr'] ?? ''); $av = isset($_POST['avail']) ? 1 : 0; $img = null;
            if (!empty($_FILES['img']['tmp_name']) && is_uploaded_file($_FILES['img']['tmp_name']) && $_FILES['img']['size'] < 4000000) {
                $i = @getimagesize($_FILES['img']['tmp_name']); $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$i[2] ?? 0] ?? null;
                if ($ext) { $img = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $ext; move_uploaded_file($_FILES['img']['tmp_name'], __DIR__ . '/' . $img); }
            }
            if ($name !== '') {
                if ($id) { q('UPDATE products SET name=?,cat=?,price=?,descr=?,avail=? WHERE id=?', [$name, $cat, $price, $descr, $av, $id]); if ($img) q('UPDATE products SET img=? WHERE id=?', [$img, $id]); }
                else q('INSERT INTO products(name,cat,price,descr,img,avail) VALUES(?,?,?,?,?,?)', [$name, $cat, $price, $descr, $img, $av]);
            }
            go('?p=admin');
        }
        if ($a === 'addadmin') {
            $u = trim($_POST['u'] ?? ''); $pw = $_POST['pw'] ?? ''; $ph = trim($_POST['ph'] ?? '');
            if ($u === '' || strlen($pw) < 6 || !okphone($ph)) $err = 'أدخل اسم مستخدم، وكلمة سر من 6 أحرف على الأقل، ورقم هاتف صحيح.';
            elseif (q('SELECT COUNT(*) FROM admins WHERE username=?', [$u])->fetchColumn()) $err = 'اسم المستخدم مستعمل من قبل.';
            else { q('INSERT INTO admins(username,pass,phone) VALUES(?,?,?)', [$u, password_hash($pw, PASSWORD_DEFAULT), $ph]); go('?p=admin&ok=1'); }
            $_GET['p'] = 'admin';
        }
        if ($a === 'deladmin') {
            $id = (int)$_POST['id'];
            $self = q('SELECT id FROM admins WHERE username=?', [$me])->fetchColumn();
            if ($id !== (int)$self && (int)q('SELECT COUNT(*) FROM admins')->fetchColumn() > 1) q('DELETE FROM admins WHERE id=?', [$id]);
            go('?p=admin');
        }
        if ($a === 'del') { q('DELETE FROM products WHERE id=?', [(int)$_POST['id']]); go('?p=admin'); }
        if ($a === 'status') { q('UPDATE orders SET status=? WHERE id=?', [$_POST['status'] ?? 'جديد', (int)$_POST['id']]); go('?p=admin'); }
    }
}

$p = $_GET['p'] ?? '';
$T = h($_SESSION['t']);
$admPhone = q('SELECT phone FROM admins ORDER BY id LIMIT 1')->fetchColumn();
?><!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0f0f11">
<title>متجر <?= h(SHOP_A . ' ' . SHOP_B) ?> | ذهب، فضة، بلاكيور وعطور</title>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>document.documentElement.className='js'</script>
<style>
:root{--bg-dark:#0f0f11;--bg-card:#18181c;--gold:#d4af37;--gold-hover:#f3ce5b;--silver:#e0e0e0;--text-main:#fff;--text-muted:#a0a0a8;--line:rgba(255,255,255,.08)}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Tajawal',sans-serif}
html{scroll-behavior:smooth}
body{background:var(--bg-dark);color:var(--text-main);line-height:1.6}
a{color:inherit}
:focus-visible{outline:2px solid var(--gold);outline-offset:3px}

header{background:rgba(15,15,17,.95);padding:1.2rem 5%;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:1000;border-bottom:1px solid rgba(212,175,55,.2);transition:padding .35s,box-shadow .35s,background .35s}
header.sc{padding:.7rem 5%;background:rgba(15,15,17,.82);backdrop-filter:blur(10px);box-shadow:0 8px 30px rgba(0,0,0,.5)}
.logo{font-size:1.8rem;font-weight:800;color:var(--gold);text-decoration:none;letter-spacing:1px}
.logo span{color:var(--silver);font-weight:400}
nav ul{display:flex;list-style:none;gap:2rem}
nav a{color:var(--text-main);text-decoration:none;font-weight:500;position:relative;transition:color .3s}
nav a::after{content:"";position:absolute;bottom:-4px;right:0;width:0;height:2px;background:var(--gold);transition:width .3s}
nav a:hover{color:var(--gold)}nav a:hover::after{width:100%}
.hd-ic{font-size:1.3rem;color:var(--gold);text-decoration:none;transition:transform .3s}.hd-box{display:flex;gap:1.1rem;align-items:center}.hd-adm{font-size:1rem;display:flex;gap:.4rem;align-items:center;border:1px solid rgba(212,175,55,.5);padding:5px 12px;border-radius:25px}.hd-adm:hover{background:var(--gold);color:#000}.hd-adm i{font-size:1rem}.hd-ic:hover{transform:scale(1.15) rotate(-6deg)}

.hero{height:80vh;min-height:460px;background:linear-gradient(rgba(15,15,17,.7),rgba(15,15,17,.9)),url('https://images.unsplash.com/photo-1617038220319-276d3cfab638?auto=format&fit=crop&w=1920&q=80') center/cover;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;padding:0 20px;overflow:hidden}
.hero>*{animation:up .9s cubic-bezier(.2,.7,.2,1) both}
.hero p{animation-delay:.2s}.hero .btn-primary{animation-delay:.4s}
.hero h1{font-size:3.2rem;font-weight:800;margin-bottom:1rem}
.hero h1 span{background:linear-gradient(100deg,var(--gold) 20%,#fff3b8 45%,var(--gold) 70%);background-size:220% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 5s ease-in-out infinite}
.hero p{font-size:1.2rem;color:var(--text-muted);max-width:600px;margin-bottom:2rem}
.btn-primary{background:var(--gold);color:#000;padding:12px 32px;font-size:1.1rem;font-weight:700;border:none;border-radius:5px;cursor:pointer;text-decoration:none;display:inline-block;transition:all .3s;position:relative;overflow:hidden}
.btn-primary:hover{background:var(--gold-hover);transform:translateY(-2px);box-shadow:0 10px 25px rgba(212,175,55,.3)}
@keyframes up{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:none}}
@keyframes shine{0%,100%{background-position:100% 0}50%{background-position:0 0}}

.section-title{text-align:center;font-size:2.2rem;margin:4rem 0 2rem;color:var(--gold)}
.section-title::after{content:"";display:block;width:60px;height:3px;background:var(--gold);margin:.6rem auto 0;border-radius:2px}
.categories{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:2rem;padding:0 5%}
.category-card{background:var(--bg-card);border:1px solid rgba(255,255,255,.05);border-radius:10px;padding:2rem;text-align:center;transition:transform .35s,border-color .35s,box-shadow .35s;cursor:pointer}
.category-card:hover{transform:translateY(-6px);border-color:var(--gold);box-shadow:0 14px 34px rgba(212,175,55,.12)}
.category-card i{font-size:2.5rem;color:var(--gold);margin-bottom:1rem;transition:transform .4s}
.category-card:hover i{transform:scale(1.18) rotate(-8deg)}
.category-card h3{font-size:1.4rem;margin-bottom:.5rem}
.category-card p{color:var(--text-muted);font-size:.95rem}

.filter-buttons{display:flex;justify-content:center;gap:1rem;margin-bottom:2.5rem;flex-wrap:wrap;padding:0 5%}
.filter-btn{background:var(--bg-card);color:var(--text-main);border:1px solid rgba(212,175,55,.3);padding:8px 20px;border-radius:25px;cursor:pointer;font-size:1rem;transition:all .3s}
.filter-btn.active,.filter-btn:hover{background:var(--gold);color:#000;font-weight:700}
.products{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:2rem;padding:0 5% 5rem}
.product-card{background:var(--bg-card);border-radius:10px;overflow:hidden;border:1px solid rgba(255,255,255,.05);transition:transform .35s,box-shadow .35s,border-color .35s;display:flex;flex-direction:column}
.product-card:hover{transform:translateY(-6px);border-color:rgba(212,175,55,.45);box-shadow:0 16px 36px rgba(0,0,0,.5)}
.product-card.pop{animation:up .5s both}
.pimg{overflow:hidden;height:240px;background:#111}
.product-img{width:100%;height:240px;object-fit:cover;display:block;transition:transform .7s}
.product-card:hover .product-img{transform:scale(1.08)}
.ph{height:240px;display:grid;place-items:center;font-size:3rem;color:var(--gold);background:radial-gradient(circle at 50% 40%,#25252b,#121215)}
.product-info{padding:1.5rem;display:flex;flex-direction:column;flex-grow:1}
.product-badge{font-size:.8rem;color:var(--gold);margin-bottom:.4rem;font-weight:700}
.product-title{font-size:1.2rem;margin-bottom:.5rem}
.product-desc{color:var(--text-muted);font-size:.92rem;margin-bottom:.6rem}
.product-price{font-size:1.3rem;font-weight:800;color:var(--silver);margin-top:auto;margin-bottom:1rem}
.btn-add{width:100%;background:transparent;color:var(--gold);border:1px solid var(--gold);padding:10px;border-radius:5px;font-weight:700;cursor:pointer;font-size:1rem;transition:all .3s}
.btn-add:hover{background:var(--gold);color:#000}
.empty{grid-column:1/-1;text-align:center;color:var(--text-muted);padding:2rem}

footer{background:#09090a;text-align:center;padding:2rem 5%;border-top:1px solid rgba(255,255,255,.05);color:var(--text-muted)}
footer a{color:var(--gold);text-decoration:none;margin:0 .6rem}

.contact{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1.5rem;padding:0 5% 4rem}
.ct{background:var(--bg-card);border:1px solid rgba(255,255,255,.05);border-radius:10px;padding:1.6rem;text-align:center;text-decoration:none;display:flex;flex-direction:column;gap:.3rem;align-items:center;transition:transform .35s,border-color .35s,box-shadow .35s}
.ct:hover{transform:translateY(-6px);border-color:var(--gold);box-shadow:0 14px 34px rgba(212,175,55,.12)}
.ct i{font-size:1.6rem;color:var(--gold);width:56px;height:56px;border-radius:50%;border:1px solid rgba(212,175,55,.4);display:grid;place-items:center;margin-bottom:.5rem;transition:all .35s}
.ct:hover i{background:var(--gold);color:#000;transform:rotate(-8deg) scale(1.08)}
.ct b{font-size:1.15rem}.ct span{color:var(--text-muted);font-size:.95rem}

/* نماذج + لوحة المسؤول */
.err{background:rgba(230,57,70,.15);border:1px solid #e63946;color:#ffb3b8;padding:10px 14px;border-radius:5px;margin:14px 5%}
label{display:block;margin:12px 0 4px;font-weight:500;color:var(--silver)}
input,select,textarea{width:100%;padding:10px 12px;border:1px solid rgba(255,255,255,.14);border-radius:5px;background:#101013;color:#fff;font-size:1rem;transition:border-color .3s}
input:focus,select:focus,textarea:focus{border-color:var(--gold);outline:0}
dialog{border:1px solid rgba(212,175,55,.4);border-radius:12px;padding:24px;width:min(480px,94vw);background:var(--bg-card);color:#fff;margin:auto}
dialog[open]{animation:up .35s both}dialog::backdrop{background:rgba(0,0,0,.75);backdrop-filter:blur(4px)}
dialog h2{color:var(--gold)}
.rad{display:flex;gap:20px;flex-wrap:wrap}.rad label{display:flex;gap:8px;align-items:center;font-weight:400;margin:4px 0}.rad input{width:auto;accent-color:var(--gold)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:560px){.row2{grid-template-columns:1fr}}
.wrap{max-width:1100px;margin:0 auto;padding:0 5%}
.card{background:var(--bg-card);border:1px solid var(--line);border-radius:10px;padding:22px;margin:22px 0}
.card h2{color:var(--gold);margin-bottom:10px}
.tw{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:.93rem}th,td{padding:10px 8px;border-bottom:1px solid var(--line);text-align:right;vertical-align:top}th{color:var(--gold)}
.sbtn{background:transparent;color:var(--gold);border:1px solid var(--gold);padding:7px 14px;border-radius:5px;cursor:pointer;text-decoration:none;display:inline-block;font-size:.95rem}
.sbtn:hover{background:var(--gold);color:#000}.sbtn.red{color:#ff7b86;border-color:#ff7b86}.sbtn.red:hover{background:#e63946;color:#fff}
.mut{color:var(--text-muted)}

.js .rv{opacity:0;transform:translateY(28px);transition:opacity .8s cubic-bezier(.2,.7,.2,1),transform .8s cubic-bezier(.2,.7,.2,1)}
.js .rv.in{opacity:1;transform:none}
dialog{max-height:92vh;overflow:auto}
img{max-width:100%}
.burger{display:none;background:none;border:1px solid rgba(212,175,55,.5);color:var(--gold);width:40px;height:40px;border-radius:8px;font-size:1.1rem;cursor:pointer}
@media(max-width:860px){
 header{padding:.8rem 4%;gap:10px;flex-wrap:wrap}header.sc{padding:.6rem 4%}
 .logo{font-size:1.25rem;flex:1;order:1}.hd-box{order:2;gap:.7rem}.burger{display:block}
 .hd-adm span{display:none}.hd-adm{padding:7px 10px}
 nav{order:3;width:100%;display:none}header.open nav{display:block;animation:up .3s both}
 nav ul{flex-direction:column;gap:0;padding-top:.6rem}nav li a{display:block;padding:.8rem 0;border-top:1px solid var(--line)}nav a::after{display:none}
 .hero{height:auto;min-height:72vh;padding:70px 20px}.hero h1{font-size:2rem}.hero p{font-size:1rem}
 .section-title{font-size:1.7rem;margin:3rem 0 1.5rem}
 .categories,.contact{gap:1rem}.products{gap:1.2rem;grid-template-columns:repeat(auto-fill,minmax(210px,1fr))}
 .wrap{padding:0 4%}.card{padding:16px}
}
@media(max-width:520px){
 .products{grid-template-columns:1fr 1fr;gap:.8rem;padding:0 4% 3rem}
 .pimg,.product-img,.ph{height:150px}.product-info{padding:.9rem}.product-title{font-size:1rem}.product-price{font-size:1.05rem}
 .product-desc{display:none}.btn-add{font-size:.88rem;padding:8px 4px}
 .categories,.contact{grid-template-columns:1fr 1fr;padding:0 4%}.category-card{padding:1.1rem}.category-card p{display:none}.category-card h3{font-size:1.1rem}
 .ct{padding:1.1rem .6rem}.ct span{font-size:.8rem}
 .filter-buttons{gap:.5rem}.filter-btn{padding:6px 14px;font-size:.95rem}
 footer{padding:1.5rem 4%}
}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}html{scroll-behavior:auto}.js .rv{opacity:1;transform:none}}
</style></head><body>

<?php if ($p === 'done'): $wa = $_SESSION['wa'] ?? ''; ?>
<div style="min-height:100vh;display:grid;place-items:center;padding:20px;text-align:center">
  <div class="card" style="max-width:520px;animation:up .7s both">
    <i class="fas fa-circle-check" style="font-size:3.2rem;color:var(--gold)"></i>
    <h2 style="font-size:2rem;margin:10px 0">تم تسجيل طلبك</h2>
    <p class="mut" style="margin-bottom:20px">سنتصل بك قريبا لتأكيد الطلب. لتسريع المعالجة، أرسل تفاصيل الطلب إلى البائع عبر واتساب.</p>
    <?php if ($wa): ?><p><a class="btn-primary" href="<?= h($wa) ?>"><i class="fab fa-whatsapp"></i> إرسال الطلب عبر واتساب</a></p><?php endif; ?>
    <p style="margin-top:16px"><a href="./" style="color:var(--gold)">العودة إلى المتجر</a></p>
  </div>
</div>

<?php elseif ($p === 'admin'): ?>
<header><a href="./" class="logo"><?= h(SHOP_A) ?> <span><?= h(SHOP_B) ?></span></a>
  <div style="display:flex;gap:12px;align-items:center"><span class="mut">لوحة التحكم</span>
  <?php if ($me): ?><form method="post"><input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="logout"><button class="sbtn">خروج</button></form><?php endif; ?></div></header>
<div class="wrap">
<?php if ($err): ?><div class="err" style="margin:14px 0"><?= h($err) ?></div><?php endif; ?>

<?php if (!$me && !$hasAdmin): ?>
  <form method="post" class="card" style="max-width:440px;margin-inline:auto"><h2>إنشاء حساب المسؤول</h2>
    <p class="mut">يظهر هذا النموذج مرة واحدة فقط. بعد إنشاء الحساب لا يمكن لأي زائر إنشاء حساب آخر.</p>
    <input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="setup">
    <label>اسم المستخدم</label><input name="u" required>
    <label>كلمة السر (6 أحرف على الأقل)</label><input type="password" name="pw" required minlength="6">
    <label>رقم هاتفك (تصلك عليه الطلبات)</label><input name="ph" inputmode="tel" placeholder="0555 00 00 00" required>
    <p style="margin-top:16px"><button class="btn-primary">إنشاء الحساب</button></p></form>

<?php elseif (!$me): ?>
  <form method="post" class="card" style="max-width:440px;margin-inline:auto"><h2>دخول المسؤول</h2>
    <input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="login">
    <label>اسم المستخدم</label><input name="u" required>
    <label>كلمة السر</label><input type="password" name="pw" required>
    <p style="margin-top:16px"><button class="btn-primary">دخول</button></p></form>

<?php else:
  $orders = q('SELECT * FROM orders ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
  $prods = q('SELECT * FROM products ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
  $ed = ['id' => 0, 'name' => '', 'cat' => 'ذهب', 'price' => '', 'descr' => '', 'avail' => 1];
  if (!empty($_GET['edit'])) { $x = q('SELECT * FROM products WHERE id=?', [(int)$_GET['edit']])->fetch(PDO::FETCH_ASSOC); if ($x) $ed = $x; }
?>
  <div class="card"><h2><i class="fas fa-bell"></i> الطلبات (<?= count($orders) ?>)</h2>
  <?php if (!$orders): ?><p class="mut">لا توجد طلبات بعد. ستظهر هنا بمجرد أن يطلب زبون سلعة.</p><?php else: ?>
  <div class="tw"><table><tr><th>#</th><th>السلعة</th><th>الزبون</th><th>العنوان</th><th>التوصيل</th><th>الحالة</th></tr>
  <?php foreach ($orders as $o): ?><tr>
    <td><?= $o['id'] ?><br><small class="mut"><?= h($o['created']) ?></small></td>
    <td><?= h($o['pname']) ?> ×<?= $o['qty'] ?></td>
    <td><?= h($o['cname']) ?><br><a href="tel:<?= h($o['phone']) ?>" style="color:var(--gold)"><?= h($o['phone']) ?></a> · <a href="https://wa.me/<?= intl($o['phone']) ?>" style="color:var(--gold)">واتساب</a></td>
    <td><?= h($o['wilaya']) ?> — <?= h($o['commune']) ?></td><td><?= h($o['delivery']) ?></td>
    <td><form method="post"><input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="status"><input type="hidden" name="id" value="<?= $o['id'] ?>">
      <select name="status" onchange="this.form.submit()"><?php foreach (['جديد', 'تم الاتصال', 'قيد التوصيل', 'مكتمل', 'ملغى'] as $s): ?><option<?= $s === $o['status'] ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form></td>
  </tr><?php endforeach; ?></table></div><?php endif; ?></div>

  <form method="post" enctype="multipart/form-data" class="card">
    <h2><?= $ed['id'] ? 'تعديل السلعة' : 'إضافة سلعة جديدة' ?></h2>
    <input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="save"><input type="hidden" name="id" value="<?= $ed['id'] ?>">
    <div class="row2"><div><label>اسم السلعة</label><input name="name" required value="<?= h($ed['name']) ?>"></div>
    <div><label>الصنف</label><select name="cat"><?php foreach ($CATS as $k => $_): ?><option<?= $k === $ed['cat'] ? ' selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
    <div><label>السعر (دج)</label><input type="number" name="price" min="0" value="<?= h($ed['price']) ?>"></div>
    <div><label>صورة (JPG / PNG / WEBP)</label><input type="file" name="img" accept="image/*"></div></div>
    <label>الوصف</label><textarea name="descr" rows="3"><?= h($ed['descr']) ?></textarea>
    <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="avail" style="width:auto;accent-color:var(--gold)"<?= $ed['avail'] ? ' checked' : '' ?>> متوفرة للبيع</label>
    <p style="margin-top:16px"><button class="btn-primary">حفظ</button> <?php if ($ed['id']): ?><a class="sbtn" href="?p=admin" style="padding:12px 20px">إلغاء</a><?php endif; ?></p>
  </form>

  <div class="card"><h2>السلع المعروضة (<?= count($prods) ?>)</h2>
  <div class="tw"><table><?php foreach ($prods as $r): ?><tr>
    <td><?= $r['img'] ? '<img src="' . h($r['img']) . '" alt="" width="52" height="52" style="object-fit:cover;border-radius:6px">' : '' ?></td>
    <td><?= h($r['name']) ?><br><small class="mut"><?= h($r['cat']) ?> · <?= number_format($r['price'], 0, '', ' ') ?> دج<?= $r['avail'] ? '' : ' · غير متوفرة' ?></small></td>
    <td style="white-space:nowrap"><a class="sbtn" href="?p=admin&edit=<?= $r['id'] ?>">تعديل</a>
    <form method="post" style="display:inline" onsubmit="return confirm('حذف هذه السلعة؟')"><input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="sbtn red">حذف</button></form></td>
  </tr><?php endforeach; ?></table></div></div>
  <?php $admins = q('SELECT * FROM admins ORDER BY id')->fetchAll(PDO::FETCH_ASSOC); ?>
  <div class="card"><h2><i class="fas fa-user-shield"></i> حسابات المسؤولين</h2>
  <?php if (isset($_GET['ok'])): ?><p style="color:var(--gold)">تم إنشاء الحساب.</p><?php endif; ?>
  <div class="tw"><table><?php foreach ($admins as $ad): ?><tr>
    <td><?= h($ad['username']) ?><?= $ad['username'] === $me ? ' <small class="mut">(أنت)</small>' : '' ?></td>
    <td dir="ltr" style="text-align:right"><?= h($ad['phone']) ?></td>
    <td><?php if ($ad['username'] !== $me && count($admins) > 1): ?><form method="post" onsubmit="return confirm('حذف هذا الحساب؟')"><input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="deladmin"><input type="hidden" name="id" value="<?= $ad['id'] ?>"><button class="sbtn red">حذف</button></form><?php endif; ?></td>
  </tr><?php endforeach; ?></table></div>
  <form method="post" style="margin-top:18px"><h3 style="color:var(--silver)">إنشاء حساب مسؤول جديد</h3>
    <p class="mut">أنت وحدك من ينشئ الحسابات. الزوار لا يستطيعون ذلك.</p>
    <input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="addadmin">
    <div class="row2"><div><label>اسم المستخدم</label><input name="u" required></div>
    <div><label>كلمة السر (6 أحرف على الأقل)</label><input type="password" name="pw" minlength="6" required></div>
    <div><label>رقم هاتفه</label><input name="ph" inputmode="tel" placeholder="0555 00 00 00" required></div></div>
    <p style="margin-top:16px"><button class="btn-primary">إنشاء الحساب</button></p>
  </form></div>
<?php endif; ?>
</div>

<?php else:
  $items = q('SELECT * FROM products WHERE avail=1 ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<header id="hd">
  <a href="#home" class="logo"><?= h(SHOP_A) ?> <span><?= h(SHOP_B) ?></span></a>
  <nav><ul>
    <li><a href="#home">الرئيسية</a></li><li><a href="#categories">الأقسام</a></li><li><a href="#products">المنتجات</a></li><li><a href="#contact">تواصل معنا</a></li>
  </ul></nav>
  <div class="hd-box"><a class="hd-ic" href="https://wa.me/<?= intl(CONTACT_PHONE) ?>" aria-label="واتساب"><i class="fab fa-whatsapp"></i></a>
  <a class="hd-ic hd-adm" href="?p=admin"><i class="fas fa-user-shield"></i><span>المسؤول</span></a>
  <button class="burger" id="bg" aria-label="القائمة" aria-expanded="false"><i class="fas fa-bars"></i></button></div>
</header>

<section class="hero" id="home">
  <h1>تألق بلمسة من <span>الذهب، الفضة، البلاكيور والعطور</span></h1>
  <p>تشكيلة راقية من المجوهرات الذهبية والفضية الخالصة، أطقم البلاكيور المقاومة للصدأ، وأفخم العطور الشرقية والفرنسية.</p>
  <a href="#products" class="btn-primary">تسوق الآن</a>
</section>

<h2 class="section-title rv" id="categories">أقسام المتجر</h2>
<section class="categories">
<?php foreach ($CATS as $k => $ic): ?>
  <div class="category-card rv" tabindex="0" role="button" data-go="<?= h($k) ?>">
    <i class="fas <?= $ic ?>"></i><h3><?= h($k) ?></h3><p><?= h($DESC[$k]) ?></p>
  </div>
<?php endforeach; ?>
</section>

<h2 class="section-title rv" id="products">أحدث المنتجات</h2>
<?php if (isset($_GET['e'])): ?><div class="err">تعذر إرسال الطلب. تأكد من ملء كل الحقول برقم هاتف صحيح.</div><?php endif; ?>
<div class="filter-buttons rv">
  <button class="filter-btn active" data-cat="all">الكل</button>
  <?php foreach ($CATS as $k => $_): ?><button class="filter-btn" data-cat="<?= h($k) ?>"><?= h($k) ?></button><?php endforeach; ?>
</div>

<section class="products" id="product-list">
<?php if (!$items): ?><p class="empty">لا توجد سلع معروضة حاليا.</p><?php endif; ?>
<?php foreach ($items as $r): ?>
  <div class="product-card rv" data-category="<?= h($r['cat']) ?>">
    <div class="pimg"><?= $r['img'] ? '<img src="' . h($r['img']) . '" alt="' . h($r['name']) . '" class="product-img" loading="lazy">' : '<div class="ph"><i class="fas ' . $CATS[$r['cat']] . '"></i></div>' ?></div>
    <div class="product-info">
      <span class="product-badge"><?= h($r['cat']) ?></span>
      <h3 class="product-title"><?= h($r['name']) ?></h3>
      <?php if ($r['descr']): ?><p class="product-desc"><?= h($r['descr']) ?></p><?php endif; ?>
      <div class="product-price"><?= $r['price'] ? number_format($r['price'], 0, '', ',') . ' د.ج' : 'اتصل للسعر' ?></div>
      <button class="btn-add" data-id="<?= $r['id'] ?>" data-name="<?= h($r['name']) ?>">اطلب الآن <i class="fas fa-bag-shopping"></i></button>
    </div>
  </div>
<?php endforeach; ?>
</section>

<dialog id="dlg"><form method="post">
  <h2>إتمام الطلب</h2><p id="pn" class="mut"></p>
  <input type="hidden" name="t" value="<?= $T ?>"><input type="hidden" name="a" value="order"><input type="hidden" name="pid" id="pid">
  <label>الاسم الكامل</label><input name="cname" required autocomplete="name">
  <label>رقم الهاتف</label><input name="phone" inputmode="tel" required autocomplete="tel" placeholder="0555 00 00 00">
  <div class="row2"><div><label>الولاية</label><select name="wilaya" required><option value="">اختر</option><?php foreach ($W as $n): ?><option><?= $n ?></option><?php endforeach; ?></select></div>
  <div><label>البلدية</label><input name="commune" required></div></div>
  <label>الكمية</label><input type="number" name="qty" value="1" min="1" max="20">
  <label>طريقة التوصيل</label><div class="rad"><label><input type="radio" name="delivery" value="مكتب البريد" required> مكتب البريد</label><label><input type="radio" name="delivery" value="باب الدار"> باب الدار</label></div>
  <p style="display:flex;gap:10px;margin-top:18px"><button class="btn-primary">تأكيد الطلب</button><button type="button" class="sbtn" onclick="dlg.close()">إلغاء</button></p>
</form></dialog>

<h2 class="section-title rv" id="contact">تواصل معنا</h2>
<section class="contact">
  <a class="ct rv" href="tel:<?= h(CONTACT_PHONE) ?>"><i class="fas fa-phone"></i><b>اتصل بنا</b><span dir="ltr"><?= h(CONTACT_PHONE) ?></span></a>
  <a class="ct rv" href="https://wa.me/<?= intl(CONTACT_PHONE) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i><b>واتساب</b><span dir="ltr"><?= h(CONTACT_PHONE) ?></span></a>
  <a class="ct rv" href="<?= h(FB_URL) ?>" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i><b>فيسبوك</b><span><?= h(SHOP_A . ' ' . SHOP_B) ?></span></a>
  <a class="ct rv" href="<?= h(IG_URL) ?>" target="_blank" rel="noopener"><i class="fab fa-instagram"></i><b>إنستغرام</b><span><?= h(SHOP_A . ' ' . SHOP_B) ?></span></a>
</section>

<footer>
  <p>جميع الحقوق محفوظة &copy; <?= date('Y') ?> - <?= h(SHOP_A . ' ' . SHOP_B) ?></p>
  <p style="margin-top:8px"><a href="?p=admin" style="color:var(--gold)"><i class="fas fa-user-shield"></i> دخول المسؤول</a></p>
</footer>

<script>
const $$=s=>[...document.querySelectorAll(s)];
// ظل الشريط العلوي عند التمرير
addEventListener('scroll',()=>hd.classList.toggle('sc',scrollY>40),{passive:true});
// ظهور تدريجي للعناصر
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.12});
$$('.rv').forEach((el,i)=>{el.style.transitionDelay=(i%4)*70+'ms';io.observe(el)});
// قائمة الهاتف
bg.onclick=()=>{const o=hd.classList.toggle('open');bg.setAttribute('aria-expanded',o)};
$$('nav a').forEach(a=>a.onclick=()=>hd.classList.remove('open'));
// الفلترة
function filterProducts(cat){
  $$('.filter-btn').forEach(b=>b.classList.toggle('active',b.dataset.cat===cat));
  let n=0;$$('.product-card').forEach(c=>{
    const ok=cat==='all'||c.dataset.category===cat;
    c.style.display=ok?'flex':'none';
    if(ok){c.classList.add('in');c.classList.remove('pop');void c.offsetWidth;c.style.animationDelay=(n++*60)+'ms';c.classList.add('pop')}
  });
}
$$('.filter-btn').forEach(b=>b.onclick=()=>filterProducts(b.dataset.cat));
$$('.category-card').forEach(c=>{const go=()=>{filterProducts(c.dataset.go);document.getElementById('products').scrollIntoView({behavior:'smooth'})};c.onclick=go;c.onkeydown=e=>{if(e.key==='Enter')go()}});
// نافذة الطلب
$$('.btn-add').forEach(b=>b.onclick=()=>{pid.value=b.dataset.id;pn.textContent=b.dataset.name;dlg.showModal()});
dlg.addEventListener('click',e=>{if(e.target===dlg)dlg.close()});
</script>
<?php endif; ?>
</body></html>

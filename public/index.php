<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../src/Database.php';
require __DIR__.'/../src/Auth.php';
require __DIR__.'/../src/Backup.php';
require __DIR__.'/../src/Admin.php';
use App\Database; use App\Auth; use App\Backup;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/healthz') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok', 'service' => 'clouddd-tcg']);
    exit;
}
$db = Database::connection();
$storeSettings=[];
try { foreach($db->query('SELECT setting_key,setting_value FROM store_settings')->fetchAll(PDO::FETCH_ASSOC) as $settingRow) $storeSettings[$settingRow['setting_key']]=$settingRow['setting_value']; } catch (Throwable $settingsError) { if($db->inTransaction()) $db->rollBack(); error_log('Cl0uddd TCG store settings load failed: '.$settingsError->getMessage()); }
function setting($key,$fallback=''){global $storeSettings;return $storeSettings[$key]??$fallback;}
function e($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
function pageStart($title){echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#101b32"><title>'.e($title).' · Cl0uddd TCG</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet"><style>
:root{--ink:#17243d;--navy:#101b32;--navy2:#192945;--gold:#d7ad68;--paper:#f7f5f0;--white:#fff;--muted:#7d8798;--line:#e8e5df;--accent:#bd8750}
*{box-sizing:border-box}html{min-height:100%;scroll-behavior:smooth}body{min-height:100vh;display:flex;flex-direction:column;margin:0;background:var(--paper);font:15px/1.65 "DM Sans",system-ui,sans-serif;color:var(--ink);overflow-x:hidden}
a{color:#a36e3d;text-decoration:none;transition:color .2s ease}a:hover{color:#d1a15f}
.site-header{position:relative;z-index:5;background:var(--navy);color:#fff;border-bottom:1px solid rgba(215,173,104,.42);box-shadow:0 8px 26px rgba(16,27,50,.12)}
.header-inner{width:100%;max-width:none;margin:0;padding:17px clamp(20px,4vw,64px);display:flex;align-items:center;justify-content:space-between;gap:24px}
.brand{display:flex;align-items:center;gap:12px;color:#fff!important;font-family:"Playfair Display",Georgia,serif;font-weight:800;font-size:25px;letter-spacing:.2px;white-space:nowrap}
.brand-mark{width:39px;height:39px;display:grid;place-items:center;border:1px solid var(--gold);border-radius:12px;color:var(--gold);font-family:"DM Sans",sans-serif;font-size:18px;font-weight:800}
.brand small{display:block;margin-top:-4px;color:#c4cbd7;font:9px/1.2 "DM Sans",sans-serif;letter-spacing:2.8px;text-transform:uppercase}
nav{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px}
nav a{padding:9px 14px;color:#e6e9ef;font-size:13px;font-weight:700;letter-spacing:.3px;border-radius:7px}
nav a:hover{background:rgba(255,255,255,.08);color:var(--gold)}
nav a.nav-shop{border:1px solid rgba(215,173,104,.65);color:var(--gold)}
main.wrap{flex:1;width:100%;min-width:0}.wrap{width:100%;max-width:none;margin:38px auto;padding:0 clamp(20px,4vw,64px)}
h1,h2,h3{color:var(--navy);line-height:1.2}h1{font-family:"Playfair Display",Georgia,serif;font-size:36px;letter-spacing:-.5px}h2{font-family:"Playfair Display",Georgia,serif;font-size:25px}
.card{min-width:0;overflow-wrap:anywhere;background:#fff;border:1px solid var(--line);border-radius:15px;padding:26px;margin:17px 0;box-shadow:0 8px 26px rgba(27,38,57,.045)}
.btn{display:inline-block;background:var(--gold);color:#17243d!important;padding:11px 19px;border:1px solid var(--gold);border-radius:7px;text-decoration:none;font-weight:800;letter-spacing:.2px;cursor:pointer;transition:transform .2s,background .2s}
.btn:hover{background:#e6c58e;transform:translateY(-1px)}.muted{color:var(--muted)}.danger{color:#a22}
input,select{font:inherit;padding:12px 13px;border:1px solid #d9dce2;border-radius:7px;width:100%;margin:6px 0 14px;background:#fff}input:focus,select:focus{outline:2px solid rgba(189,135,80,.2);border-color:var(--accent)}label{font-weight:700;color:#34415a}
table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:12px;border-bottom:1px solid var(--line)}th{color:#59657a;font-size:12px;text-transform:uppercase;letter-spacing:.7px}
img{max-width:100%;height:auto}button,.btn{max-width:100%}
.site-footer{margin-top:auto;background:#0d172a;color:#d7dce5;border-top:2px solid var(--gold);width:100%}
.footer-inner{width:100%;max-width:none;margin:auto;padding:44px clamp(20px,4vw,64px) 30px;display:grid;grid-template-columns:1.5fr 1fr 1fr;gap:42px}
.footer-brand{font:800 24px "Playfair Display",Georgia,serif;color:#fff;margin-bottom:8px}.footer-tagline{font-size:11px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);font-weight:700}
.footer-copy{max-width:360px;color:#aeb8c8;font-size:13px;margin-top:14px}.footer-title{margin:3px 0 14px;color:#fff;font-size:12px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase}
.footer-links{display:grid;gap:9px}.footer-links a{color:#bfc8d6;font-size:13px}.footer-links a:hover{color:var(--gold)}
.footer-bottom{border-top:1px solid rgba(255,255,255,.1);padding:16px 24px;text-align:center;color:#8f9bad;font-size:11px;letter-spacing:.3px}
@media(max-width:700px){.header-inner{padding:15px 16px;align-items:flex-start;flex-direction:column;gap:12px}.brand{font-size:22px}.brand-mark{width:35px;height:35px}nav{width:100%;justify-content:flex-start;gap:4px}nav a{font-size:12px;padding:8px 10px}.wrap{margin:20px auto;padding:0 13px}.card{padding:18px;border-radius:12px}h1{font-size:clamp(26px,7vw,36px)}h2{font-size:22px}.footer-inner{padding:32px 19px 24px;grid-template-columns:1fr;gap:25px}.footer-bottom{padding:14px}form .btn,.card .btn{width:100%;text-align:center}td,th{padding:8px;font-size:13px}table{display:block;max-width:100%;overflow-x:auto;white-space:nowrap}}
@media(min-width:701px) and (max-width:1024px){.wrap{width:100%;max-width:none;padding:0 24px}.header-inner{padding-left:24px;padding-right:24px}.footer-inner{gap:24px}}
</style></head><body><header class="site-header"><div class="header-inner"><a class="brand" href="/"><span class="brand-mark">'.(setting("logo_url")!==""?'<img src="'.e(setting("logo_url")).'" alt="" style="width:100%;height:100%;object-fit:contain;border-radius:10px">':'C').'</span><span>'.e(setting("store_name","Cl0uddd TCG")).'<small>Collect · Trade · Enjoy</small></span></a><nav><a href="/">Home</a><a href="/products" class="nav-shop">Shop Cards</a><a href="/categories">Categories</a><a href="/cart">Cart</a></nav></div></header><main class="wrap">';}
function pageEnd(){echo '</main><footer class="site-footer"><div class="footer-inner"><section><div class="footer-brand">'.e(setting("store_name","Cl0uddd TCG")).'</div><div class="footer-tagline">Collect · Trade · Enjoy</div><p class="footer-copy">'.e(setting("store_description","Your place for trading cards and collectibles. Discover something special, grow your collection, and enjoy the hobby.")).'</p></section><section><h3 class="footer-title">Explore</h3><div class="footer-links"><a href="/">Home</a><a href="/products">Shop Products</a><a href="/categories">Categories</a><a href="/cart">Shopping Cart</a></div></section><section><h3 class="footer-title">Connect</h3><div class="footer-links"><a href="/admin/login">Admin Login</a><a href="/">Back to Store</a>'.(setting("facebook_url")!==""?'<a href="'.e(setting("facebook_url")).'" target="_blank" rel="noopener">Facebook</a>':'').(setting("instagram_url")!==""?'<a href="'.e(setting("instagram_url")).'" target="_blank" rel="noopener">Instagram</a>':'').'</div><p class="footer-copy">'.e(setting("contact_email","")).' '.e(setting("contact_phone","")).'</p></section></div><div class="footer-bottom">© '.date('Y').' '.e(setting("store_name","Cl0uddd TCG")).'. All rights reserved.</div></footer></body></html>';}
if ($path === '/admin/backup.json') {
 Auth::requireAdmin();
 $backup = Backup::export($db);
 header('Content-Type: application/json; charset=utf-8');
 header('Content-Disposition: attachment; filename="Clouddd_TCG_Backup_'.date('Y-m-d_His').'.json"');
 echo json_encode($backup, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
 exit;
}
if ($path === '/admin/logout') { Auth::start(); session_destroy(); header('Location: /admin/login'); exit; }
if ($path === '/admin/login' && $_SERVER['REQUEST_METHOD']==='POST') {
 Auth::start(); Auth::verifyCsrf();
 $q=$db->prepare('SELECT id,password_hash FROM admins WHERE email=?'); $q->execute([$_POST['email']??'']);
 $a=$q->fetch();
 if($a && password_verify($_POST['password']??'', $a['password_hash'])) {session_regenerate_id(true);$_SESSION['admin_id']=$a['id'];header('Location: /admin');exit;}
 $error='Invalid email or password.';
}
if ($path === '/admin/login') {
 $csrfToken = Auth::csrf(); // Start the session before pageStart() sends any HTML headers.
 pageStart('Admin Login'); echo '<div class="card" style="max-width:460px;margin:50px auto"><h1>Admin Login</h1>'.(!empty($error)?'<p class="danger">'.e($error).'</p>':'').'<form method="post"><input type="hidden" name="csrf" value="'.e($csrfToken).'"><label>Email</label><input name="email" type="email" required><label>Password</label><input name="password" type="password" required><button class="btn">Sign in</button></form></div>';pageEnd();exit;
}
if (str_starts_with($path,'/admin')) {
 Auth::requireAdmin();
 $section=(string)($_GET['section']??'dashboard');
 $adminSections=['dashboard'=>'Dashboard','products'=>'Products','categories'=>'Categories','brands'=>'Brands','orders'=>'Orders','inventory'=>'Inventory','payments'=>'Payments','meetups'=>'Meetup Locations','settings'=>'Store Settings','backup'=>'Backup & Restore'];
 if(!array_key_exists($section,$adminSections))$section='dashboard';
 // Process admin POST actions before pageStart() sends HTML, so redirects and headers remain available.
 \App\Admin::processRequest($db);
 pageStart('Admin · '.$adminSections[$section]);
 echo '<style>
 .admin-shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:calc(100vh - 190px);margin:-38px calc(clamp(20px,4vw,64px) * -1);background:#f5f6f8}
 .admin-sidebar{background:#101b32;color:#e8edf5;padding:28px 16px;display:flex;flex-direction:column;gap:7px}
 .admin-sidebrand{padding:4px 12px 24px;border-bottom:1px solid rgba(255,255,255,.12);margin-bottom:10px}
 .admin-sidebrand strong{display:block;color:#fff;font:700 21px "Playfair Display",Georgia,serif}
 .admin-sidebrand small{color:#d7ad68;letter-spacing:2px;text-transform:uppercase;font-size:9px}
 .admin-navlabel{padding:12px 12px 5px;color:#8f9db3;font-size:10px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase}
 .admin-sidebar a{display:flex;align-items:center;gap:11px;padding:10px 12px;border-radius:8px;color:#cbd3e0;font-size:13px;font-weight:600}
 .admin-sidebar a:hover,.admin-sidebar a.active{background:rgba(215,173,104,.15);color:#f0c982}
 .admin-sidebar .admin-logout{margin-top:auto;border-top:1px solid rgba(255,255,255,.12);padding-top:18px}
 .admin-content{min-width:0;padding:34px clamp(20px,3vw,48px);width:100%}
 .admin-content h1{margin-top:0}.admin-topline{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:24px}
 .admin-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
 .admin-stat{background:#fff;border:1px solid #e5e8ed;border-radius:12px;padding:20px}
 .admin-stat span{display:block;color:#778195;font-size:12px;font-weight:700}.admin-stat strong{display:block;color:#17243d;font-size:28px;margin-top:7px}
 .admin-content .card{margin:16px 0;padding:22px}.admin-content label{display:block;margin:8px 0 12px}
 .admin-content input:not([type=checkbox]),.admin-content select,.admin-content textarea{display:block;width:100%;max-width:100%;margin:5px 0 10px;padding:10px 12px;border:1px solid #d9dce2;border-radius:7px;font:inherit;background:white}
 .admin-content input[type=checkbox]{width:auto;margin-right:8px}.admin-content label.check{display:flex;align-items:center;gap:5px}
 .admin-content textarea{resize:vertical}.admin-content .btn{margin:4px 0}.admin-content .small{padding:7px 11px;font-size:12px}
 .admin-content .inline-number{max-width:110px!important;display:inline-block!important}
 .admin-content .link-danger{border:0;background:none;color:#a33;text-decoration:underline;cursor:pointer;padding:6px;font:inherit}
 .admin-content .table-scroll{width:100%;overflow-x:auto}.admin-content table{min-width:620px}
 .admin-notices .notice{padding:12px 15px;border-radius:8px;font-weight:700}.admin-notices .success{background:#e7f5ec;color:#17643a}.admin-notices .error{background:#fff0ef;color:#9d2924}
 .admin-content hr{border:0;border-top:1px solid #e5e8ed;margin:20px 0}
 @media(max-width:850px){.admin-shell{grid-template-columns:1fr;margin:-20px -13px}.admin-sidebar{padding:15px;display:block}.admin-sidebrand{padding-bottom:12px}.admin-navlabel{display:none}.admin-sidebar nav{display:flex;overflow-x:auto;flex-wrap:nowrap;justify-content:flex-start;padding:8px 0}.admin-sidebar nav a{white-space:nowrap;flex:0 0 auto}.admin-sidebar .admin-logout{margin-top:8px;border-top:0;padding-top:5px}.admin-content{padding:24px 16px}.admin-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
 @media(max-width:420px){.admin-stats{grid-template-columns:1fr 1fr}.admin-stat{padding:14px}.admin-stat strong{font-size:23px}}
 </style><div class="admin-shell"><aside class="admin-sidebar"><div class="admin-sidebrand"><strong>Cl0uddd TCG</strong><small>Store Administration</small></div><div class="admin-navlabel">Workspace</div><nav>';
 foreach($adminSections as $key=>$label){if($key==='backup')continue;$active=$section===$key?' active':'';$icon=['dashboard'=>'⌂','products'=>'▣','categories'=>'▤','brands'=>'◇','orders'=>'▥','inventory'=>'▦','payments'=>'₱','meetups'=>'⌖','settings'=>'⚙'][$key]??'•';echo '<a class="'.$active.'" href="/admin?section='.e($key).'"><span>'.e($icon).'</span>'.e($label).'</a>';}
 echo '</nav><div class="admin-navlabel">System</div><a'.($section==='backup'?' class="active"':'').' href="/admin?section=backup">⇩ Backup &amp; Restore</a><div class="admin-logout"><a href="/" target="_blank" rel="noopener">↗ View Store</a><a href="/admin/logout">⇥ Log Out</a></div></aside><section class="admin-content"><div class="admin-topline"><div><p class="muted" style="margin:0 0 5px;font-size:12px">STORE ADMINISTRATION / '.e(strtoupper($adminSections[$section])).'</p><h1>'.e($adminSections[$section]).'</h1></div><span class="muted" style="font-size:12px">'.date('M j, Y').'</span></div>';
 \App\Admin::handle($db,$section);
 echo '</section></div>';
 pageEnd();exit;
}
if ($path === '/cart') { pageStart('Cart'); echo '<div class="card"><h1>Your Cart</h1><p class="muted">Your shopping cart is not available yet. Product purchasing and checkout are still being developed.</p><a class="btn" href="/products">Browse Products</a></div>'; pageEnd(); exit; }
if ($path === '/categories') { pageStart('Categories'); echo '<div class="card"><h1>Categories</h1><p class="muted">Category browsing will be available when the store catalogue management is implemented.</p><a class="btn" href="/products">Browse Products</a></div>'; pageEnd(); exit; }
if ($path === '/products') {
 pageStart('Products'); $rows=$db->query('SELECT p.*,i.stock FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.active=true ORDER BY p.created_at DESC')->fetchAll();
 echo '<h1>Shop Trading Cards</h1><div class="card"><p>Browse products by category and brand. Product filters can be expanded from the database categories and brands.</p><table><tr><th>Product</th><th>Price</th><th>Stock</th></tr>';
 foreach($rows as $r) echo '<tr><td>'.e($r['name']).'</td><td>₱'.e($r['price']).'</td><td>'.e($r['stock']??0).'</td></tr>';
 echo '</table></div>';pageEnd();exit;
}
if ($path === '/') { pageStart('Home'); echo '<section class="card" style="background:#fff1d7">'.(setting('banner_url')!==''?'<img src="'.e(setting('banner_url')).'" alt="Store banner" style="width:100%;max-height:280px;object-fit:cover;border-radius:10px;margin-bottom:18px">':'').'<h1 style="color:#172c5b;font-size:42px">Collect your happiness!</h1><p>Discover your next favorite trading cards and collectibles.</p><a class="btn" href="/products">Shop Products</a></section><div class="card"><h2>Welcome to '.e(setting('store_name','Cl0uddd TCG')).'</h2><p>'.e(setting('store_description','Trading cards, collectibles, and good vibes.')).'</p></div>';pageEnd(); exit; }
http_response_code(404); pageStart('Page Not Found'); echo '<div class="card"><h1>Page not found</h1><p>The page you requested does not exist.</p><a class="btn" href="/">Return Home</a></div>'; pageEnd();

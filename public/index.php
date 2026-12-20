<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../src/Database.php';
require __DIR__.'/../src/Auth.php';
require __DIR__.'/../src/Backup.php';
use App\Database; use App\Auth; use App\Backup;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/healthz') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok', 'service' => 'clouddd-tcg']);
    exit;
}
$db = Database::connection();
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
</style></head><body><header class="site-header"><div class="header-inner"><a class="brand" href="/"><span class="brand-mark">C</span><span>Cl0uddd TCG<small>Collect · Trade · Enjoy</small></span></a><nav><a href="/">Home</a><a href="/products" class="nav-shop">Shop Cards</a><a href="/categories">Categories</a><a href="/cart">Cart</a></nav></div></header><main class="wrap">';}
function pageEnd(){echo '</main><footer class="site-footer"><div class="footer-inner"><section><div class="footer-brand">Cl0uddd TCG</div><div class="footer-tagline">Collect · Trade · Enjoy</div><p class="footer-copy">Your place for trading cards and collectibles. Discover something special, grow your collection, and enjoy the hobby.</p></section><section><h3 class="footer-title">Explore</h3><div class="footer-links"><a href="/">Home</a><a href="/products">Shop Products</a><a href="/categories">Categories</a><a href="/cart">Shopping Cart</a></div></section><section><h3 class="footer-title">Connect</h3><div class="footer-links"><a href="/admin/login">Admin Login</a><a href="/">Back to Store</a></div><p class="footer-copy">Follow our social pages for store updates and new arrivals.</p></section></div><div class="footer-bottom">© '.date('Y').' Cl0uddd TCG. All rights reserved.</div></footer></body></html>';}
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
 Auth::requireAdmin(); pageStart('Admin Dashboard');
 echo '<h1>Admin Dashboard</h1><p class="muted">Manage your Cl0uddd TCG store.</p><div class="card"><h2>Backup & Restore</h2><p>Download a JSON copy of store records, including products, stock, customers, orders, payments, meetup locations, and store settings. Password hashes and secrets are excluded.</p><a class="btn" href="/admin/backup.json">Download JSON Backup</a><p class="muted"><small>Keep this file private because it contains customer and order information.</small></p></div><div class="card"><h2>Store modules</h2><p>Products · Categories · Brands · Inventory · Orders · Payments · Meetup Locations · Store Settings</p><p class="muted">The database schema for these modules is in database/schema.sql.</p></div><p><a href="/admin/logout">Log out</a></p>';pageEnd();exit;
}
if ($path === '/cart') { pageStart('Cart'); echo '<div class="card"><h1>Your Cart</h1><p class="muted">Your shopping cart is not available yet. Product purchasing and checkout are still being developed.</p><a class="btn" href="/products">Browse Products</a></div>'; pageEnd(); exit; }
if ($path === '/categories') { pageStart('Categories'); echo '<div class="card"><h1>Categories</h1><p class="muted">Category browsing will be available when the store catalogue management is implemented.</p><a class="btn" href="/products">Browse Products</a></div>'; pageEnd(); exit; }
if ($path === '/products') {
 pageStart('Products'); $rows=$db->query('SELECT p.*,i.stock FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.active=true ORDER BY p.created_at DESC')->fetchAll();
 echo '<h1>Shop Trading Cards</h1><div class="card"><p>Browse products by category and brand. Product filters can be expanded from the database categories and brands.</p><table><tr><th>Product</th><th>Price</th><th>Stock</th></tr>';
 foreach($rows as $r) echo '<tr><td>'.e($r['name']).'</td><td>₱'.e($r['price']).'</td><td>'.e($r['stock']??0).'</td></tr>';
 echo '</table></div>';pageEnd();exit;
}
if ($path === '/') { pageStart('Home'); echo '<section class="card" style="background:#fff1d7"><h1 style="color:#172c5b;font-size:42px">Collect your happiness!</h1><p>Discover your next favorite trading cards and collectibles.</p><a class="btn" href="/products">Shop Products</a></section><div class="card"><h2>Welcome to Cl0uddd TCG</h2><p>Trading cards, collectibles, and good vibes.</p></div>';pageEnd(); exit; }
http_response_code(404); pageStart('Page Not Found'); echo '<div class="card"><h1>Page not found</h1><p>The page you requested does not exist.</p><a class="btn" href="/">Return Home</a></div>'; pageEnd();

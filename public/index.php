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
function pageStart($title){echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' · Cl0uddd TCG</title><style>
:root{--navy:#172c5b;--cream:#fff9ed;--orange:#e98250;--blue:#dceeff}*{box-sizing:border-box}body{min-height:100vh;display:flex;flex-direction:column;margin:0;background:var(--cream);font:16px system-ui;color:#24314b;overflow-x:hidden}header{background:white;padding:18px 5%;display:flex;flex-wrap:wrap;gap:14px;justify-content:space-between;align-items:center;border-bottom:1px solid #eee}nav{display:flex;flex-wrap:wrap;align-items:center;gap:14px}main.wrap{flex:1;width:100%;min-width:0}.wrap{max-width:1100px;margin:35px auto;padding:0 18px}.card{min-width:0;overflow-wrap:anywhere}a{color:var(--navy)}.brand{font-weight:900;color:var(--navy);font-size:23px}.wrap{max-width:1100px;margin:35px auto;padding:0 18px}.card{background:white;border:1px solid #eee;border-radius:18px;padding:24px;margin:16px 0}.btn{display:inline-block;background:var(--navy);color:white;padding:11px 16px;border:0;border-radius:10px;text-decoration:none;cursor:pointer}.muted{color:#68748a}footer{background:#171b1d;color:#eee;padding:32px 5%;text-align:center;margin-top:auto;width:100%}input,select{padding:11px;border:1px solid #ccd2dc;border-radius:8px;width:100%;margin:6px 0 14px}label{font-weight:650}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #eee} .danger{color:#a22}img{max-width:100%;height:auto}button,.btn{max-width:100%}table{display:block;max-width:100%;overflow-x:auto;white-space:nowrap}input,select{max-width:100%}@media(max-width:700px){header{padding:14px 4%;align-items:flex-start;flex-direction:column}.brand{font-size:21px}nav{width:100%;gap:10px 16px}nav a{font-size:14px}.wrap{margin:18px auto;padding:0 12px}.card{padding:17px;border-radius:14px}h1{font-size:clamp(25px,7vw,36px)!important}h2{font-size:22px}footer{padding:24px 14px}form .btn,.card .btn{width:100%;text-align:center}td,th{padding:8px;font-size:14px}}@media(min-width:701px) and (max-width:1024px){.wrap{max-width:94%;padding:0 16px}header{padding-left:3%;padding-right:3%}}
</style></head><body><header><a class="brand" href="/">Cl0uddd TCG</a><nav><a href="/">Home</a>　<a href="/products">Products</a>　<a href="/cart">Cart</a></nav></header><main class="wrap">';}
function pageEnd(){echo '</main><footer>Cl0uddd TCG · Collect. Trade. Enjoy.<br><small>Home · Categories · Facebook · <a style="color:#eee" href="/admin/login">Admin Login</a></small></footer></body></html>';}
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
 pageStart('Admin Login'); echo '<div class="card" style="max-width:460px;margin:50px auto"><h1>Admin Login</h1>'.(!empty($error)?'<p class="danger">'.e($error).'</p>':'').'<form method="post"><input type="hidden" name="csrf" value="'.e(Auth::csrf()).'"><label>Email</label><input name="email" type="email" required><label>Password</label><input name="password" type="password" required><button class="btn">Sign in</button></form></div>';pageEnd();exit;
}
if (str_starts_with($path,'/admin')) {
 Auth::requireAdmin(); pageStart('Admin Dashboard');
 echo '<h1>Admin Dashboard</h1><p class="muted">Manage your Cl0uddd TCG store.</p><div class="card"><h2>Backup & Restore</h2><p>Download a JSON copy of store records, including products, stock, customers, orders, payments, meetup locations, and store settings. Password hashes and secrets are excluded.</p><a class="btn" href="/admin/backup.json">Download JSON Backup</a><p class="muted"><small>Keep this file private because it contains customer and order information.</small></p></div><div class="card"><h2>Store modules</h2><p>Products · Categories · Brands · Inventory · Orders · Payments · Meetup Locations · Store Settings</p><p class="muted">The database schema for these modules is in database/schema.sql.</p></div><p><a href="/admin/logout">Log out</a></p>';pageEnd();exit;
}
if ($path === '/cart') { pageStart('Cart'); echo '<div class="card"><h1>Your Cart</h1><p class="muted">Your shopping cart is not available yet. Product purchasing and checkout are still being developed.</p><a class="btn" href="/products">Browse Products</a></div>'; pageEnd(); exit; }\nif ($path === '/categories') { pageStart('Categories'); echo '<div class="card"><h1>Categories</h1><p class="muted">Category browsing will be available when the store catalogue management is implemented.</p><a class="btn" href="/products">Browse Products</a></div>'; pageEnd(); exit; }\nif ($path === '/products') {
 pageStart('Products'); $rows=$db->query('SELECT p.*,i.stock FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.active=true ORDER BY p.created_at DESC')->fetchAll();
 echo '<h1>Shop Trading Cards</h1><div class="card"><p>Browse products by category and brand. Product filters can be expanded from the database categories and brands.</p><table><tr><th>Product</th><th>Price</th><th>Stock</th></tr>';
 foreach($rows as $r) echo '<tr><td>'.e($r['name']).'</td><td>₱'.e($r['price']).'</td><td>'.e($r['stock']??0).'</td></tr>';
 echo '</table></div>';pageEnd();exit;
}
if ($path === '/') { pageStart('Home'); echo '<section class="card" style="background:#fff1d7"><h1 style="color:#172c5b;font-size:42px">Collect your happiness!</h1><p>Discover your next favorite trading cards and collectibles.</p><a class="btn" href="/products">Shop Products</a></section><div class="card"><h2>Welcome to Cl0uddd TCG</h2><p>Trading cards, collectibles, and good vibes.</p></div>';pageEnd(); exit; }\nhttp_response_code(404); pageStart('Page Not Found'); echo '<div class="card"><h1>Page not found</h1><p>The page you requested does not exist.</p><a class="btn" href="/">Return Home</a></div>'; pageEnd();

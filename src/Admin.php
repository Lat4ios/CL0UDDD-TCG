<?php
namespace App;

use PDO;
use Throwable;

final class Admin
{
    private static string $requestError = '';

    public static function processRequest(PDO $db): void
    {
        Auth::start();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
        try {
            self::post($db);
        } catch (Throwable $e) {
            // PostgreSQL marks the whole transaction as failed after any SQL error.
            // Roll it back before rendering the admin page, otherwise every later query
            // returns SQLSTATE 25P02 and hides the original database error.
            if ($db->inTransaction()) {
                try { $db->rollBack(); } catch (Throwable $rollbackError) { error_log('Admin rollback failed: '.$rollbackError->getMessage()); }
            }
            error_log('Cl0uddd TCG admin action failed: '.$e->getMessage());
            self::$requestError = $e->getMessage();
        }
    }

    private static function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
    private static function post(PDO $db): void
    {
        Auth::verifyCsrf();
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save_product') {
            $id=(int)($_POST['id']??0); $name=trim((string)($_POST['name']??'')); $slug=trim((string)($_POST['slug']??''));
            if ($slug==='') $slug=trim((string)preg_replace('/[^a-z0-9]+/','-',strtolower($name)),'-');
            $price=(float)($_POST['price']??0); $stock=max(0,(int)($_POST['stock']??0));
            if ($name==='' || $price<0) throw new \RuntimeException('Enter a product name and a valid non-negative price.');
            $data=[$name,$slug,trim((string)($_POST['description']??'')),$price,($_POST['category_id']??'')!==''?(int)$_POST['category_id']:null,($_POST['brand_id']??'')!==''?(int)$_POST['brand_id']:null,trim((string)($_POST['image_url']??'')),isset($_POST['active'])];
            $db->beginTransaction();
            try {
                if ($id) { $q=$db->prepare('UPDATE products SET name=?,slug=?,description=?,price=?,category_id=?,brand_id=?,image_url=?,active=?,updated_at=now() WHERE id=?'); $q->execute([...$data,$id]); }
                else { $q=$db->prepare('INSERT INTO products(name,slug,description,price,category_id,brand_id,image_url,active) VALUES(?,?,?,?,?,?,?,?) RETURNING id'); $q->execute($data); $id=(int)$q->fetchColumn(); }
                $q=$db->prepare('INSERT INTO inventory(product_id,stock) VALUES(?,?) ON CONFLICT(product_id) DO UPDATE SET stock=EXCLUDED.stock,updated_at=now()'); $q->execute([$id,$stock]);
                $db->commit();
            } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
            self::redirect('products','Product saved.');
        }
        if ($action==='delete_product') { $id=(int)$_POST['id']; $q=$db->prepare('UPDATE products SET active=false,updated_at=now() WHERE id=?');$q->execute([$id]); self::redirect('products','Product archived.'); }
        if ($action==='save_taxonomy') {
            $type=(string)$_POST['type'];$name=trim((string)($_POST['name']??''));$id=(int)($_POST['id']??0);
            if($name==='')throw new \RuntimeException('Name is required.');
            if(!in_array($type,['categories','brands'],true))throw new \RuntimeException('Invalid catalogue type.');
            if($id){$q=$db->prepare("UPDATE {$type} SET name=?,active=? WHERE id=?");$q->execute([$name,isset($_POST['active']),$id]);}
            else{$q=$db->prepare("INSERT INTO {$type}(name) VALUES(?)");$q->execute([$name]);}
            self::redirect($type==='categories'?'categories':'brands','Saved successfully.');
        }
        if ($action==='delete_taxonomy') {
            $type=(string)$_POST['type'];$id=(int)$_POST['id'];
            if(!in_array($type,['categories','brands'],true))throw new \RuntimeException('Invalid catalogue type.');
            $q=$db->prepare("UPDATE {$type} SET active=false WHERE id=?");$q->execute([$id]);self::redirect($type,'Item deactivated.');
        }
        if ($action==='adjust_stock') {
            $id=(int)$_POST['product_id'];$stock=max(0,(int)$_POST['stock']);
            $q=$db->prepare('INSERT INTO inventory(product_id,stock) VALUES(?,?) ON CONFLICT(product_id) DO UPDATE SET stock=EXCLUDED.stock,updated_at=now()');$q->execute([$id,$stock]);
            self::redirect('inventory','Stock updated.');
        }
        if ($action==='save_meetup') {
            $id=(int)($_POST['id']??0);$name=trim((string)$_POST['name']);$address=trim((string)$_POST['address']);$instructions=trim((string)($_POST['instructions']??''));
            if($name===''||$address==='')throw new \RuntimeException('Location name and address are required.');
            if($id){$q=$db->prepare('UPDATE meetup_locations SET name=?,address=?,instructions=?,active=? WHERE id=?');$q->execute([$name,$address,$instructions,isset($_POST['active']),$id]);}
            else{$q=$db->prepare('INSERT INTO meetup_locations(name,address,instructions) VALUES(?,?,?)');$q->execute([$name,$address,$instructions]);}
            self::redirect('meetups','Meetup location saved.');
        }
        if ($action==='delete_meetup'){$q=$db->prepare('UPDATE meetup_locations SET active=false WHERE id=?');$q->execute([(int)$_POST['id']]);self::redirect('meetups','Location deactivated.');}
        if ($action==='save_payment') {
            $code=(string)$_POST['code'];$name=trim((string)$_POST['display_name']);
            if(!in_array($code,['pickup','gcash','paymaya','gotyme'],true)||$name==='')throw new \RuntimeException('Invalid payment method.');
            $q=$db->prepare('UPDATE payment_methods SET display_name=?,qr_image_url=?,instructions=?,active=? WHERE code=?');
            $q->execute([$name,trim((string)($_POST['qr_image_url']??'')),trim((string)($_POST['instructions']??'')),isset($_POST['active']),$code]);
            self::redirect('payments','Payment method saved.');
        }
        if ($action==='order_status') {
            $id=(int)$_POST['order_id'];$status=(string)$_POST['status'];
            $allowed=['new_order','awaiting_payment','paid','preparing','ready_for_pickup','completed'];
            if(!in_array($status,$allowed,true))throw new \RuntimeException('Invalid order status.');
            $q=$db->prepare("UPDATE orders SET status=? WHERE id=? AND status<>'cancelled'");$q->execute([$status,$id]);
            self::redirect('orders','Order status updated.');
        }
        if ($action==='cancel_order') {
            $id=(int)$_POST['order_id'];$reason=trim((string)($_POST['reason']??''));
            if($reason==='')throw new \RuntimeException('Enter a cancellation reason.');
            $db->beginTransaction();
            try {
                $q=$db->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');$q->execute([$id]);$order=$q->fetch();
                if(!$order)throw new \RuntimeException('Order not found.');
                if($order['status']==='completed')throw new \RuntimeException('Completed orders cannot be cancelled.');
                if($order['status']!=='cancelled'){
                    $items=$db->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL');$items->execute([$id]);
                    foreach($items->fetchAll() as $item){$s=$db->prepare('UPDATE inventory SET stock=stock+?,updated_at=now() WHERE product_id=?');$s->execute([(int)$item['quantity'],(int)$item['product_id']]);}
                    $u=$db->prepare("UPDATE orders SET status='cancelled',cancellation_reason=?,cancelled_at=now() WHERE id=?");$u->execute([$reason,$id]);
                }
                $db->commit();
            }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            self::redirect('orders','Order cancelled. Stock was restored once.');
        }
        if ($action==='verify_payment') {
            $id=(int)$_POST['payment_id'];$status=(string)$_POST['payment_status'];
            if(!in_array($status,['verified','rejected'],true))throw new \RuntimeException('Invalid payment decision.');
            $db->beginTransaction();
            try{$q=$db->prepare('SELECT order_id FROM payments WHERE id=? FOR UPDATE');$q->execute([$id]);$payment=$q->fetch();if(!$payment)throw new \RuntimeException('Payment record not found.');
                $u=$db->prepare('UPDATE payments SET status=? WHERE id=?');$u->execute([$status,$id]);
                if($status==='verified'){$o=$db->prepare("UPDATE orders SET status='paid' WHERE id=? AND status IN ('new_order','awaiting_payment')");$o->execute([(int)$payment['order_id']]);}
                $db->commit();
            }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            self::redirect('payments','Payment decision saved.');
        }
        if ($action==='restore_backup') {
            if(!isset($_FILES['backup_file'])||($_FILES['backup_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new \RuntimeException('Choose a valid JSON backup file to restore.');
            if((int)$_FILES['backup_file']['size']>25*1024*1024)throw new \RuntimeException('Backup file exceeds the 25 MB limit.');
            $raw=file_get_contents($_FILES['backup_file']['tmp_name']);$data=json_decode((string)$raw,true);
            if(!is_array($data)||json_last_error()!==JSON_ERROR_NONE)throw new \RuntimeException('Backup file is not valid JSON.');
            Backup::import($db,$data);
            self::redirect('backup','Backup restored. Store data has been replaced with the uploaded backup.');
        }
        if ($action==='save_settings') {
            $keys=['store_name','store_description','logo_url','banner_url','facebook_url','instagram_url','contact_email','contact_phone'];
            $q=$db->prepare('INSERT INTO store_settings(setting_key,setting_value) VALUES(?,?) ON CONFLICT(setting_key) DO UPDATE SET setting_value=EXCLUDED.setting_value');
            foreach($keys as $key)$q->execute([$key,trim((string)($_POST[$key]??''))]);
            self::redirect('settings','Store settings saved.');
        }
        throw new \RuntimeException('Unknown admin action.');
    }
    private static function redirect(string $section,string $message): never
    {
        Auth::start();$_SESSION['admin_flash']=$message;header('Location: /admin?section='.rawurlencode($section));exit;
    }
    private static function rows(PDO $db,string $sql,array $args=[]): array{$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);}
    private static function options(PDO $db,string $table,string $selected=''): string
    {
        $out='<option value="">— None —</option>';
        foreach(self::rows($db,"SELECT id,name FROM {$table} WHERE active=true ORDER BY name") as $r)$out.='<option value="'.(int)$r['id'].'"'.((string)$r['id']===$selected?' selected':'').'>'.self::h($r['name']).'</option>';
        return $out;
    }
    private static function field(string $label,string $name,string $value='',string $type='text',string $placeholder=''): string
    {return '<label>'.self::h($label).'<input type="'.self::h($type).'" name="'.self::h($name).'" value="'.self::h($value).'" placeholder="'.self::h($placeholder).'"></label>';}
    private static function csrf(): string{return '<input type="hidden" name="csrf" value="'.self::h(Auth::csrf()).'">';}
    private static function formStart(): string{return '<form method="post">'.self::csrf();}
    private static function button(string $label): string{return '<button class="btn" type="submit">'.self::h($label).'</button>';}
    public static function handle(PDO $db,string $section): void
    {
        $message=(string)($_SESSION['admin_flash']??'');unset($_SESSION['admin_flash']);
        $error=self::$requestError;
        $labels=['dashboard'=>'Dashboard','products'=>'Products','categories'=>'Categories','brands'=>'Brands','orders'=>'Orders','inventory'=>'Inventory','payments'=>'Payments','meetups'=>'Meetup Locations','settings'=>'Store Settings','backup'=>'Backup & Restore'];
        if(!isset($labels[$section]))$section='dashboard';$title=$labels[$section];
        echo '<div class="admin-notices">';
        if($message!=='')echo '<p class="notice success">'.self::h($message).'</p>';
        if($error!=='')echo '<p class="notice error">'.self::h($error).'</p>';
        echo '</div>';
        if($section==='dashboard'){
            $stats=[];foreach(['products'=>'products','orders'=>'orders','customers'=>'customers','categories'=>'categories'] as $k=>$t){$stats[$k]=(int)$db->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();}
            echo '<p class="muted">Welcome to your store control center.</p><div class="admin-stats">';
            foreach(['products'=>'Products','orders'=>'Orders','customers'=>'Customers','categories'=>'Categories'] as $k=>$v)echo '<div class="admin-stat"><span>'.self::h($v).'</span><strong>'.number_format($stats[$k]).'</strong></div>';
            echo '</div><div class="card"><h2>Recent orders</h2>';
            $orders=self::rows($db,'SELECT o.id,o.order_number,o.status,o.total,o.created_at,c.name customer FROM orders o JOIN customers c ON c.id=o.customer_id ORDER BY o.created_at DESC LIMIT 8');
            self::ordersTable($orders,false);echo '</div>';
        } elseif($section==='products'){
            $edit=null;if(isset($_GET['edit'])){$r=self::rows($db,'SELECT p.*,COALESCE(i.stock,0) stock FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.id=?',[(int)$_GET['edit']]);$edit=$r[0]??null;}
            echo '<div class="card"><h2>'.($edit?'Edit product':'Add product').'</h2>'.self::formStart().'<input type="hidden" name="action" value="save_product"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'">';
            echo self::field('Product name','name',$edit['name']??'').self::field('URL slug','slug',$edit['slug']??'','text','auto-generated-from-name');
            echo '<label>Description<textarea name="description" rows="4">'.self::h($edit['description']??'').'</textarea></label>'.self::field('Price (PHP)','price',(string)($edit['price']??''),'number');
            echo '<label>Category<select name="category_id">'.self::options($db,'categories',(string)($edit['category_id']??'')).'</select></label><label>Brand<select name="brand_id">'.self::options($db,'brands',(string)($edit['brand_id']??'')).'</select></label>';
            echo self::field('Product image URL','image_url',$edit['image_url']??'','url','https://...').self::field('Available stock','stock',(string)($edit['stock']??0),'number');
            echo '<label class="check"><input type="checkbox" name="active" value="1"'.(!isset($edit['active'])||$edit['active']?' checked':'').'> Visible in store</label>'.self::button('Save product').'</form></div>';
            $rows=self::rows($db,'SELECT p.id,p.name,p.price,p.active,COALESCE(i.stock,0) stock,c.name category,b.name brand FROM products p LEFT JOIN inventory i ON i.product_id=p.id LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id ORDER BY p.created_at DESC');
            echo '<div class="card"><h2>Product catalogue</h2><div class="table-scroll"><table><tr><th>Product</th><th>Category</th><th>Brand</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>';
            foreach($rows as $r){echo '<tr><td>'.self::h($r['name']).'</td><td>'.self::h($r['category']??'—').'</td><td>'.self::h($r['brand']??'—').'</td><td>₱'.number_format((float)$r['price'],2).'</td><td>'.(int)$r['stock'].'</td><td>'.($r['active']?'Active':'Archived').'</td><td><a href="/admin?section=products&edit='.(int)$r['id'].'">Edit</a> ';
            if($r['active'])echo self::formStart().'<input type="hidden" name="action" value="delete_product"><input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="link-danger">Archive</button></form>';echo '</td></tr>';}
            echo '</table></div></div>';
        } elseif($section==='categories'||$section==='brands'){
            $table=$section;$edit=null;if(isset($_GET['edit'])){$r=self::rows($db,"SELECT * FROM {$table} WHERE id=?",[(int)$_GET['edit']]);$edit=$r[0]??null;}
            echo '<div class="card"><h2>'.($edit?'Edit':'Add').' '.rtrim($title,'s').'</h2>'.self::formStart().'<input type="hidden" name="action" value="save_taxonomy"><input type="hidden" name="type" value="'.$table.'"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'">'.self::field('Name','name',$edit['name']??'').'<label class="check"><input type="checkbox" name="active" value="1"'.(!isset($edit['active'])||$edit['active']?' checked':'').'> Active</label>'.self::button('Save').'</form></div>';
            $rows=self::rows($db,"SELECT * FROM {$table} ORDER BY name");echo '<div class="card"><h2>'.self::h($title).'</h2><table><tr><th>Name</th><th>Status</th><th>Actions</th></tr>';
            foreach($rows as $r){echo '<tr><td>'.self::h($r['name']).'</td><td>'.($r['active']?'Active':'Inactive').'</td><td><a href="/admin?section='.$table.'&edit='.(int)$r['id'].'">Edit</a> ';
                if($r['active'])echo self::formStart().'<input type="hidden" name="action" value="delete_taxonomy"><input type="hidden" name="type" value="'.$table.'"><input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="link-danger">Deactivate</button></form>';echo '</td></tr>';}
            echo '</table></div>';
        } elseif($section==='inventory'){
            $rows=self::rows($db,'SELECT p.id,p.name,COALESCE(i.stock,0) stock FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.active=true ORDER BY p.name');
            echo '<div class="card"><h2>Stock levels</h2><div class="table-scroll"><table><tr><th>Product</th><th>Current stock</th><th>Set stock</th></tr>';
            foreach($rows as $r)echo '<tr><td>'.self::h($r['name']).'</td><td>'.(int)$r['stock'].'</td><td>'.self::formStart().'<input type="hidden" name="action" value="adjust_stock"><input type="hidden" name="product_id" value="'.(int)$r['id'].'"><input class="inline-number" type="number" min="0" name="stock" value="'.(int)$r['stock'].'"><button class="btn small">Update</button></form></td></tr>';
            echo '</table></div></div>';
        } elseif($section==='orders'){
            $rows=self::rows($db,'SELECT o.*,c.name customer,c.email,c.phone FROM orders o JOIN customers c ON c.id=o.customer_id ORDER BY o.created_at DESC');
            echo '<div class="card"><h2>Customer orders</h2>';self::ordersTable($rows,true);echo '</div>';
        } elseif($section==='payments'){
            $rows=self::rows($db,'SELECT * FROM payment_methods ORDER BY id');echo '<div class="card"><h2>Payment methods and QR setup</h2><p class="muted">Add a publicly accessible QR image URL. File uploads require persistent object storage configuration.</p>';
            foreach($rows as $r){echo self::formStart().'<input type="hidden" name="action" value="save_payment"><input type="hidden" name="code" value="'.self::h($r['code']).'"><h3>'.self::h($r['display_name']).'</h3>'.self::field('Display name','display_name',$r['display_name']).self::field('QR image URL','qr_image_url',$r['qr_image_url']??'','url').'<label>Instructions<textarea name="instructions" rows="3">'.self::h($r['instructions']??'').'</textarea></label><label class="check"><input type="checkbox" name="active" value="1"'.($r['active']?' checked':'').'> Enabled</label>'.self::button('Save payment method').'</form><hr>';}
            echo '</div>';
            $payments=self::rows($db,'SELECT p.*,o.order_number FROM payments p JOIN orders o ON o.id=p.order_id ORDER BY p.created_at DESC LIMIT 100');
            echo '<div class="card"><h2>Payment submissions</h2><div class="table-scroll"><table><tr><th>Order</th><th>Method</th><th>Reference</th><th>Proof</th><th>Amount</th><th>Status</th><th>Decision</th></tr>';
            foreach($payments as $p){echo '<tr><td>'.self::h($p['order_number']).'</td><td>'.self::h($p['method_code']).'</td><td>'.self::h($p['transaction_reference']??'—').'</td><td>'.(!empty($p['proof_url'])?'<a target="_blank" rel="noopener" href="'.self::h($p['proof_url']).'">View proof</a>':'—').'</td><td>₱'.number_format((float)$p['amount'],2).'</td><td>'.self::h($p['status']).'</td><td>'.self::formStart().'<input type="hidden" name="action" value="verify_payment"><input type="hidden" name="payment_id" value="'.(int)$p['id'].'"><select name="payment_status"><option value="verified">Verify</option><option value="rejected">Reject</option></select><button class="btn small">Save</button></form></td></tr>';}
            echo '</table></div></div>';
        } elseif($section==='meetups'){
            $edit=null;if(isset($_GET['edit'])){$r=self::rows($db,'SELECT * FROM meetup_locations WHERE id=?',[(int)$_GET['edit']]);$edit=$r[0]??null;}
            echo '<div class="card"><h2>'.($edit?'Edit':'Add').' meetup location</h2>'.self::formStart().'<input type="hidden" name="action" value="save_meetup"><input type="hidden" name="id" value="'.(int)($edit['id']??0).'">'.self::field('Location name','name',$edit['name']??'').'<label>Address<textarea name="address" rows="2" required>'.self::h($edit['address']??'').'</textarea></label><label>Instructions<textarea name="instructions" rows="3">'.self::h($edit['instructions']??'').'</textarea></label><label class="check"><input type="checkbox" name="active" value="1"'.(!isset($edit['active'])||$edit['active']?' checked':'').'> Active</label>'.self::button('Save location').'</form></div>';
            $rows=self::rows($db,'SELECT * FROM meetup_locations ORDER BY name');echo '<div class="card"><h2>Meetup locations</h2><table><tr><th>Name</th><th>Address</th><th>Instructions</th><th>Status</th><th></th></tr>';
            foreach($rows as $r){echo '<tr><td>'.self::h($r['name']).'</td><td>'.self::h($r['address']).'</td><td>'.self::h($r['instructions']).'</td><td>'.($r['active']?'Active':'Inactive').'</td><td><a href="/admin?section=meetups&edit='.(int)$r['id'].'">Edit</a> ';if($r['active'])echo self::formStart().'<input type="hidden" name="action" value="delete_meetup"><input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="link-danger">Deactivate</button></form>';echo '</td></tr>';}
            echo '</table></div>';
        } elseif($section==='settings'){
            $settings=[];foreach(self::rows($db,'SELECT setting_key,setting_value FROM store_settings') as $r)$settings[$r['setting_key']]=$r['setting_value'];
            echo '<div class="card"><h2>Store information and branding</h2>'.self::formStart().'<input type="hidden" name="action" value="save_settings">';
            foreach(['store_name'=>'Store name','store_description'=>'Store description','logo_url'=>'Logo image URL','banner_url'=>'Homepage banner image URL','facebook_url'=>'Facebook page URL','instagram_url'=>'Instagram URL','contact_email'=>'Contact email','contact_phone'=>'Contact phone'] as $key=>$label)echo self::field($label,$key,$settings[$key]??'',str_contains($key,'url')?'url':'text');
            echo self::button('Save store settings').'</form><p class="muted">Image URLs are supported now. Direct image uploads need Cloudflare R2 storage credentials and configuration.</p></div>';
        } elseif($section==='backup'){
            echo '<div class="card"><h2>Download JSON backup</h2><p>Export product catalogue, inventory, customers, orders, payments, meetup locations, and store settings.</p><a class="btn" href="/admin/backup.json">Download backup</a><p class="muted">Keep the backup private. Restoring replaces the current store records; your admin login account is not changed.</p></div><div class="card"><h2>Restore from JSON backup</h2><p class="danger"><strong>Warning:</strong> restoring replaces current products, stock, customers, orders, payments, and settings.</p>'.'<form method="post" enctype="multipart/form-data">'.self::csrf().'<input type="hidden" name="action" value="restore_backup"><label>Backup JSON file<input type="file" name="backup_file" accept=".json,application/json" required></label>'.self::button('Restore backup').'</form></div>';
        }
    }
    private static function ordersTable(array $orders,bool $actions): void
    {
        echo '<div class="table-scroll"><table><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th>'.($actions?'<th>Actions</th>':'').'</tr>';
        foreach($orders as $o){echo '<tr><td>'.self::h($o['order_number']).'</td><td>'.self::h($o['customer']??'').'</td><td>'.self::h($o['created_at']).'</td><td>₱'.number_format((float)$o['total'],2).'</td><td>'.self::h($o['status']).'</td>';
            if($actions){echo '<td>'.self::formStart().'<input type="hidden" name="action" value="order_status"><input type="hidden" name="order_id" value="'.(int)$o['id'].'"><select name="status">';foreach(['new_order','awaiting_payment','paid','preparing','ready_for_pickup','completed'] as $s)echo '<option value="'.$s.'"'.($o['status']===$s?' selected':'').'>'.self::h(ucwords(str_replace('_',' ',$s))).'</option>';echo '</select><button class="btn small">Update</button></form>';
                if($o['status']!=='cancelled'&&$o['status']!=='completed')echo self::formStart().'<input type="hidden" name="action" value="cancel_order"><input type="hidden" name="order_id" value="'.(int)$o['id'].'"><input name="reason" placeholder="Cancellation reason" required><button class="link-danger">Cancel &amp; restock</button></form>';
            }
            if(!$actions) echo '</tr>'; else echo '</td></tr>';
        }
        echo '</table></div>';
    }
}

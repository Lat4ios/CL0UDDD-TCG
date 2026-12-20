<?php
require __DIR__.'/../vendor/autoload.php'; require __DIR__.'/../src/Database.php';
use App\Database;
$email=getenv('ADMIN_EMAIL'); $password=getenv('ADMIN_PASSWORD');
if(!$email || !$password){fwrite(STDERR,"Set ADMIN_EMAIL and ADMIN_PASSWORD in environment first.\n");exit(1);}
$db=Database::connection();
$stmt=$db->prepare('INSERT INTO admins(email,password_hash) VALUES(?,?) ON CONFLICT(email) DO UPDATE SET password_hash=EXCLUDED.password_hash');
$stmt->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
echo "Admin account created/updated: ".$email.PHP_EOL;

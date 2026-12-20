<?php
namespace App;
use PDO;
final class Backup {
 private const TABLES = ['store_settings','categories','brands','products','product_images','inventory','meetup_locations','payment_methods','customers','orders','order_items','payments','monthly_order_counters'];
 public static function export(PDO $db): array {
  $out = ['format'=>'clouddd-tcg-backup','version'=>1,'exported_at'=>gmdate('c'),'data'=>[]];
  foreach (self::TABLES as $table) {
   $stmt = $db->query('SELECT * FROM "'.$table.'"');
   $out['data'][$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  return $out;
 }
}

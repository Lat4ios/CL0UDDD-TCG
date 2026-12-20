<?php
namespace App;
use PDO;
use RuntimeException;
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
 public static function import(PDO $db,array $backup): void {
  if(($backup['format']??'')!=='clouddd-tcg-backup'||!is_array($backup['data']??null)) throw new RuntimeException('This is not a valid Cl0uddd TCG backup file.');
  foreach(self::TABLES as $table) if(!isset($backup['data'][$table])||!is_array($backup['data'][$table])) throw new RuntimeException('Backup is missing required table data: '.$table);
  $db->beginTransaction();
  try {
   $quoted=implode(',',array_map(fn($t)=>'"'.$t.'"',self::TABLES));
   $db->exec('TRUNCATE TABLE '.$quoted.' RESTART IDENTITY CASCADE');
   foreach(self::TABLES as $table) {
    foreach($backup['data'][$table] as $row) {
     if(!is_array($row)||$row===[]) continue;
     foreach(array_keys($row) as $column) if(!preg_match('/^[a-z_][a-z0-9_]*$/i',(string)$column)) throw new RuntimeException('Backup contains an invalid column name.');
     $columns=array_keys($row);
     $sql='INSERT INTO "'.$table.'" ('.implode(',',array_map(fn($c)=>'"'.$c.'"',$columns)).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';
     $stmt=$db->prepare($sql);$stmt->execute(array_values($row));
    }
   }
   foreach(['admins'=>'id','products'=>'id','product_images'=>'id','categories'=>'id','brands'=>'id','inventory'=>'product_id','customers'=>'id','meetup_locations'=>'id','payment_methods'=>'id','orders'=>'id','order_items'=>'id','payments'=>'id'] as $table=>$column) {
    $exists=(int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=current_schema() AND table_name=".$db->quote($table)." AND column_name=".$db->quote($column))->fetchColumn();
    if(!$exists||$table==='admins')continue;
    $db->exec("SELECT setval(pg_get_serial_sequence('".$table."','".$column."'), GREATEST(COALESCE((SELECT MAX(\"".$column."\") FROM \"".$table."\"),1),1), (SELECT COUNT(*)>0 FROM \"".$table."\"))");
   }
   $db->commit();
  } catch(\Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
 }
}

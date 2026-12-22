<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../app/common/db.php';
require_once __DIR__.'/../app/common/avatar.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$dryRun=in_array('--dry-run',$argv,true); $db=null;
try {
    $db=db(); $db->beginTransaction();
    $rows=$db->query('SELECT id,avatar FROM users WHERE status=0 AND created < NOW() - INTERVAL 1 DAY FOR UPDATE')->fetchAll();
    $delete=$db->prepare('DELETE FROM users WHERE id=? AND status=0 AND created < NOW() - INTERVAL 1 DAY AND NOT EXISTS (SELECT 1 FROM orders WHERE orders.user_id=users.id)');
    $avatars=[]; $count=0;
    foreach($rows as $row) { $delete->execute([$row['id']]); if ($delete->rowCount()===1) { $count++; $avatars[]=$row['avatar']; } }
    if ($dryRun) $db->rollBack(); else { $db->commit(); foreach($avatars as $avatar) remove_orphaned_avatar($db,$avatar); }
    $line=date('Y-m-d H:i:s').'  '.($dryRun ? 'would delete ' : 'deleted ').$count.' users';
    if (!$dryRun) { $dir=__DIR__.'/log'; if (!is_dir($dir)) mkdir($dir,0755,true); if (file_put_contents($dir.'/delete_inactive_users.log',$line.PHP_EOL,FILE_APPEND|LOCK_EX)===false) error_log('Could not write batch log.'); }
    echo $line.PHP_EOL;
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) $db->rollBack(); error_log((string)$e);
    $dir=__DIR__.'/log'; if (!is_dir($dir)) @mkdir($dir,0755,true); @file_put_contents($dir.'/delete_inactive_users.log',date('Y-m-d H:i:s').'  ERROR '.$e->getMessage().PHP_EOL,FILE_APPEND|LOCK_EX);
    fwrite(STDERR,"Batch failed.\n"); exit(1);
}

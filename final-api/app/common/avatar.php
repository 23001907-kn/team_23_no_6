<?php
declare(strict_types=1);

/** Remove an orphaned uploaded image only; shared and default assets stay intact. */
function remove_orphaned_avatar(PDO $db, string $filename): void {
    if ($filename === '' || basename($filename) !== $filename || preg_match('/^default(?:[._-]|$)/i', $filename)) return;
    $q = $db->prepare('SELECT (SELECT COUNT(*) FROM users WHERE avatar = ?) + (SELECT COUNT(*) FROM products WHERE avatar = ?)');
    $q->execute([$filename, $filename]);
    if ((int)$q->fetchColumn() !== 0) return;
    $file = dirname(__DIR__, 2).'/web/avatar/'.$filename;
    if (is_file($file) && !@unlink($file)) error_log('Could not remove orphaned avatar.');
}

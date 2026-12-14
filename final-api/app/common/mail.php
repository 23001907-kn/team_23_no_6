<?php
declare(strict_types=1);
/** Send through the PHP mail transport configured on the server. Never pretend success. */
function send_mail(string $to, string $subject, string $body): bool {
    $from = getenv('SHOP_MAIL_FROM');
    if (!$from || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)) { error_log('Mail not sent: invalid sender configuration or recipient.'); return false; }
    if (strpbrk($subject, "\r\n") !== false) { error_log('Mail not sent: invalid subject.'); return false; }
    $encoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    try { $sent = mail($to, $encoded, $body, "From: $from\r\nContent-Type: text/plain; charset=UTF-8"); if (!$sent) error_log('Mail transport reported failure.'); return $sent; }
    catch (Throwable $e) { error_log('Mail transport failed.'); return false; }
}

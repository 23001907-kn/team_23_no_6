<?php
declare(strict_types=1);
require_once __DIR__.'/../common/mail.php';
class AccountModel {
    public function __construct(private PDO $db) {}
    public function requestReset(string $email): void {
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>100) throw new ApiException(422,'Email không hợp lệ.',['email'=>'Email không hợp lệ.']);
        $q=$this->db->prepare('UPDATE users SET reset_requested=1,reset_requested_at=NOW() WHERE email=? AND status=1'); $q->execute([$email]);
    }
    public function activate(string $token): void {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new ApiException(422,'Liên kết kích hoạt không hợp lệ.');
        $q=$this->db->prepare("UPDATE users SET status=1,activation_token='',token_expired=NULL WHERE activation_token=? AND status=0 AND token_expired>=NOW()"); $q->execute([$token]);
        if ($q->rowCount()!==1) {
            $q=$this->db->prepare('SELECT token_expired FROM users WHERE activation_token=? AND status=0'); $q->execute([$token]);
            if ($q->fetchColumn()) throw new ApiException(422,'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.');
            throw new ApiException(422,'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
        }
    }
    public function changePassword(int $id, string $current, string $new): void {
        if ($new==='') throw new ApiException(422,'Hãy nhập mật khẩu mới.',['password'=>'Hãy nhập mật khẩu mới.']);
        if (strlen($new)<8 || strlen($new)>32) throw new ApiException(422,'Mật khẩu từ 8 đến 32 ký tự.',['password'=>'Mật khẩu từ 8 đến 32 ký tự.']);
        if (!preg_match('/[a-zA-Z]/',$new) || !preg_match('/[0-9]/',$new)) throw new ApiException(422,'Mật khẩu phải có cả chữ và số.',['password'=>'Mật khẩu phải có cả chữ và số.']);
        $q=$this->db->prepare('SELECT password FROM users WHERE id=? AND status=1'); $q->execute([$id]); $hash=$q->fetchColumn();
        if (!$hash || !password_verify($current,$hash)) throw new ApiException(422,'Mật khẩu hiện tại không đúng.');
        if (password_verify($new,$hash)) throw new ApiException(422,'Mật khẩu mới phải khác mật khẩu hiện tại.');
        $q=$this->db->prepare('UPDATE users SET password=? WHERE id=? AND password=? AND status=1'); $q->execute([password_hash($new,PASSWORD_DEFAULT),$id,$hash]);
        if ($q->rowCount()!==1) throw new ApiException(409,'Thông tin đã thay đổi, vui lòng thử lại.');
    }
}

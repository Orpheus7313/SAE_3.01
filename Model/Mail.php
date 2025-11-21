<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

class Mail {

    private PHPMailer $mail;

    public function __construct() {

        $this->mail = new PHPMailer(true);

        // Config SMTP
        $this->mail->isSMTP();
        $this->mail->Host = 'smtp.gmail.com';
        $this->mail->SMTPAuth = true;
        $this->mail->Username = 'u7456313258@gmail.com';
        $this->mail->Password = 'ndmdbeyupwyygrdc';
        $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $this->mail->Port = 465;

        $this->mail->CharSet = 'UTF-8';
        $this->mail->isHTML(true);
        $this->mail->setFrom('u7456313258@gmail.com', 'NoReply');
    }

    public function to(string $email): self {
        $this->mail->clearAddresses();
        $this->mail->addAddress($email);
        return $this;
    }

    public function subject(string $subject): self {
        $this->mail->Subject = $subject;
        return $this;
    }

    public function body(string $html): self {
        $this->mail->Body = $html;
        return $this;
    }

    public function attachImage(string $path, string $cid): self {
        $this->mail->addEmbeddedImage($path, $cid);
        return $this;
    }

    public function attachFile(string $path): self {
        $this->mail->addAttachment($path);
        return $this;
    }

    public function send(): bool {
        try {
            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Erreur mail : " . $this->mail->ErrorInfo);
            return false;
        }
    }
}

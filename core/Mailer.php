<?php

class Mailer
{
    private array $config;

    public function __construct()
    {
        $this->config = (require __DIR__ . '/../config/config.php')['mail'] ?? [];
    }

    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        if (empty($this->config['enabled'])) {
            // Disabled in config; treat as sent for local dev
            return true;
        }

        // Prefer PHPMailer if installed via Composer
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($autoload)) {
            return false;
        }
        require_once $autoload;

        if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
            return false;
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = (string)$this->config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = (string)$this->config['smtp_username'];
            $mail->Password = (string)$this->config['smtp_password'];
            $mail->Port = (int)$this->config['smtp_port'];
            $enc = (string)($this->config['smtp_encryption'] ?? 'tls');
            $mail->SMTPSecure = $enc === 'ssl'
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;

            $mail->setFrom((string)$this->config['from_email'], (string)$this->config['from_name']);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;

            return $mail->send();
        } catch (\Throwable $e) {
            return false;
        }
    }
}


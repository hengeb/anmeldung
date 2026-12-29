<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Config;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

final readonly class SmtpMailer implements Mailer
{
    public function __construct(private Config $config)
    {
    }

    public function send(Mail $mail): bool
    {
        $settings = $this->config->mail;
        $mailer = new PHPMailer(true);
        try {
            $mailer->isSMTP();
            $mailer->Host = $settings['host'];
            $mailer->Port = $settings['port'];
            $mailer->SMTPSecure = $settings['encryption'];
            $mailer->SMTPAutoTLS = $settings['encryption'] !== '';
            $mailer->SMTPAuth = $settings['user'] !== '';
            $mailer->Username = $settings['user'];
            $mailer->Password = $settings['password'];
            $mailer->Timeout = 15;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->XMailer = ' ';
            $mailer->setFrom($settings['from'], $settings['from_name']);
            $mailer->addReplyTo($settings['reply_to'] ?: $settings['from']);
            $mailer->addAddress($mail->to);
            $mailer->addCustomHeader('Auto-Submitted', 'auto-generated');
            $mailer->Subject = $mail->subject;
            $mailer->isHTML();
            $mailer->Body = $mail->html;
            $mailer->AltBody = $mail->text;

            return $mailer->send();
        } catch (Exception $error) {
            // The message may contain the recipient, so log only the type of failure.
            error_log('Anmeldung: mail could not be sent (SMTP ' . $mailer->getSMTPInstance()->getError()['smtp_code'] . ')');

            return false;
        }
    }
}

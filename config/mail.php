<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

function getMailConfig(): array
{
    $defaults = [
        'mode'       => getenv('MAIL_MODE') ?: 'log',
        'host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
        'port'       => (int) (getenv('SMTP_PORT') ?: 587),
        'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
        'username'   => getenv('SMTP_USER') ?: '',
        'password'   => getenv('SMTP_PASS') ?: '', 
        'from_email' => getenv('MAIL_FROM_EMAIL') ?: '',
        'from_name'  => getenv('MAIL_FROM_NAME') ?: 'Teyvat Travel Services',
        'reply_to'   => getenv('MAIL_REPLY_TO') ?: '',
        'timeout'    => 10,
        'log_path'   => __DIR__ . '/../logs/mail.log',
    ];

    $localFile = __DIR__ . '/mail.local.php';
    if (is_file($localFile)) {
        $overrides = require $localFile;
        if (is_array($overrides)) {
            $defaults = array_merge($defaults, $overrides);
        }
    }

    if ($defaults['from_email'] === '' && $defaults['username'] !== '') {
        $defaults['from_email'] = $defaults['username'];
    }

    return $defaults;
}

function loadPhpMailer(): bool
{
    if (class_exists(PHPMailer::class)) {
        return true;
    }

    $composerAutoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($composerAutoload)) {
        require_once $composerAutoload;
        if (class_exists(PHPMailer::class)) {
            return true;
        }
    }

    $manualDir = __DIR__ . '/../libs/PHPMailer/src';
    if (
        is_file($manualDir . '/Exception.php')
        && is_file($manualDir . '/PHPMailer.php')
        && is_file($manualDir . '/SMTP.php')
    ) {
        require_once $manualDir . '/Exception.php';
        require_once $manualDir . '/PHPMailer.php';
        require_once $manualDir . '/SMTP.php';
        return class_exists(PHPMailer::class);
    }

    return false;
}

function sanitizeEmailHeaderValue(string $value): string
{
    return trim(str_replace(["\r", "\n"], ' ', $value));
}

function buildTeyvatEmailHtml(string $eyebrow, string $heading, string $escapedBodyHtml): string
{
    $safeEyebrow = htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8');
    $safeHeading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{$safeHeading}</title>
</head>
<body style="margin:0; padding:0; background-color:#F4F7FA; font-family:Arial, Helvetica, sans-serif; color:#1E293B;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F4F7FA; padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px; background-color:#FFFFFF; border:1px solid #C9D8E6; border-radius:10px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#173B61; padding:22px 28px; border-bottom:4px solid #F8DF94;">
                            <div style="font-size:11px; letter-spacing:1.4px; text-transform:uppercase; color:#F8DF94; font-weight:700; margin-bottom:4px;">{$safeEyebrow}</div>
                            <div style="font-size:20px; color:#FFFFFF; font-weight:700;">{$safeHeading}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px; font-size:14px; line-height:1.6; color:#334155;">
                            {$escapedBodyHtml}
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#F8FAFC; padding:16px 28px; border-top:1px solid #E2E8F0; font-size:12px; color:#64748B;">
                            Teyvat Travel Services · Please reply to this email if you have any follow-up questions.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
}

function sendAgencyEmail(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody
): array {
    $config      = getMailConfig();
    $mode        = strtolower((string) $config['mode']);
    $cleanTo     = trim($toEmail);
    $cleanName   = sanitizeEmailHeaderValue($toName);
    $cleanSubj   = sanitizeEmailHeaderValue($subject);

    if (!filter_var($cleanTo, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'mode' => $mode, 'error' => 'Recipient email address is invalid.'];
    }

    if ($mode === 'log') {
        $logPath = (string) $config['log_path'];
        $logDir  = dirname($logPath);
        if (!is_dir($logDir) && !@mkdir($logDir, 0755, true) && !is_dir($logDir)) {
            return ['sent' => false, 'mode' => 'log', 'error' => 'Could not create logs directory.'];
        }

        $entry = str_repeat('=', 60) . "\n"
            . 'Date: ' . date('Y-m-d H:i:s') . "\n"
            . "To: {$cleanName} <{$cleanTo}>\n"
            . "Subject: {$cleanSubj}\n"
            . str_repeat('-', 60) . "\n"
            . $textBody . "\n\n";

        if (@file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX) === false) {
            return ['sent' => false, 'mode' => 'log', 'error' => 'Could not write to mail log file.'];
        }

        return ['sent' => true, 'mode' => 'log', 'error' => null];
    }

    if (!loadPhpMailer()) {
        return ['sent' => false, 'mode' => 'smtp', 'error' => 'PHPMailer is not installed.'];
    }

    if (empty($config['username']) || empty($config['password']) || empty($config['from_email'])) {
        return ['sent' => false, 'mode' => 'smtp', 'error' => 'SMTP credentials are not configured yet.'];
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = (string) $config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = (string) $config['username'];
        $mail->Password   = (string) $config['password'];
        $mail->Port       = (int) $config['port'];
        $mail->Timeout    = (int) $config['timeout'];
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;
        $mail->SMTPSecure = (strtolower((string) $config['encryption']) === 'ssl')
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;

        $mail->setFrom(
            trim((string) $config['from_email']),
            sanitizeEmailHeaderValue((string) $config['from_name'])
        );

        if (!empty($config['reply_to']) && filter_var((string) $config['reply_to'], FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo(
                trim((string) $config['reply_to']),
                sanitizeEmailHeaderValue((string) $config['from_name'])
            );
        }

        $mail->addAddress($cleanTo, $cleanName);
        $mail->isHTML(true);
        $mail->Subject = $cleanSubj;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody;

        $mail->send();
        return ['sent' => true, 'mode' => 'smtp', 'error' => null];
    } catch (MailException|\Throwable $e) {
        error_log('Agency email failed: ' . $e->getMessage());
        return ['sent' => false, 'mode' => 'smtp', 'error' => 'SMTP server rejected or failed to send the message.'];
    }
}
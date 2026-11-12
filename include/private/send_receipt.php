<?php
function sendReceipt(array $receipt): bool {
    try {
        $config = require __DIR__ . '/mail_config.php';
        foreach (['host', 'username', 'password', 'from_email'] as $key) {
            if (empty($config[$key])) throw new RuntimeException('SMTP configuration is incomplete');
        }
        require_once __DIR__ . '/PHPMailer/src/Exception.php';
        require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/PHPMailer/src/SMTP.php';
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = (int)$config['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        if (!in_array($config['encryption'], ['tls', 'ssl'], true)) throw new RuntimeException('Use TLS for SMTP');
        $mail->SMTPSecure = $config['encryption'];
        $mail->Timeout = 15;
        $mail->Timelimit = 20;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($receipt['email']);
        $mail->Subject = 'Your ticket receipt — ' . $receipt['ticket_id'];
        $b = $receipt['booking'];
        $rows = [
            'Ticket ID' => $receipt['ticket_id'], 'Purchased' => $receipt['purchased_at'],
            'From' => $b['from'], 'To' => $b['to'],
            'Departure' => journeyTime($b['departure'] ?? null),
            'Arrival' => journeyTime($b['arrival'] ?? null),
            'Duration' => isset($b['duration']) ? $b['duration'] . ' minutes' : 'Unavailable',
            'Total' => fareText($b),
        ];
        $html = '<h1>Thank you for your purchase</h1><p>Your ticket receipt</p><table cellpadding="8">';
        $text = "Thank you for your purchase\n\n";
        foreach ($rows as $label => $value) {
            $html .= '<tr><th align="left">' . e($label) . '</th><td>' . e($value) . '</td></tr>';
            $text .= $label . ': ' . $value . "\n";
        }
        $html .= '</table><h2>Journey details</h2>';
        foreach ($b['legs'] as $leg) {
            $line = ($leg['line'] ?? $leg['mode'] ?? 'Transport') . ': ' . ($leg['from'] ?? 'Unavailable') . ' → ' . ($leg['to'] ?? 'Unavailable');
            $html .= '<p>' . e($line) . '</p>';
            $text .= "\n" . $line;
        }
        $note = 'Keep your ticket ID safe so you can access or register your ticket.';
        $mail->isHTML(true);
        $mail->Body = '<!doctype html><html><body style="font-family:Arial,sans-serif;color:#222">' . $html . '<p>' . e($note) . '</p></body></html>';
        $mail->AltBody = $text . "\n\n" . $note;
        return $mail->send();
    } catch (Throwable $exception) {
        error_log('Receipt email failed: ' . $exception->getMessage());
        return false;
    }
}

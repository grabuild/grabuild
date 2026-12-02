<?php
declare(strict_types=1);

/**
 * Use the hosting account's native PHP mail transport.
 * This restores the original cPanel mail() delivery method and does not require SMTP credentials.
 */
function grabuild_mail_send(string $to, string $subject, string $body, string $headers = ''): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('Grabuild mail: invalid recipient address.');
        return false;
    }
    return @mail($to, $subject, $body, $headers);
}

/**
 * Send a simple, responsive Grabuild HTML email with a plain-text fallback.
 * The logo image is hosted on Grabuild's own website.
 */
function grabuild_send_email(
    string $to,
    string $subject,
    string $name,
    string $eyebrow,
    string $heading,
    string $intro,
    array $details = [],
    ?string $buttonLabel = null,
    ?string $buttonUrl = null,
    string $footerNote = 'This is an automated message from Grabuild.'
): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $logo = 'https://grabuild.com/img/GRABUILD.COM.png';
    // Keep the logo as the main brand element; use a restrained status colour for the email label and action.
    $badgeBg = '#EEF1F7';
    $badgeColor = '#46516A';
    $actionBg = '#29283A';
    if (stripos($eyebrow, 'RECEIVED') !== false) { $badgeBg = '#EAF2FF'; $badgeColor = '#2457A6'; $actionBg = '#315FAD'; }
    elseif (stripos($eyebrow, 'REVIEW') !== false) { $badgeBg = '#FFF4DF'; $badgeColor = '#94600B'; $actionBg = '#A66D16'; }
    elseif (stripos($eyebrow, 'READY') !== false) { $badgeBg = '#E8F6ED'; $badgeColor = '#187342'; $actionBg = '#21834D'; }
    elseif (stripos($eyebrow, 'REGISTRATION') !== false) { $badgeBg = '#F0ECFA'; $badgeColor = '#624A9B'; $actionBg = '#624A9B'; }
    $safeName = $escape($name !== '' ? $name : 'there');
    $badge = '<span style="display:inline-block;padding:7px 11px;border-radius:20px;background:' . $badgeBg . ';color:' . $badgeColor . ';font-size:11px;font-weight:700;letter-spacing:1px;">' . $escape($eyebrow) . '</span>';

    $plain = "Hello " . ($name !== '' ? $name : 'there') . ",\n\n" . $intro . "\n\n";
    foreach ($details as $label => $value) {
        $plain .= $label . ': ' . $value . "\n";
    }
    if ($buttonLabel && $buttonUrl) $plain .= "\n" . $buttonLabel . ": " . $buttonUrl . "\n";
    $plain .= "\n" . $footerNote . "\n\nGrabuild\nhttps://grabuild.com/";

    $detailRows = '';
    foreach ($details as $label => $value) {
        $detailRows .= '<tr><td style="padding:10px 12px;border-bottom:1px solid #ECECF0;color:#777783;font-size:13px;">' . $escape((string)$label) . '</td><td align="right" style="padding:10px 12px;border-bottom:1px solid #ECECF0;color:#29283A;font-size:13px;font-weight:600;word-break:break-word;">' . $escape((string)$value) . '</td></tr>';
    }
    $button = '';
    if ($buttonLabel && $buttonUrl && filter_var($buttonUrl, FILTER_VALIDATE_URL)) {
        $button = '<tr><td align="center" style="padding:24px 28px 10px;"><a href="' . $escape($buttonUrl) . '" style="display:inline-block;background:' . $actionBg . ';color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;padding:14px 24px;border-radius:7px;">' . $escape($buttonLabel) . '</a></td></tr>';
    }

    $html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:24px 10px;background:#F3F4F6;font-family:Arial,Helvetica,sans-serif;color:#29283A;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center">'
        . '<table role="presentation" width="580" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:580px;background:#FFFFFF;border:1px solid #E4E5E9;border-radius:12px;overflow:hidden;">'
        . '<tr><td style="padding:24px 28px;border-bottom:1px solid #ECECF0;background:#FFFFFF;"><img src="' . $logo . '" width="175" alt="Grabuild" style="display:block;width:175px;max-width:100%;height:auto;border:0;"></td></tr>'
        . '<tr><td style="padding:30px 28px 12px;">' . $badge
        . '<h1 style="margin:16px 0 14px;font-size:25px;line-height:1.3;color:#29283A;">' . $escape($heading) . '</h1>'
        . '<p style="margin:0 0 12px;font-size:15px;line-height:1.7;color:#4E4E5A;">Hello ' . $safeName . ',</p>'
        . '<p style="margin:0;font-size:15px;line-height:1.7;color:#4E4E5A;">' . $escape($intro) . '</p></td></tr>'
        . ($detailRows !== '' ? '<tr><td style="padding:18px 28px 8px;"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#F7F7F9;border:1px solid #ECECF0;border-radius:8px;">' . $detailRows . '</table></td></tr>' : '')
        . $button
        . '<tr><td style="padding:24px 28px 26px;"><p style="margin:0;font-size:13px;line-height:1.7;color:#777783;">' . $escape($footerNote) . '</p></td></tr>'
        . '<tr><td style="padding:18px 28px;background:#F7F7F9;border-top:1px solid #ECECF0;"><div style="font-size:13px;font-weight:700;color:#29283A;">Grabuild</div><div style="margin-top:5px;font-size:12px;line-height:1.7;color:#777783;"><a href="https://grabuild.com/" style="color:#555563;text-decoration:underline;">grabuild.com</a> &nbsp;|&nbsp; <a href="mailto:support@grabuild.com" style="color:#555563;text-decoration:underline;">support@grabuild.com</a></div></td></tr>'
        . '</table></td></tr></table></body></html>';

    $boundary = 'grabuild_alt_' . bin2hex(random_bytes(12));
    $headers = "From: Grabuild <support@grabuild.com>\r\n"
        . "Reply-To: support@grabuild.com\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: multipart/alternative; boundary=\"" . $boundary . "\"";
    $message = "--" . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
        . $plain . "\r\n--" . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
        . $html . "\r\n--" . $boundary . "--";
    return grabuild_mail_send($to, $subject, $message, $headers);
}

<?php
/**
 * Composición de los mensajes del formulario de contacto:
 * cabeceras MIME, versión HTML y versión en texto plano.
 */

declare(strict_types=1);

/** Codifica una cabecera con caracteres no ASCII (RFC 2047). */
function las_header_encode(string $value): string
{
    $value = las_strip_crlf($value);
    if (preg_match('//u', $value) === 1 && !preg_match('/[^\x20-\x7E]/', $value)) {
        return $value;
    }
    return '=?UTF-8?B?' . base64_encode($value) . '?=';
}

/** Impide la inyección de cabeceras a través de los datos del formulario. */
function las_strip_crlf(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
}

/** "Nombre" <correo@dominio> con el nombre codificado si hace falta. */
function las_address(string $email, string $name = ''): string
{
    $email = las_strip_crlf($email);
    if ($name === '') {
        return $email;
    }
    return sprintf('%s <%s>', las_header_encode($name), $email);
}

/**
 * Ensambla un mensaje multipart/alternative (texto + HTML).
 *
 * @param array<string,string> $headers Cabeceras adicionales ya formateadas.
 */
function las_build_message(array $headers, string $subject, string $text, string $html): string
{
    $boundary = 'las-' . bin2hex(random_bytes(12));

    $base = [
        'MIME-Version' => '1.0',
        'Date'         => date('r'),
        'Message-ID'   => sprintf('<%s@%s>', bin2hex(random_bytes(12)),
                              $_SERVER['SERVER_NAME'] ?? 'latamaero.ae'),
        'Subject'      => las_header_encode($subject),
        'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
    ];

    $lines = [];
    foreach (array_merge($headers, $base) as $name => $value) {
        $lines[] = $name . ': ' . $value;
    }

    $body = [
        '',
        'Este mensaje usa varios formatos. / This message uses multiple formats.',
        '',
        '--' . $boundary,
        'Content-Type: text/plain; charset="UTF-8"',
        'Content-Transfer-Encoding: base64',
        '',
        chunk_split(base64_encode($text), 76, "\r\n"),
        '--' . $boundary,
        'Content-Type: text/html; charset="UTF-8"',
        'Content-Transfer-Encoding: base64',
        '',
        chunk_split(base64_encode($html), 76, "\r\n"),
        '--' . $boundary . '--',
        '',
    ];

    return implode("\r\n", $lines) . "\r\n" . implode("\r\n", $body);
}

// --------------------------------------------------------------------------
// Aviso interno: el mensaje que recibe el equipo
// --------------------------------------------------------------------------

/**
 * @param array<string,string> $fields Etiqueta visible => valor.
 * @param array<string,string> $meta   Datos técnicos (fecha, IP, página).
 */
function las_internal_html(array $fields, array $meta, string $lang): string
{
    $t = $lang === 'en'
        ? ['title' => 'New website enquiry', 'sub' => 'Contact form', 'meta' => 'Submission details']
        : ['title' => 'Nueva consulta desde el sitio web', 'sub' => 'Formulario de contacto', 'meta' => 'Datos del envío'];

    $rows = '';
    foreach ($fields as $label => $value) {
        if ($value === '') {
            continue;
        }
        $rows .= '<tr>'
            . '<td style="padding:12px 16px;border-bottom:1px solid #e4e4e6;font-family:Arial,Helvetica,sans-serif;'
            . 'font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:#5d5d60;white-space:nowrap;'
            . 'vertical-align:top;">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td style="padding:12px 16px;border-bottom:1px solid #e4e4e6;font-family:Arial,Helvetica,sans-serif;'
            . 'font-size:15px;line-height:1.5;color:#16202e;">' . nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')) . '</td>'
            . '</tr>';
    }

    $metaRows = '';
    foreach ($meta as $label => $value) {
        $metaRows .= '<tr>'
            . '<td style="padding:3px 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#7a7a7d;'
            . 'white-space:nowrap;">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '&nbsp;&nbsp;</td>'
            . '<td style="padding:3px 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#7a7a7d;">'
            . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</td>'
            . '</tr>';
    }

    return '<!DOCTYPE html><html><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f4f4f2;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f2;">'
        . '<tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dcdcde;">'

        . '<tr><td style="background:#011a3a;padding:22px 24px;">'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:.18em;'
        . 'text-transform:uppercase;color:#e8a33d;">Latam Aero Services</div>'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:20px;font-weight:bold;color:#ffffff;'
        . 'padding-top:6px;">' . htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8') . '</div>'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:rgba(255,255,255,.65);'
        . 'padding-top:2px;">' . htmlspecialchars($t['sub'], ENT_QUOTES, 'UTF-8') . '</div>'
        . '</td></tr>'

        . '<tr><td style="padding:8px 8px 0;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rows . '</table>'
        . '</td></tr>'

        . '<tr><td style="padding:20px 24px 24px;">'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:.06em;'
        . 'text-transform:uppercase;color:#7a7a7d;padding-bottom:6px;">'
        . htmlspecialchars($t['meta'], ENT_QUOTES, 'UTF-8') . '</div>'
        . '<table role="presentation" cellpadding="0" cellspacing="0">' . $metaRows . '</table>'
        . '</td></tr>'

        . '</table></td></tr></table></body></html>';
}

/**
 * @param array<string,string> $fields
 * @param array<string,string> $meta
 */
function las_internal_text(array $fields, array $meta, string $lang): string
{
    $out = $lang === 'en'
        ? "NEW WEBSITE ENQUIRY — Latam Aero Services\n\n"
        : "NUEVA CONSULTA DESDE EL SITIO WEB — Latam Aero Services\n\n";
    foreach ($fields as $label => $value) {
        if ($value !== '') {
            $out .= $label . ":\n" . $value . "\n\n";
        }
    }
    $out .= str_repeat('-', 48) . "\n";
    foreach ($meta as $label => $value) {
        $out .= $label . ': ' . $value . "\n";
    }
    return $out;
}

// --------------------------------------------------------------------------
// Acuse de recibo para quien rellena el formulario
// --------------------------------------------------------------------------

function las_ack_html(string $name, string $message, string $lang, string $replyTo): string
{
    $t = $lang === 'en' ? [
        'title' => 'We have received your message',
        'hi'    => 'Hello',
        'body'  => 'Thank you for contacting Latam Aero Services. We have received your enquiry '
                 . 'and a specialist will get back to you within 24 hours to schedule a meeting, '
                 . 'either in person or online.',
        'copy'  => 'Copy of your message',
        'sign'  => 'Latam Aero Services — end-to-end aviation solutions for Latin America',
        'norep' => 'This is an automatic confirmation. To reply, write to ',
    ] : [
        'title' => 'Hemos recibido su mensaje',
        'hi'    => 'Estimado/a',
        'body'  => 'Gracias por escribir a Latam Aero Services. Hemos recibido su consulta y un '
                 . 'especialista le responderá en un plazo de 24 horas para agendar una reunión, '
                 . 'presencial o virtual.',
        'copy'  => 'Copia de su mensaje',
        'sign'  => 'Latam Aero Services — soluciones aeronáuticas integrales para América Latina',
        'norep' => 'Esta es una confirmación automática. Para respondernos, escriba a ',
    ];

    $esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

    return '<!DOCTYPE html><html><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $esc($t['title']) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f4f4f2;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f2;">'
        . '<tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dcdcde;">'

        . '<tr><td style="background:#011a3a;padding:26px 24px;">'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:.18em;'
        . 'text-transform:uppercase;color:#e8a33d;">Latam Aero Services</div>'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:bold;color:#ffffff;'
        . 'padding-top:8px;">' . $esc($t['title']) . '</div></td></tr>'

        . '<tr><td style="padding:26px 24px 8px;font-family:Arial,Helvetica,sans-serif;font-size:15px;'
        . 'line-height:1.65;color:#16202e;">'
        . '<p style="margin:0 0 14px;">' . $esc($t['hi']) . ' ' . $esc($name) . ',</p>'
        . '<p style="margin:0 0 20px;">' . $esc($t['body']) . '</p></td></tr>'

        . '<tr><td style="padding:0 24px 22px;">'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:.06em;'
        . 'text-transform:uppercase;color:#7a7a7d;padding-bottom:8px;">' . $esc($t['copy']) . '</div>'
        . '<div style="border-left:3px solid #e8a33d;padding:4px 0 4px 14px;font-family:Arial,Helvetica,sans-serif;'
        . 'font-size:14px;line-height:1.6;color:#5d5d60;">' . nl2br($esc($message)) . '</div></td></tr>'

        . '<tr><td style="background:#f4f4f2;border-top:1px solid #dcdcde;padding:18px 24px;'
        . 'font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.6;color:#7a7a7d;">'
        . $esc($t['sign']) . '<br>' . $esc($t['norep'])
        . '<a href="mailto:' . $esc($replyTo) . '" style="color:#2b446e;">' . $esc($replyTo) . '</a>.'
        . '</td></tr>'

        . '</table></td></tr></table></body></html>';
}

function las_ack_text(string $name, string $message, string $lang, string $replyTo): string
{
    if ($lang === 'en') {
        return "Hello $name,\n\n"
            . "Thank you for contacting Latam Aero Services. We have received your enquiry and a "
            . "specialist will get back to you within 24 hours to schedule a meeting, either in "
            . "person or online.\n\n"
            . "COPY OF YOUR MESSAGE\n$message\n\n"
            . str_repeat('-', 48) . "\n"
            . "Latam Aero Services — end-to-end aviation solutions for Latin America\n"
            . "This is an automatic confirmation. To reply, write to $replyTo.\n";
    }
    return "Estimado/a $name:\n\n"
        . "Gracias por escribir a Latam Aero Services. Hemos recibido su consulta y un especialista "
        . "le responderá en un plazo de 24 horas para agendar una reunión, presencial o virtual.\n\n"
        . "COPIA DE SU MENSAJE\n$message\n\n"
        . str_repeat('-', 48) . "\n"
        . "Latam Aero Services — soluciones aeronáuticas integrales para América Latina\n"
        . "Esta es una confirmación automática. Para respondernos, escriba a $replyTo.\n";
}

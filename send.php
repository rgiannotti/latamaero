<?php
/**
 * Endpoint del formulario de contacto de Latam Aero Services.
 *
 * Recibe el POST del formulario, envía el aviso interno en HTML a la dirección
 * configurada y un acuse de recibo a quien lo rellena. Responde JSON cuando la
 * petición viene por fetch, y una página de confirmación cuando el visitante
 * tiene JavaScript desactivado.
 *
 * Las credenciales NO están aquí: se leen de las-config.php, que debe quedar
 * fuera del directorio público. Ver las-config.example.php.
 */

declare(strict_types=1);

require __DIR__ . '/lib/smtp.php';
require __DIR__ . '/lib/mail.php';

mb_internal_encoding('UTF-8');

const LAS_MAX_LEN = [
    'nombre' => 120, 'organizacion' => 160, 'cargo' => 120, 'pais' => 80,
    'email'  => 190, 'telefono' => 40, 'interes' => 120, 'mensaje' => 5000,
];

// --------------------------------------------------------------- utilidades

function las_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $candidates = [
        dirname(__DIR__) . '/las-config.php',   // recomendado: fuera del public_html
        __DIR__ . '/las-config.php',            // alternativa, protegida por .htaccess
    ];
    foreach ($candidates as $path) {
        if (is_readable($path)) {
            /** @var array $loaded */
            $loaded = require $path;
            $config = $loaded;
            return $config;
        }
    }

    // Último recurso: variables de entorno.
    $config = [
        'smtp_host' => getenv('LAS_SMTP_HOST') ?: '',
        'smtp_port' => (int) (getenv('LAS_SMTP_PORT') ?: 465),
        'smtp_user' => getenv('LAS_SMTP_USER') ?: '',
        'smtp_pass' => getenv('LAS_SMTP_PASS') ?: '',
        'from_email' => getenv('LAS_FROM_EMAIL') ?: '',
        'from_name'  => getenv('LAS_FROM_NAME') ?: 'LATAM Aero Services',
        'to_email'   => getenv('LAS_TO_EMAIL') ?: '',
        'send_ack'   => true,
        'storage'    => sys_get_temp_dir(),
    ];
    return $config;
}

function las_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function las_is_ajax(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
        || str_contains($accept, 'application/json');
}

/**
 * Límite por IP con un contador en disco. Devuelve true si aún hay margen.
 */
function las_rate_ok(string $bucket, int $max, int $window): bool
{
    $dir = las_config()['storage'] ?? sys_get_temp_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return true;   // sin almacenamiento no se bloquea el envío
    }

    $file = rtrim($dir, '/') . '/las-rate-' . hash('sha256', $bucket . '|' . las_client_ip()) . '.json';
    $now = time();
    $hits = [];

    $fh = @fopen($file, 'c+');
    if ($fh === false) {
        return true;
    }
    if (flock($fh, LOCK_EX)) {
        $raw = stream_get_contents($fh);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $hits = array_values(array_filter($decoded, static fn($t) => is_int($t) && $t > $now - $window));
            }
        }
        $allowed = count($hits) < $max;
        if ($allowed) {
            $hits[] = $now;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($hits));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        return $allowed;
    }
    fclose($fh);
    return true;
}

/** @param array<string,string> $extra */
function las_respond(bool $ok, string $message, int $status, string $lang, array $extra = []): never
{
    http_response_code($status);

    if (las_is_ajax()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Sin JavaScript: se devuelve una página de confirmación con el estilo del sitio.
    $back = $lang === 'en' ? 'en/contact.html' : 'contacto.html';
    $backLabel = $lang === 'en' ? 'Back to the website' : 'Volver al sitio';
    $title = $ok
        ? ($lang === 'en' ? 'Message sent' : 'Mensaje enviado')
        : ($lang === 'en' ? 'Message not sent' : 'No se pudo enviar el mensaje');
    $esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $prefix = $lang === 'en' ? '' : '';

    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="' . $esc($lang) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex">'
        . '<title>' . $esc($title) . ' | Latam Aero Services</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
        . 'background:#f4f4f2;color:#16202e;font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;padding:24px}'
        . 'main{max-width:520px;background:#fff;border:1px solid #dcdcde;padding:40px}'
        . 'h1{font-size:24px;margin:0 0 12px;color:#011a3a}p{line-height:1.6;margin:0 0 24px;color:#5d5d60}'
        . 'a{display:inline-block;background:#011a3a;color:#fff;text-decoration:none;padding:12px 22px;'
        . 'text-transform:uppercase;letter-spacing:.06em;font-size:14px;font-weight:600}'
        . 'a:hover{background:#2b446e}</style></head><body><main>'
        . '<h1>' . $esc($title) . '</h1><p>' . $esc($message) . '</p>'
        . '<a href="' . $esc($prefix . $back) . '">' . $esc($backLabel) . '</a>'
        . '</main></body></html>';
    exit;
}

// ------------------------------------------------------------------ proceso

$lang = (($_POST['lang'] ?? '') === 'en') ? 'en' : 'es';

$T = $lang === 'en' ? [
    'method'   => 'Invalid request method.',
    'missing'  => 'Please complete the required fields: name, email and message.',
    'bademail' => 'Please check the email address.',
    'rate'     => 'Too many submissions from this connection. Please try again later.',
    'config'   => 'The contact form is not configured yet. Please write to us directly.',
    'smtp'     => 'The message could not be sent right now. Please write to us directly.',
    'ok'       => 'Thank you. Your message has been sent and we will reply within 24 hours.',
    'subject'  => 'Website enquiry',
    'ackSubj'  => 'We have received your message — Latam Aero Services',
    'labels'   => [
        'nombre' => 'Full name', 'organizacion' => 'Organization', 'cargo' => 'Role',
        'pais' => 'Country', 'email' => 'Email', 'telefono' => 'Phone',
        'interes' => 'Area of interest', 'mensaje' => 'Message',
    ],
    'meta'     => ['date' => 'Date', 'page' => 'Page', 'ip' => 'IP', 'lang' => 'Language'],
] : [
    'method'   => 'Método de petición no válido.',
    'missing'  => 'Complete los campos obligatorios: nombre, correo y mensaje.',
    'bademail' => 'Revise la dirección de correo electrónico.',
    'rate'     => 'Demasiados envíos desde esta conexión. Inténtelo de nuevo más tarde.',
    'config'   => 'El formulario aún no está configurado. Escríbanos directamente por correo.',
    'smtp'     => 'No se pudo enviar el mensaje en este momento. Escríbanos directamente por correo.',
    'ok'       => 'Gracias. Su mensaje ha sido enviado y le responderemos en un plazo de 24 horas.',
    'subject'  => 'Consulta desde el sitio web',
    'ackSubj'  => 'Hemos recibido su mensaje — Latam Aero Services',
    'labels'   => [
        'nombre' => 'Nombre completo', 'organizacion' => 'Organización', 'cargo' => 'Cargo',
        'pais' => 'País', 'email' => 'Correo electrónico', 'telefono' => 'Teléfono',
        'interes' => 'Área de interés', 'mensaje' => 'Mensaje',
    ],
    'meta'     => ['date' => 'Fecha', 'page' => 'Página', 'ip' => 'IP', 'lang' => 'Idioma'],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    las_respond(false, $T['method'], 405, $lang);
}

// Trampa para robots: campo oculto que una persona nunca rellena.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    las_respond(true, $T['ok'], 200, $lang);   // se acepta en silencio y no se envía nada
}

$data = [];
foreach (LAS_MAX_LEN as $field => $max) {
    $value = (string) ($_POST[$field] ?? '');
    $value = str_replace("\0", '', $value);
    $data[$field] = mb_substr(trim($value), 0, $max);
}

if ($data['nombre'] === '' || $data['email'] === '' || $data['mensaje'] === '') {
    las_respond(false, $T['missing'], 422, $lang);
}
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    las_respond(false, $T['bademail'], 422, $lang);
}

if (!las_rate_ok('send', 5, 3600)) {
    las_respond(false, $T['rate'], 429, $lang);
}

$cfg = las_config();
foreach (['smtp_host', 'smtp_user', 'smtp_pass', 'from_email', 'to_email'] as $key) {
    if (empty($cfg[$key])) {
        error_log('[las] falta la clave de configuración: ' . $key);
        las_respond(false, $T['config'], 500, $lang);
    }
}

$fields = [];
foreach ($T['labels'] as $key => $label) {
    $fields[$label] = $data[$key];
}
$meta = [
    $T['meta']['date'] => date('d/m/Y H:i') . ' (' . date_default_timezone_get() . ')',
    $T['meta']['page'] => las_strip_crlf((string) ($_POST['page'] ?? ($_SERVER['HTTP_REFERER'] ?? '—'))),
    $T['meta']['ip']   => las_client_ip(),
    $T['meta']['lang'] => strtoupper($lang),
];

$smtp = new LasSmtp(
    (string) $cfg['smtp_host'],
    (int) ($cfg['smtp_port'] ?? 465),
    (string) $cfg['smtp_user'],
    (string) $cfg['smtp_pass']
);

try {
    $smtp->connect();

    // 1. Aviso interno. El Reply-To apunta a quien escribe, para poder
    //    responderle directamente desde el cliente de correo.
    $internal = las_build_message(
        [
            'From'     => las_address((string) $cfg['from_email'], (string) ($cfg['from_name'] ?? '')),
            'To'       => las_address((string) $cfg['to_email']),
            'Reply-To' => las_address($data['email'], $data['nombre']),
        ],
        $T['subject'] . ' — ' . $data['nombre'],
        las_internal_text($fields, $meta, $lang),
        las_internal_html($fields, $meta, $lang)
    );
    $smtp->send((string) $cfg['from_email'], [(string) $cfg['to_email']], $internal);

    // 2. Acuse de recibo. Se limita aparte para que nadie pueda usar el
    //    servidor de correo como altavoz hacia terceros.
    if (!empty($cfg['send_ack']) && las_rate_ok('ack', 3, 3600)) {
        $ack = las_build_message(
            [
                'From'        => las_address((string) $cfg['from_email'], (string) ($cfg['from_name'] ?? '')),
                'To'          => las_address($data['email'], $data['nombre']),
                'Reply-To'    => las_address((string) $cfg['to_email']),
                'Auto-Submitted' => 'auto-replied',
            ],
            $T['ackSubj'],
            las_ack_text($data['nombre'], $data['mensaje'], $lang, (string) $cfg['to_email']),
            las_ack_html($data['nombre'], $data['mensaje'], $lang, (string) $cfg['to_email'])
        );
        try {
            $smtp->send((string) $cfg['from_email'], [$data['email']], $ack);
        } catch (LasSmtpError $e) {
            // El aviso interno ya salió: un fallo aquí no invalida el envío.
            error_log('[las] acuse de recibo no enviado: ' . $e->getMessage());
        }
    }

    $smtp->quit();
} catch (Throwable $e) {
    $smtp->quit();
    error_log('[las] fallo SMTP: ' . $e->getMessage());
    las_respond(false, $T['smtp'], 502, $lang);
}

las_respond(true, $T['ok'], 200, $lang);

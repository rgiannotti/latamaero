<?php
/**
 * Cliente SMTP mínimo sobre SSL implícito (puerto 465) con AUTH LOGIN.
 *
 * Sin dependencias: sólo sockets y openssl, presentes en cualquier PHP de
 * cPanel. Suficiente para el formulario de contacto del sitio; no pretende
 * cubrir todo el protocolo.
 */

declare(strict_types=1);

final class LasSmtpError extends RuntimeException {}

final class LasSmtp
{
    /** @var resource|null */
    private $sock = null;
    private string $host;
    private int $port;
    private string $user;
    private string $pass;
    private int $timeout;
    /** @var string[] Registro de la conversación, para diagnóstico. */
    private array $log = [];

    public function __construct(string $host, int $port, string $user, string $pass, int $timeout = 20)
    {
        $this->host = $host;
        $this->port = $port;
        $this->user = $user;
        $this->pass = $pass;
        $this->timeout = $timeout;
    }

    /** @return string[] */
    public function log(): array
    {
        return $this->log;
    }

    public function connect(): void
    {
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'SNI_enabled'       => true,
                'peer_name'         => $this->host,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client(
            sprintf('ssl://%s:%d', $this->host, $this->port),
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if ($sock === false) {
            throw new LasSmtpError(sprintf('No se pudo conectar a %s:%d — %s (%d)',
                $this->host, $this->port, $errstr, $errno));
        }

        $this->sock = $sock;
        stream_set_timeout($this->sock, $this->timeout);

        $this->expect([220], 'saludo del servidor');
        $this->command('EHLO ' . $this->heloName(), [250]);
        $this->authLogin();
    }

    /**
     * Envía un mensaje ya compuesto.
     *
     * @param string   $from       Dirección del sobre (MAIL FROM).
     * @param string[] $recipients Direcciones del sobre (RCPT TO).
     * @param string   $data       Cabeceras + cuerpo, separados por una línea en blanco.
     */
    public function send(string $from, array $recipients, string $data): void
    {
        if ($this->sock === null) {
            throw new LasSmtpError('SMTP: send() antes de connect()');
        }

        $this->command('MAIL FROM:<' . $from . '>', [250]);
        foreach ($recipients as $rcpt) {
            $this->command('RCPT TO:<' . $rcpt . '>', [250, 251]);
        }
        $this->command('DATA', [354]);

        // CRLF en todo el mensaje y "dot stuffing": una línea que empiece por
        // punto se duplica, porque un punto solo marca el final de los datos.
        $data = preg_replace('/\r\n|\r|\n/', "\r\n", $data);
        $data = preg_replace('/^\./m', '..', $data);

        $this->write($data . "\r\n.\r\n");
        $this->expect([250], 'cuerpo del mensaje');
    }

    public function quit(): void
    {
        if ($this->sock === null) {
            return;
        }
        try {
            $this->write("QUIT\r\n");
            $this->readReply();
        } catch (Throwable $e) {
            // Cerrar es lo único que importa aquí.
        }
        @fclose($this->sock);
        $this->sock = null;
    }

    // ------------------------------------------------------------------ //

    private function authLogin(): void
    {
        $this->command('AUTH LOGIN', [334]);
        $this->command(base64_encode($this->user), [334], '[usuario]');
        $this->command(base64_encode($this->pass), [235], '[contraseña]');
    }

    /**
     * @param int[] $expected
     */
    private function command(string $line, array $expected, ?string $logAs = null): string
    {
        $this->log[] = '> ' . ($logAs ?? $line);
        $this->write($line . "\r\n");
        return $this->expect($expected, $line);
    }

    private function write(string $payload): void
    {
        if ($this->sock === null) {
            throw new LasSmtpError('SMTP: socket cerrado');
        }
        $written = @fwrite($this->sock, $payload);
        if ($written === false || $written < strlen($payload)) {
            throw new LasSmtpError('SMTP: fallo al escribir en el socket');
        }
    }

    /**
     * @param int[] $expected
     */
    private function expect(array $expected, string $context): string
    {
        $reply = $this->readReply();
        $code = (int) substr($reply, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new LasSmtpError(sprintf(
                'SMTP: respuesta %d inesperada en "%s" (se esperaba %s) — %s',
                $code, $context, implode('/', $expected), trim($reply)
            ));
        }
        return $reply;
    }

    /** Lee una respuesta completa, incluidas las multilínea (250-…). */
    private function readReply(): string
    {
        if ($this->sock === null) {
            throw new LasSmtpError('SMTP: socket cerrado');
        }

        $reply = '';
        while (true) {
            $line = fgets($this->sock, 8192);
            if ($line === false) {
                $meta = stream_get_meta_data($this->sock);
                throw new LasSmtpError(!empty($meta['timed_out'])
                    ? 'SMTP: el servidor no respondió a tiempo'
                    : 'SMTP: la conexión se cerró inesperadamente');
            }
            $reply .= $line;
            // La última línea de una respuesta lleva un espacio tras el código.
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
            if (strlen($line) < 4) {
                break;
            }
        }
        $this->log[] = '< ' . trim($reply);
        return $reply;
    }

    private function heloName(): string
    {
        $name = $_SERVER['SERVER_NAME'] ?? '';
        if ($name === '' || !preg_match('/^[A-Za-z0-9.\-]+$/', $name)) {
            $name = 'localhost';
        }
        return $name;
    }
}

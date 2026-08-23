<?php
/**
 * Configuración del formulario de contacto.
 *
 * Copiar como las-config.php y colocarlo UN NIVEL POR ENCIMA del directorio
 * público (junto a public_html, no dentro). Así el archivo con la contraseña
 * nunca es accesible desde el navegador.
 *
 * Si el hosting no permite salir del directorio público, puede quedarse junto
 * a send.php: el .htaccess incluido bloquea su descarga.
 */

return [
    'smtp_host'  => 'mail.latamaero.ae',
    'smtp_port'  => 465,                        // SSL implícito
    'smtp_user'  => 'no-reply@latamaero.ae',
    'smtp_pass'  => 'PONER-AQUI-LA-CONTRASENA',

    'from_email' => 'no-reply@latamaero.ae',
    'from_name'  => 'LATAM Aero Services',
    'to_email'   => 'info@latamaero.ae',

    'send_ack'   => true,                       // acuse de recibo al remitente
    'storage'    => sys_get_temp_dir(),         // contadores del límite por IP
];

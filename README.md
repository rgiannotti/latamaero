# Latam Aero Services — sitio web

Sitio corporativo estático y bilingüe (ES/EN). HTML, CSS y un archivo JS: sin
framework, sin build obligatorio, sin dependencias en tiempo de ejecución.

## Ver el sitio en local

Los enlaces y recursos son relativos, así que basta con abrir `index.html` en el
navegador. Para que las rutas se comporten igual que en producción:

```bash
python3 -m http.server 8000     # luego http://localhost:8000/
```

## Publicar

Subir el contenido del repositorio tal cual a cualquier hosting estático
(Netlify, Vercel, GitHub Pages, S3, cPanel). No hace falta compilar nada.

Sí hacen falta `send.php`, `lib/`, `.htaccess` y el archivo de credenciales
`las-config.php` (ver más abajo). No es necesario subir `_canvas/`, `_ds/`,
`uploads/`, `tools/` ni `doc-content.txt`: son material de trabajo.

Antes de publicar, ajustar el dominio en `tools/build.py` (`BASE_URL`) y volver a
generar, o editar a mano las etiquetas `canonical`, `hreflang` y `og:url`, y
`sitemap.xml` / `robots.txt`. Ahora apuntan a `https://www.latamaeroservices.com`.

## Estructura

```
index.html, about-us.html, …         9 páginas en inglés (raíz)
es/index.html, es/quienes-somos.html 9 páginas en español
ds/styles.css                        sistema de diseño (tokens y componentes)
assets/css/site.css                  cabecera, pie, formulario y responsive
assets/css/hover.css                 estados :hover (generado, no editar)
assets/js/site.js                    menú móvil y envío del formulario
send.php                             endpoint que envía los correos
lib/smtp.php, lib/mail.php           cliente SMTP y plantillas de correo
las-config.example.php               plantilla de credenciales SMTP
assets/img/                          fotografías (JPG + WebP)
sitemap.xml, robots.txt
_canvas/                             artboards originales de Claude Design
_ds/                                 sistema de diseño Industry de referencia
tools/build.py                       conversor de _canvas/ al sitio
doc-content.txt                      copia aprobada ES/EN y metadatos SEO
```

### Idiomas

**El inglés es el idioma por defecto**: vive en la raíz, así que quien entra en
el dominio lo ve en inglés sin redirecciones ni JavaScript. El español está en
`/es/`. El `hreflang x-default` apunta al inglés.

Cada idioma tiene su propia URL, su `<title>` y su meta description, con
`hreflang` cruzado entre las dos versiones. El botón ES/EN de la cabecera enlaza
a la página equivalente en el otro idioma.

| English (raíz) | Español |
| --- | --- |
| `index.html` | `es/index.html` |
| `about-us.html` | `es/quienes-somos.html` |
| `solutions.html` | `es/soluciones.html` |
| `airspace-monetization.html` | `es/monetizacion-espacio-aereo.html` |
| `airport-technology.html` | `es/tecnologia-aeroportuaria.html` |
| `baggage-handling.html` | `es/sistemas-equipaje.html` |
| `ground-handling.html` | `es/servicios-en-tierra.html` |
| `why-us.html` | `es/por-que-elegirnos.html` |
| `contact.html` | `es/contacto.html` |

## Editar el sitio

Para cambios de contenido, editar directamente el `.html` correspondiente
**y su equivalente en el otro idioma**.

La cabecera y el pie están repetidos en las 18 páginas (es un sitio estático sin
plantillas). Si hay que tocarlos, conviene hacerlo en `tools/build.py`
(funciones `nav_html` y `footer_html`) y regenerar:

```bash
python3 tools/build.py
```

Ojo: regenerar **sobrescribe los 18 HTML** a partir de los artboards de
`_canvas/`. Cualquier edición hecha a mano en los `.html` se pierde. Si el sitio
ya se está manteniendo a mano, no conviene volver a ejecutarlo.

## Formulario de contacto

El formulario hace POST a `send.php`, que envía dos correos en HTML por SMTP:

1. **Aviso interno** a `info@latamaero.ae` con todos los campos. El `Reply-To`
   es la dirección de quien escribe, así que se le puede responder directamente.
2. **Acuse de recibo** a esa misma persona, en su idioma, con copia de su mensaje.

Con JavaScript se envía sin recargar la página; sin JavaScript funciona igual con
un POST normal y `send.php` devuelve una página de confirmación.

### Configuración (importante)

Las credenciales SMTP **no están en el repositorio**. Viven en `las-config.php`,
que hay que subir **un nivel por encima del directorio público**:

```
/home/USUARIO/las-config.php      <- credenciales, fuera de la web
/home/USUARIO/public_html/        <- el sitio (send.php, index.html, …)
```

`send.php` lo busca ahí primero, luego junto a sí mismo (el `.htaccess` incluido
bloquea su descarga en ese caso) y por último en variables de entorno. Hay una
plantilla en `las-config.example.php`.

Requisitos del hosting: PHP 7.4 o superior con `openssl` (estándar en cPanel).

### Protecciones

- Campo trampa oculto: si un robot lo rellena, se acepta en silencio sin enviar.
- Límite por IP: 5 envíos por hora, y 3 acuses de recibo por hora aparte, para
  que nadie pueda usar el servidor de correo para enviar mensajes a terceros.
- Longitud máxima por campo y limpieza de saltos de línea en las cabeceras.
- Los errores internos van al log del servidor, nunca a la respuesta.

## Pendientes conocidos

- **Fotografías**: son las imágenes de referencia generadas con IA del anexo 10
  de `doc-content.txt`. Conviene sustituirlas por fotografía propia o con
  licencia antes de publicar. Algunas conservan texto ilegible generado por la IA
  (rótulos en la fachada de la torre de control, letreros del panel de vuelos,
  librea del avión).
- **Datos de contacto**: el teléfono sigue como «por confirmar» en
  `contacto.html` / `en/contact.html`. Las oficinas figuran como Dubái y
  Venezuela, sin dirección postal.
- **Dominio**: `BASE_URL` sigue en `https://www.latamaeroservices.com`, pero el
  correo de contacto es `@latamaero.ae`. Si el dominio del sitio va a ser
  `latamaero.ae`, hay que cambiar `BASE_URL` en `tools/build.py` y regenerar:
  afecta a `canonical`, `hreflang`, `og:url`, `sitemap.xml` y `robots.txt`.

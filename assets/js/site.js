/* Latam Aero Services — comportamiento del sitio.
   Dos cosas: el menú de la cabecera en pantallas estrechas y el envío del
   formulario de contacto contra send.php sin recargar la página. Sin JS el
   formulario sigue funcionando: hace POST normal y send.php devuelve una
   página de confirmación. */
(function () {
  'use strict';

  /* ----------------------------------------------------------- menú móvil */
  var nav = document.querySelector('.las-nav');
  var burger = nav && nav.querySelector('.las-burger');
  var menu = nav && nav.querySelector('.las-menu');

  if (nav && burger && menu) {
    var setOpen = function (open) {
      nav.classList.toggle('is-open', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    burger.addEventListener('click', function () {
      setOpen(!nav.classList.contains('is-open'));
    });

    menu.addEventListener('click', function (e) {
      if (e.target.closest('a')) setOpen(false);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        setOpen(false);
        burger.focus();
      }
    });

    document.addEventListener('click', function (e) {
      if (nav.classList.contains('is-open') && !nav.contains(e.target)) setOpen(false);
    });

    // Al volver a ancho de escritorio el menú deja de estar plegado.
    window.addEventListener('resize', function () {
      if (window.innerWidth > 980) setOpen(false);
    });
  }

  /* --------------------------------------------------- formulario contacto */
  var form = document.getElementById('las-form');
  if (!form) return;

  var status = document.getElementById('las-form-status');
  var button = form.querySelector('button[type="submit"]');
  var lang = form.getAttribute('data-lang') === 'en' ? 'en' : 'es';
  var fallbackTo = form.getAttribute('data-mailto');

  var TXT = {
    es: {
      missing: 'Complete los campos obligatorios: nombre, correo y mensaje.',
      bademail: 'Revise la dirección de correo electrónico.',
      sending: 'Enviando…',
      sent: 'Gracias. Su mensaje ha sido enviado y le responderemos en un plazo de 24 horas.',
      failed: 'No se pudo enviar el mensaje. Escríbanos directamente a ',
      label: 'Enviar mensaje',
      sendingLabel: 'Enviando…'
    },
    en: {
      missing: 'Please complete the required fields: name, email and message.',
      bademail: 'Please check the email address.',
      sending: 'Sending…',
      sent: 'Thank you. Your message has been sent and we will reply within 24 hours.',
      failed: 'The message could not be sent. Please write to us directly at ',
      label: 'Send message',
      sendingLabel: 'Sending…'
    }
  }[lang];

  var say = function (msg, state) {
    if (!status) return;
    status.textContent = '';
    status.setAttribute('data-state', state || 'info');
    status.appendChild(document.createTextNode(msg));
  };

  var sayFailed = function () {
    if (!status) return;
    status.textContent = '';
    status.setAttribute('data-state', 'error');
    status.appendChild(document.createTextNode(TXT.failed));
    var a = document.createElement('a');
    a.href = 'mailto:' + fallbackTo;
    a.textContent = fallbackTo;
    status.appendChild(a);
    status.appendChild(document.createTextNode('.'));
  };

  var busy = function (on) {
    if (!button) return;
    button.disabled = on;
    button.style.opacity = on ? '0.6' : '';
    // El botón lleva las marcas de esquina como hijos: sólo se toca el texto.
    var last = button.lastChild;
    if (last && last.nodeType === 3) {
      last.nodeValue = on ? TXT.sendingLabel : TXT.label;
    }
  };

  form.addEventListener('submit', function (e) {
    // Sin fetch (navegador muy antiguo) se deja el envío normal del formulario.
    if (typeof window.fetch !== 'function' || typeof FormData !== 'function') return;

    e.preventDefault();

    var get = function (n) {
      var el = form.elements[n];
      return el ? String(el.value || '').trim() : '';
    };

    if (!get('nombre') || !get('email') || !get('mensaje')) {
      say(TXT.missing, 'error');
      var first = !get('nombre') ? 'nombre' : (!get('email') ? 'email' : 'mensaje');
      if (form.elements[first]) form.elements[first].focus();
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(get('email'))) {
      say(TXT.bademail, 'error');
      form.elements.email.focus();
      return;
    }

    busy(true);
    say(TXT.sending, 'info');

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
    })
      .then(function (r) {
        return r.json().then(function (d) { return { ok: r.ok, data: d }; });
      })
      .then(function (res) {
        busy(false);
        if (res.ok && res.data && res.data.ok) {
          say(res.data.message || TXT.sent, 'ok');
          form.reset();
        } else if (res.data && res.data.message) {
          say(res.data.message, 'error');
        } else {
          sayFailed();
        }
      })
      .catch(function () {
        busy(false);
        sayFailed();
      });
  });
})();

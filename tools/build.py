#!/usr/bin/env python3
"""HISTORICO - NO EJECUTAR.

Convertia los artboards .dc.html del canvas de Claude Design en un sitio
estatico normal: una pagina HTML por idioma, sin runtime, sin React.

Quedo obsoleto con la reestructuracion de agosto de 2026 (cuatro verticales ->
tres categorias de servicio). Describe el sitio anterior: si se ejecuta,
reescribe las 16 paginas servidas y resucita las paginas eliminadas
(airspace-monetization, airport-technology, baggage-handling, ground-handling),
las afirmaciones de cumplimiento OACI/IATA y las estadisticas de NavPass, que no
pueden publicarse. El HTML servido es la unica fuente de verdad; ver CLAUDE.md.
"""

raise SystemExit(__doc__)

import os
import re
from collections import OrderedDict

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, "_canvas")          # los .dc.html ya movidos aqui
BASE_URL = "https://www.latamaeroservices.com"

# ---------------------------------------------------------------- paginas ---
# src, slug es, slug en, nav key
PAGES = [
    ("Inicio",                   "index.html",                      "index.html",                  "home"),
    ("QuienesSomos",             "quienes-somos.html",              "about-us.html",               "about"),
    ("Soluciones",               "soluciones.html",                 "solutions.html",              "solutions"),
    ("MonetizacionEspacioAereo", "monetizacion-espacio-aereo.html", "airspace-monetization.html",  "solutions"),
    ("TecnologiaAeroportuaria",  "tecnologia-aeroportuaria.html",   "airport-technology.html",     "solutions"),
    ("SistemasEquipaje",         "sistemas-equipaje.html",          "baggage-handling.html",       "solutions"),
    ("ServiciosEnTierra",        "servicios-en-tierra.html",        "ground-handling.html",        "solutions"),
    ("PorQueElegirnos",          "por-que-elegirnos.html",          "why-us.html",                 "why"),
    ("Contacto",                 "contacto.html",                   "contact.html",                "contact"),
]
SLUG = {p[0]: {"es": p[1], "en": p[2]} for p in PAGES}
NAVKEY = {p[0]: p[3] for p in PAGES}

# titles y meta descriptions: seccion 9 de doc-content.txt donde existe
META = {
    "Inicio": {
        "es": ("Latam Aero Services | Soluciones aeronáuticas integrales para América Latina",
               "Monetización del espacio aéreo, tecnología aeroportuaria, sistemas de equipaje y servicios en tierra. Soluciones llave en mano con cumplimiento OACI e IATA."),
        "en": ("Latam Aero Services | End-to-End Aviation Solutions for Latin America",
               "Airspace monetization, airport technology, baggage handling systems and ground services. Turnkey solutions in full ICAO and IATA compliance."),
    },
    "MonetizacionEspacioAereo": {
        "es": ("Monetización del Espacio Aéreo | Tarifas de sobrevuelo sin inversión inicial",
               "Recaudación de tarifas de sobrevuelo con más de 99 % de precisión: vigilancia ADS-B y MLAT, facturación con IA y seguridad de nivel bancario. Sin costo para el Estado."),
        "en": ("Airspace Monetization | Overflight Fees with Zero Upfront Investment",
               "Overflight fee collection with 99%+ accuracy: ADS-B and MLAT surveillance, AI-powered billing and bank-grade security. No cost to the State."),
    },
    "TecnologiaAeroportuaria": {
        "es": ("Tecnología Aeroportuaria | FIDS, CUPPS, biometría y autoservicio",
               "Digitalice su terminal: información de vuelos, procesamiento común de pasajeros, kioscos self-service, biometría facial y gestión inteligente de recursos."),
        "en": ("Airport Technology | FIDS, CUPPS, Biometrics & Self-Service",
               "Digitalize your terminal: flight information, common-use passenger processing, self-service kiosks, facial biometrics and smart resource management."),
    },
    "SistemasEquipaje": {
        "es": ("Sistemas de Manejo de Equipaje | Automatización del check-in al avión",
               "Diseño, integración y mantenimiento de sistemas automatizados de equipaje de alta velocidad, con trazabilidad en tiempo real y soporte de ciclo de vida completo."),
        "en": ("Baggage Handling Systems | Automation from Check-in to Aircraft",
               "Design, integration and maintenance of high-speed automated baggage systems with real-time tracking and full lifecycle support."),
    },
    "ServiciosEnTierra": {
        "es": ("Servicios en Tierra | Rampa, pasajeros, carga y combustible",
               "Operaciones en tierra de misión crítica con estándares internacionales: servicios al pasajero, rampa, equipaje, carga aérea y abastecimiento."),
        "en": ("Ground Handling | Ramp, Passenger, Cargo & Fueling Services",
               "Mission-critical ground operations to international standards: passenger services, ramp, baggage, air cargo and fueling."),
    },
    # paginas sin entrada en la seccion 9: title del artboard + descripcion
    # derivada de la copia aprobada de esa misma pagina
    "QuienesSomos": {
        "es": ("Quiénes Somos | Latam Aero Services",
               "Consultoría estratégica, tecnología de última generación y proyectos llave en mano para gobiernos, autoridades aeronáuticas, aeropuertos y aerolíneas de América Latina."),
        "en": ("About Us | Latam Aero Services",
               "Strategic consulting, state-of-the-art technology and turnkey delivery for Latin American governments, civil aviation authorities, airports and airlines."),
    },
    "Soluciones": {
        "es": ("Soluciones | Latam Aero Services",
               "Cuatro líneas de servicio y un solo socio: monetización del espacio aéreo, tecnología aeroportuaria, sistemas de equipaje y servicios en tierra."),
        "en": ("Solutions | Latam Aero Services",
               "Four service lines, one partner: airspace monetization, airport technology, baggage handling systems and ground handling."),
    },
    "PorQueElegirnos": {
        "es": ("Por Qué Elegirnos | Latam Aero Services",
               "Modelo llave en mano, cumplimiento OACI e IATA y acompañamiento de largo plazo: los diferenciadores de Latam Aero Services."),
        "en": ("Why Us | Latam Aero Services",
               "A turnkey model, ICAO and IATA compliance and long-term partnership: what sets Latam Aero Services apart."),
    },
    "Contacto": {
        "es": ("Contacto | Latam Aero Services",
               "Escríbanos y un especialista de LAS le responderá en 24 horas para agendar una reunión presencial o virtual."),
        "en": ("Contact | Latam Aero Services",
               "Write to us and an LAS specialist will get back to you within 24 hours to schedule an in-person or virtual meeting."),
    },
}

# imagenes descargadas: fragmento de la url de origen -> nombre local
IMAGES = {
    "df8c7d3f": "hero-avion-atardecer",
    "6222b60e": "centro-operaciones",
    "cfee9d4d": "vigilancia-radar",
    "008909f6": "kioscos-biometria",
    "346aaddd": "clasificacion-equipaje",
    "ba760eb2": "operaciones-rampa",
    "368ab67e": "torre-control",
    "19961166": "pantallas-fids",
}

NAV_ITEMS = {
    "es": [("home", "Inicio"), ("about", "Quiénes Somos"), ("solutions", "Soluciones"),
           ("why", "Por Qué Elegirnos")],
    "en": [("home", "Home"), ("about", "About Us"), ("solutions", "Solutions"),
           ("why", "Why Us")],
}
KEY_SRC = {"home": "Inicio", "about": "QuienesSomos", "solutions": "Soluciones",
           "why": "PorQueElegirnos", "contact": "Contacto"}

SOLUTION_SRCS = ["MonetizacionEspacioAereo", "TecnologiaAeroportuaria",
                 "SistemasEquipaje", "ServiciosEnTierra"]
SOLUTION_LABELS = {
    "es": ["Monetización del Espacio Aéreo", "Tecnología Aeroportuaria",
           "Sistemas de Equipaje", "Servicios en Tierra"],
    "en": ["Airspace Monetization", "Airport Technology",
           "Baggage Handling Systems", "Ground Handling"],
}

T = {
    "es": {"contact": "Contacto", "skip": "Saltar al contenido", "menu": "Abrir menú",
           "site": "Sitio", "solutions": "Soluciones", "contact_col": "Contacto",
           "tagline": "Soluciones aeronáuticas integrales para América Latina, con pleno cumplimiento de la normativa OACI e IATA.",
           "rights": "© 2026 Latam Aero Services. Todos los derechos reservados.",
           "lang_label": "Idioma"},
    "en": {"contact": "Contact", "skip": "Skip to content", "menu": "Open menu",
           "site": "Site", "solutions": "Solutions", "contact_col": "Contact",
           "tagline": "End-to-end aviation solutions for Latin America, in full ICAO and IATA compliance.",
           "rights": "© 2026 Latam Aero Services. All rights reserved.",
           "lang_label": "Language"},
}

EMAIL = "info@latamaero.ae"

# reglas :hover generadas a partir de los atributos style-hover del canvas
HOVERS = OrderedDict()


def hover_class(decl):
    decl = " ".join(decl.split()).rstrip(";")
    if decl not in HOVERS:
        HOVERS[decl] = "hv%d" % (len(HOVERS) + 1)
    return HOVERS[decl]


# ------------------------------------------------------------- utilidades ---
def match_block(s, start, tag):
    """Devuelve (inicio_contenido, inicio_cierre, fin_cierre) del bloque <tag>
    que abre en `start`, contando anidamiento."""
    open_re = re.compile(r"<%s(?=[\s>/])" % tag, re.I)
    close_tag = "</%s>" % tag
    gt = s.index(">", start)
    depth = 1
    i = gt + 1
    while depth:
        nxt_open = open_re.search(s, i)
        nxt_close = s.find(close_tag, i)
        if nxt_close == -1:
            raise ValueError("sin cierre para <%s>" % tag)
        if nxt_open and nxt_open.start() < nxt_close:
            depth += 1
            i = nxt_open.end()
        else:
            depth -= 1
            i = nxt_close + len(close_tag)
    return gt + 1, i - len(close_tag), i


def resolve_sc_if(s, lang):
    """Conserva el contenido de los <sc-if> del idioma pedido y borra el resto."""
    out = []
    i = 0
    pat = re.compile(r'<sc-if\s+value="\{\{\s*is(Es|En)\s*\}\}"[^>]*>', re.I)
    while True:
        m = pat.search(s, i)
        if not m:
            out.append(s[i:])
            break
        out.append(s[i:m.start()])
        c_start, c_end, blk_end = match_block(s, m.start(), "sc-if")
        if m.group(1).lower() == lang:
            out.append(resolve_sc_if(s[c_start:c_end], lang))
        i = blk_end
    return "".join(out)


def drop_block(s, tag, needle=None):
    """Elimina el primer bloque <tag ...>...</tag> (opcionalmente el que
    contenga `needle` en su etiqueta de apertura). Devuelve (html, encontrado)."""
    for m in re.finditer(r"<%s(?=[\s>])" % tag, s, re.I):
        gt = s.index(">", m.start())
        if needle and needle not in s[m.start():gt]:
            continue
        _, _, end = match_block(s, m.start(), tag)
        return s[:m.start()] + s[end:], True
    return s, False


def unwrap_block(s, tag, needle):
    """Quita la etiqueta de apertura y su cierre, conservando el contenido."""
    for m in re.finditer(r"<%s(?=[\s>])" % tag, s, re.I):
        gt = s.index(">", m.start())
        if needle not in s[m.start():gt]:
            continue
        c_start, c_end, end = match_block(s, m.start(), tag)
        return s[:m.start()] + s[c_start:c_end] + s[end:]
    return s


def fluid(n, floor_ratio, min_px):
    """Formula fluida estandar: `lo` a 375px de ancho, `n` a 1180px."""
    lo = max(min_px, round(n * floor_ratio))
    if lo >= n:
        return "%dpx" % n
    return "clamp(%dpx, calc(%dpx + %d * (100vw - 375px) / 805), %dpx)" % (lo, lo, n - lo, n)


def fluid_style(style):
    """Hace fluidos los tamanos de tipografia grandes y los paddings altos."""
    def fs(m):
        n = int(m.group(1))
        return "font-size: %s" % fluid(n, 0.55, 22) if n >= 30 else m.group(0)
    style = re.sub(r"font-size:\s*(\d+)px", fs, style)

    def pad(m):
        vals = m.group(2).split()
        out = []
        for v in vals:
            pm = re.fullmatch(r"(\d+)px", v)
            if pm and int(pm.group(1)) >= 56:
                out.append(fluid(int(pm.group(1)), 0.42, 24))
            else:
                out.append(v)
        return "%s: %s" % (m.group(1), " ".join(out))
    style = re.sub(r"(padding(?:-top|-bottom)?):\s*([^;\"]+)", pad, style)
    return style


# ------------------------------------------------------- reescritura tags ---
TAG_RE = re.compile(r"""<([a-zA-Z][\w-]*)((?:[^<>"']|"[^"]*"|'[^']*')*?)(/?)>""")


def rewrite_tags(s, lang, depth_prefix):
    """Una sola pasada por cada etiqueta: traduce style-hover a clases, borra
    los atributos del editor y reescribe enlaces y rutas de recursos."""
    def repl(m):
        tag, attrs, selfclose = m.group(1), m.group(2), m.group(3)

        # atributos que solo existen para el editor del canvas
        attrs = re.sub(r'\s+(?:hint-placeholder-val|hint-size|data-screen-label)="[^"]*"', "", attrs)

        # style-hover -> clase con regla :hover en site.css
        hm = re.search(r'\s+style-hover="([^"]*)"', attrs)
        if hm:
            cls = hover_class(hm.group(1))
            attrs = attrs[:hm.start()] + attrs[hm.end():]
            cm = re.search(r'\sclass="([^"]*)"', attrs)
            if cm:
                attrs = attrs[:cm.start()] + ' class="%s %s"' % (cm.group(1), cls) + attrs[cm.end():]
            else:
                attrs += ' class="%s"' % cls

        # tipografia y espaciado fluidos
        sm = re.search(r'\sstyle="([^"]*)"', attrs)
        if sm:
            attrs = attrs[:sm.start()] + ' style="%s"' % fluid_style(sm.group(1)) + attrs[sm.end():]

        # enlaces internos: Pagina.dc.html -> slug del idioma actual
        def href(m2):
            target = m2.group(2)
            if target in SLUG:
                return '%s="%s"' % (m2.group(1), SLUG[target][lang])
            return m2.group(0)
        attrs = re.sub(r'(href)="([A-Za-z]+)\.dc\.html"', href, attrs)

        # recursos: prefijo ../ para las paginas en /en/
        attrs = attrs.replace('href="assets/', 'href="%sassets/' % depth_prefix)
        attrs = attrs.replace('src="assets/', 'src="%sassets/' % depth_prefix)
        attrs = attrs.replace('href="ds/', 'href="%sds/' % depth_prefix)

        return "<%s%s%s>" % (tag, attrs, selfclose)

    return TAG_RE.sub(repl, s)


def rewrite_images(s, depth_prefix):
    """Sustituye las URLs de CloudFront por los archivos locales y envuelve
    cada <img> en un <picture> con la version WebP."""
    def local(m):
        url = m.group(0)
        for frag, name in IMAGES.items():
            if frag in url:
                return "%sassets/img/%s.jpg" % (depth_prefix, name)
        return url
    s = re.sub(r"https://d8j0ntlcm91z4\.cloudfront\.net/[^\"']+", local, s)

    first = [True]

    def pic(m):
        tag = m.group(0)
        jpg = m.group(1)
        webp = jpg[:-4] + ".webp"
        if first[0]:            # imagen principal: es el LCP de la pagina
            first[0] = False
            hint = '<img fetchpriority="high" decoding="async" '
        else:
            hint = '<img loading="lazy" decoding="async" '
        tag = tag.replace("<img ", hint, 1)
        return '<picture><source type="image/webp" srcset="%s">%s</picture>' % (webp, tag)
    return re.sub(r'<img [^>]*src="([^"]*assets/img/[^"]+\.jpg)"[^>]*>', pic, s)


# ---------------------------------------------------------- nav y footer ----
def nav_html(lang, active, other_url, depth_prefix):
    t = T[lang]
    links = []
    for key, label in NAV_ITEMS[lang]:
        url = SLUG[KEY_SRC[key]][lang]
        on = key == active
        color = "#e8a33d" if on else "#ffffff"
        weight = " font-weight: 600;" if on else ""
        cur = ' aria-current="page"' if on else ""
        links.append(
            '        <a href="%s"%s class="las-navlink" style="color: %s;%s">%s</a>'
            % (url, cur, color, weight, label))
    contact_url = SLUG["Contacto"][lang]
    contact_on = active == "contact"
    links.append(
        '        <a href="%s"%s class="las-navcta%s">%s</a>'
        % (contact_url, ' aria-current="page"' if contact_on else "",
           " is-current" if contact_on else "", t["contact"]))

    es_on = lang == "es"
    def langbtn(code, url, on):
        if on:
            return ('<span class="las-lang is-current" lang="%s" aria-current="true" '
                    'style="background: #e8a33d; color: #011a3a; font-weight: 600;">%s</span>'
                    % (code, code.upper()))
        return ('<a href="%s" hreflang="%s" lang="%s" class="las-lang" '
                'style="background: transparent; color: #ffffff;">%s</a>'
                % (url, code, code, code.upper()))

    # other_url ya viene resuelto para esta pagina concreta
    es_url = "" if es_on else other_url
    en_url = other_url if es_on else ""

    return """  <a class="las-skip" href="#contenido">%s</a>
  <nav class="las-nav" aria-label="%s">
    <div class="las-nav-inner">
      <a href="%s" class="las-brand" aria-label="Latam Aero Services"><img src="%sassets/logo.png" alt="Latam Aero Services" width="1270" height="365"></a>
      <button type="button" class="las-burger" aria-expanded="false" aria-controls="las-menu" aria-label="%s">
        <span></span><span></span><span></span>
      </button>
      <div class="las-menu" id="las-menu">
%s
        <div class="las-langswitch" role="group" aria-label="%s">
          %s
          %s
        </div>
      </div>
    </div>
  </nav>
""" % (t["skip"], t["site"], SLUG["Inicio"][lang], depth_prefix, t["menu"],
       "\n".join(links), t["lang_label"],
       langbtn("es", es_url, es_on), langbtn("en", en_url, not es_on))


def footer_html(lang, depth_prefix):
    t = T[lang]
    site_links = "".join(
        '        <a href="%s">%s</a>\n' % (SLUG[KEY_SRC[k]][lang], lb)
        for k, lb in NAV_ITEMS[lang][1:]
    ) + '        <a href="%s">%s</a>\n' % (SLUG["Contacto"][lang], t["contact"])
    sol_links = "".join(
        '        <a href="%s">%s</a>\n' % (SLUG[src][lang], lbl)
        for src, lbl in zip(SOLUTION_SRCS, SOLUTION_LABELS[lang])
    )
    return """  <footer class="las-footer">
    <div class="las-footer-inner">
      <div>
        <img src="%sassets/logo.png" alt="Latam Aero Services" width="1270" height="365" class="las-footer-logo">
        <p class="las-footer-tagline">%s</p>
      </div>
      <div class="las-footer-col">
        <h2>%s</h2>
%s      </div>
      <div class="las-footer-col">
        <h2>%s</h2>
%s      </div>
      <div class="las-footer-col">
        <h2>%s</h2>
        <a href="mailto:%s">%s</a>
      </div>
    </div>
    <div class="las-footer-bar"><div class="las-footer-barinner">%s</div></div>
  </footer>
""" % (depth_prefix, t["tagline"], t["solutions"], sol_links, t["site"], site_links,
       t["contact_col"], EMAIL, EMAIL, t["rights"])


# ------------------------------------------- formulario de contacto real ----
FORM_GRID = '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px;">'
FIELD_NAMES = ["nombre", "organizacion", "cargo", "pais", "email", "telefono",
               "interes", "mensaje"]
REQUIRED = {"nombre", "email", "mensaje"}


def build_form(s, lang, depth, page):
    """Convierte los campos sueltos del artboard en un <form> real que compone
    un mensaje de correo con los datos introducidos."""
    if FORM_GRID not in s:
        return s

    # 1. nombre/id/required en cada control
    idx = [0]

    def name_control(m):
        i = idx[0]
        if i >= len(FIELD_NAMES):
            return m.group(0)
        idx[0] += 1
        fname = FIELD_NAMES[i]
        extra = ' name="%s" id="f-%s"' % (fname, fname)
        if fname in REQUIRED:
            extra += " required"
        return m.group(0)[:-1] + extra + ">"

    def label_for(m):
        i = idx[0]
        fname = FIELD_NAMES[i] if i < len(FIELD_NAMES) else ""
        return '<label for="f-%s">' % fname

    # recorre bloques .field en orden y etiqueta label + control a la vez
    out, pos = [], 0
    for m in re.finditer(r'<div class="field"[^>]*>(.*?)</div>', s, re.S):
        i = idx[0]
        if i >= len(FIELD_NAMES):
            break
        fname = FIELD_NAMES[i]
        blk = m.group(0)
        blk = blk.replace("<label>", '<label for="f-%s">' % fname, 1)
        req = " required" if fname in REQUIRED else ""
        blk = re.sub(r"<(input|select|textarea)\b",
                     lambda mm: '<%s name="%s" id="f-%s"%s' % (mm.group(1), fname, fname, req),
                     blk, count=1)
        out.append(s[pos:m.start()])
        out.append(blk)
        pos = m.end()
        idx[0] += 1
    out.append(s[pos:])
    s = "".join(out)

    # 2. grid -> <form>, y el enlace mailto -> boton submit dentro del form
    s = s.replace(FORM_GRID,
                  '<form id="las-form" action="%ssend.php" method="post" '
                  'data-mailto="%s" data-lang="%s" '
                  'style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px;">'
                  % (depth, EMAIL, lang), 1)

    submit = re.compile(
        r'</div>\s*<div style="margin-top: 24px;">\s*<a href="mailto:[^"]*"([^>]*)>(.*?)</a>\s*</div>',
        re.S)
    m = submit.search(s)
    if not m:
        return s
    attrs, inner = m.group(1), m.group(2)
    attrs = attrs.replace(' style-hover="', ' data-old-hover="')  # ya procesado antes
    label = re.sub(r"<[^>]+>", "", inner).strip()
    corners = "".join('<i class="corner %s"></i>' % c for c in ("tl", "tr", "bl", "br"))
    if lang == "es":
        note = "Le responderemos en un plazo de 24 horas. Sus datos sólo se usan para atender esta consulta."
        hp = "No rellenar este campo"
    else:
        note = "We reply within 24 hours. Your details are used only to answer this enquiry."
        hp = "Do not fill in this field"

    btn = (
        # Trampa para robots: invisible y fuera del recorrido de tabulación.
        '<div class="las-hp" aria-hidden="true">'
        '<label>%s<input type="text" name="website" tabindex="-1" autocomplete="off"></label>'
        "</div>"
        '<input type="hidden" name="lang" value="%s">'
        '<input type="hidden" name="page" value="%s">'
        '<div style="grid-column: 1 / -1; margin-top: 6px;">'
        '<button type="submit"%s>%s%s</button>'
        '<p class="las-form-note">%s</p>'
        '<p class="las-form-status" id="las-form-status" role="status" aria-live="polite"></p>'
        "</div></form>" % (hp, lang, page, attrs, corners, label, note)
    )
    return s[:m.start()] + btn + s[m.end():]


# --------------------------------------------------------------- proceso ----
def build_page(src_name, lang):
    raw = open(os.path.join(SRC, src_name + ".dc.html"), encoding="utf-8").read()

    body = raw[raw.index("<x-dc>") + len("<x-dc>"):raw.index("</x-dc>")]
    body = re.sub(r"<helmet>.*?</helmet>", "", body, flags=re.S)
    body = resolve_sc_if(body, lang)

    # los componentes compartidos se sustituyen por el nav y el footer generados
    body = re.sub(r"<dc-import[^>]*></dc-import>", "", body)
    # Inicio traia nav y footer incrustados en lugar de importarlos
    body, _ = drop_block(body, "nav")
    body, _ = drop_block(body, "footer")
    body = unwrap_block(body, "div", "data-screen-label")

    depth = "" if lang == "en" else "../"
    body = rewrite_tags(body, lang, depth)
    body = rewrite_images(body, depth)
    if src_name == "Contacto":
        body = build_form(body, lang, depth, SLUG[src_name][lang])
    body = re.sub(r"\n{3,}", "\n\n", body).strip()

    title, desc = META[src_name][lang]
    other = ("es/" + SLUG[src_name]["es"]) if lang == "en" else ("../" + SLUG[src_name]["en"])
    clean = lambda sl: "" if sl == "index.html" else sl
    url_en = "%s/%s" % (BASE_URL, clean(SLUG[src_name]["en"]))
    url_es = "%s/es/%s" % (BASE_URL, clean(SLUG[src_name]["es"]))
    canonical = url_es if lang == "es" else url_en

    esc = lambda x: x.replace("&", "&amp;").replace("<", "&lt;").replace('"', "&quot;")

    head = """<!DOCTYPE html>
<html lang="%s">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>%s</title>
<meta name="description" content="%s">
<link rel="canonical" href="%s">
<link rel="alternate" hreflang="es" href="%s">
<link rel="alternate" hreflang="en" href="%s">
<link rel="alternate" hreflang="x-default" href="%s">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Latam Aero Services">
<meta property="og:title" content="%s">
<meta property="og:description" content="%s">
<meta property="og:url" content="%s">
<meta property="og:image" content="%s/assets/img/hero-avion-atardecer.jpg">
<meta property="og:locale" content="%s">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#011a3a">
<link rel="icon" href="%sassets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="%sassets/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="%sds/styles.css">
<link rel="stylesheet" href="%sassets/css/site.css">
<link rel="stylesheet" href="%sassets/css/hover.css">
</head>
<body>
""" % (lang, esc(title), esc(desc), canonical, url_es, url_en, url_en,
       esc(title), esc(desc), canonical, BASE_URL,
       "es_419" if lang == "es" else "en_US",
       depth, depth, depth, depth, depth)

    active = NAVKEY[src_name]
    doc = (head
           + nav_html(lang, active, other, depth)
           + '  <main id="contenido">\n'
           + body + "\n"
           + "  </main>\n"
           + footer_html(lang, depth)
           + '  <script src="%sassets/js/site.js" defer></script>\n' % depth
           + "</body>\n</html>\n")

    out_path = os.path.join(ROOT, SLUG[src_name][lang]) if lang == "en" \
        else os.path.join(ROOT, "es", SLUG[src_name][lang])
    os.makedirs(os.path.dirname(out_path), exist_ok=True)
    with open(out_path, "w", encoding="utf-8") as f:
        f.write(doc)
    return out_path, len(doc)


def write_sitemap():
    clean = lambda sl: "" if sl == "index.html" else sl
    rows = []
    for src, _, _, _ in PAGES:
        en = "%s/%s" % (BASE_URL, clean(SLUG[src]["en"]))
        es = "%s/es/%s" % (BASE_URL, clean(SLUG[src]["es"]))
        prio = "1.0" if src == "Inicio" else "0.8"
        for url in (en, es):
            rows.append(
                "  <url>\n"
                "    <loc>%s</loc>\n"
                '    <xhtml:link rel="alternate" hreflang="es" href="%s"/>\n'
                '    <xhtml:link rel="alternate" hreflang="en" href="%s"/>\n'
                '    <xhtml:link rel="alternate" hreflang="x-default" href="%s"/>\n'
                "    <changefreq>monthly</changefreq>\n"
                "    <priority>%s</priority>\n"
                "  </url>" % (url, es, en, en, prio))
    xml = ('<?xml version="1.0" encoding="UTF-8"?>\n'
           '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"\n'
           '        xmlns:xhtml="http://www.w3.org/1999/xhtml">\n'
           + "\n".join(rows) + "\n</urlset>\n")
    open(os.path.join(ROOT, "sitemap.xml"), "w", encoding="utf-8").write(xml)


def write_robots():
    open(os.path.join(ROOT, "robots.txt"), "w", encoding="utf-8").write(
        "User-agent: *\nAllow: /\n\nSitemap: %s/sitemap.xml\n" % BASE_URL)


def main():
    made = []
    for src, _, _, _ in PAGES:
        for lang in ("es", "en"):
            made.append(build_page(src, lang))
    for p, n in made:
        print("  %-58s %6d B" % (os.path.relpath(p, ROOT), n))
    print("\n%d paginas, %d reglas :hover generadas" % (len(made), len(HOVERS)))

    write_sitemap()
    write_robots()

    with open(os.path.join(ROOT, "assets/css/hover.css"), "w", encoding="utf-8") as f:
        f.write("/* Generado por el conversor a partir de los atributos style-hover\n"
                "   de los artboards del canvas. No editar a mano. */\n")
        for decl, cls in HOVERS.items():
            f.write(".%s:hover, .%s:focus-visible { %s; }\n" % (cls, cls, decl))


if __name__ == "__main__":
    main()

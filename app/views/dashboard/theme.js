  // =================================================================
  // Millennium Group brand theme, injected into every dashboard tool.
  // Remaps each tool's colours to the website palette and maps the tools'
  // original font names onto the website's self-hosted fonts.
  // =================================================================
  const RPT_FONT_BASE = document.currentScript ? document.currentScript.getAttribute('data-font-base') : '/assets/fonts/';
  const RPT_THEME_CSS = [
    // Headline fonts (Unbounded / Manrope in the tools) -> Montserrat, like the website
    "@font-face{font-family:'Unbounded';font-style:normal;font-weight:100 900;font-display:swap;src:url('" + RPT_FONT_BASE + "montserrat-latin-700-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Manrope';font-style:normal;font-weight:100 900;font-display:swap;src:url('" + RPT_FONT_BASE + "montserrat-latin-700-normal.woff2') format('woff2')}",
    // Body fonts (Archivo / Inter) -> Inter
    "@font-face{font-family:'Inter';font-style:normal;font-weight:400;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-400-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Inter';font-style:normal;font-weight:500;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-500-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Inter';font-style:normal;font-weight:600;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-600-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Inter';font-style:normal;font-weight:700 900;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-700-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Archivo';font-style:normal;font-weight:400;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-400-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Archivo';font-style:normal;font-weight:500 600;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-600-normal.woff2') format('woff2')}",
    "@font-face{font-family:'Archivo';font-style:normal;font-weight:700 900;font-display:swap;src:url('" + RPT_FONT_BASE + "inter-latin-700-normal.woff2') format('woff2')}",
    // Monospace -> IBM Plex Mono (the website's label font)
    "@font-face{font-family:'IBM Plex Mono';font-style:normal;font-weight:400;src:url('" + RPT_FONT_BASE + "ibm-plex-mono-latin-400-normal.woff2') format('woff2')}",
    "@font-face{font-family:'IBM Plex Mono';font-style:normal;font-weight:500 700;src:url('" + RPT_FONT_BASE + "ibm-plex-mono-latin-500-normal.woff2') format('woff2')}",
    "@font-face{font-family:'JetBrains Mono';font-style:normal;font-weight:400;src:url('" + RPT_FONT_BASE + "ibm-plex-mono-latin-400-normal.woff2') format('woff2')}",
    "@font-face{font-family:'JetBrains Mono';font-style:normal;font-weight:500 700;src:url('" + RPT_FONT_BASE + "ibm-plex-mono-latin-500-normal.woff2') format('woff2')}",
    // Colour palette -> Millennium Group (white, pale blue, Millennium indigo)
    ":root{" +
      "--bg:#F7F6FB!important;--paper:#F7F6FB!important;--navy:#F7F6FB!important;" +
      "--panel:#FFFFFF!important;--card:#FFFFFF!important;--panel-2:#F4F2FA!important;--panel-alt:#F4F2FA!important;--field-bg:#FFFFFF!important;" +
      "--line:#DDD8EC!important;--line-soft:#EAE6F6!important;--border:#DDD8EC!important;" +
      "--text:#150A3A!important;--text-dim:#5C5678!important;--muted:#5C5678!important;--slate:#5C5678!important;" +
      "--text-faint:#5C5678!important;--slate-light:#5C5678!important;" +
      "--brand-orange:#2B118C!important;--brand-accent:#2B118C!important;--accent:#2B118C!important;--red:#2B118C!important;" +
      "--accent-soft:rgba(43, 17, 140,.14)!important;--orange-dim:#EAE6F6!important;--red-dim:#EAE6F6!important;" +
      "--brand-blue:#3E3762!important;--blue-dim:#F4F2FA!important;" +
    "}",
    "body{background:#F7F6FB}",
    "h1,h2,.title,.brand-title{font-family:Unbounded,Montserrat,sans-serif;letter-spacing:0;font-style:normal}",
    "::selection{background:#2B118C;color:#FFFFFF}",
    ":focus-visible{outline:3px solid #2B118C!important;outline-offset:2px}",
    // Buttons that used the old accent with white text: white text on Millennium indigo
    "button[class*='primary'],.btn-primary,.btn-add,.btn-export-primary{color:#FFFFFF!important;font-weight:700!important}",
    "input,select,textarea{border-radius:6px}",
    "input:focus,select:focus,textarea:focus{border-color:#2B118C!important;outline:none}",
    "::-webkit-scrollbar{width:10px;height:10px}::-webkit-scrollbar-thumb{background:#BDB4DC;border-radius:6px}::-webkit-scrollbar-track{background:transparent}"
  ].join('\n').replace(/ format\('woff2'\)/g, '').replace(/'/g, ''); // no quotes: safe inside any page

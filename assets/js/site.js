/* Millennium Group - small progressive enhancements. Everything works without JavaScript. */
(function () {
  'use strict';
  var doc = document.documentElement;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- Reveal on scroll (elements already on screen are shown immediately, no flicker)
  var reveals = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
  reveals.forEach(function (el) {
    var r = el.getBoundingClientRect();
    if (reduceMotion || r.top < window.innerHeight) el.classList.add('in');
  });
  doc.classList.add('js');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { entry.target.classList.add('in'); io.unobserve(entry.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    reveals.forEach(function (el) { if (!el.classList.contains('in')) io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  // ---------- Mobile menu
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    var setOpen = function (open) {
      nav.classList.toggle('open', open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', toggle.getAttribute(open ? 'data-close' : 'data-open') || 'Menu');
    };
    toggle.addEventListener('click', function () { setOpen(!nav.classList.contains('open')); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('open')) { setOpen(false); toggle.focus(); }
    });
  }

  // ---------- Focus the error summary after a failed submit
  var summary = document.querySelector('[data-focus]');
  if (summary) summary.focus();

  // ---------- Character counters on textareas with maxlength
  document.querySelectorAll('textarea[data-counter][maxlength]').forEach(function (ta) {
    var max = parseInt(ta.getAttribute('maxlength'), 10);
    var out = document.createElement('p');
    out.className = 'char-count';
    out.setAttribute('aria-live', 'polite');
    ta.insertAdjacentElement('afterend', out);
    var update = function () {
      var left = max - ta.value.length;
      out.textContent = left < 200 ? left + ' ' + (document.body.dataset.chars || 'characters left') : '';
    };
    ta.addEventListener('input', update);
    update();
  });

  // ---------- Confirm destructive admin actions
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    var form = el.tagName === 'FORM' ? el : el.form;
    if (!form) return;
    form.addEventListener('submit', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // ---------- Prevent double submits
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented || form.dataset.sent) return;
      form.dataset.sent = '1';
      form.querySelectorAll('button[type="submit"]').forEach(function (b) {
        b.disabled = true;
        if (b.dataset.loading) b.textContent = b.dataset.loading;
      });
    });
  });

  // ---------- Copy buttons
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('data-copy'));
      if (!target || !navigator.clipboard) return;
      navigator.clipboard.writeText(target.value).then(function () {
        var old = btn.textContent;
        btn.textContent = document.body.dataset.copied || 'Copied';
        setTimeout(function () { btn.textContent = old; }, 1800);
      });
    });
  });

  // ---------- Videos: YouTube loads only after a click
  document.querySelectorAll('[data-video]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      if (e.ctrlKey || e.metaKey || e.shiftKey) return;
      e.preventDefault();
      var frame = document.createElement('iframe');
      frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(link.dataset.video) + '?autoplay=1&rel=0';
      frame.title = link.dataset.title;
      frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      frame.allowFullscreen = true;
      link.replaceWith(frame);
      frame.focus();
    });
  });

  // ---------- Self-help search
  var search = document.getElementById('faq-search');
  if (search) {
    var items = Array.prototype.slice.call(document.querySelectorAll('.faq details'));
    var empty = document.querySelector('.faq-empty');
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      var shown = 0;
      items.forEach(function (d) {
        var match = !q || d.textContent.toLowerCase().indexOf(q) !== -1;
        d.hidden = !match;
        if (match) shown++;
      });
      if (empty) empty.classList.toggle('show', shown === 0);
    });
  }

  // ---------- Millie chat: prepared answers here in the browser, AI answers through data.ai when it is switched on
  var chat = document.querySelector('.chat');
  if (chat) {
    var data = JSON.parse(chat.getAttribute('data-chat'));
    var openBtn = chat.querySelector('.chat-open');
    var panel = chat.querySelector('.chat-panel');
    var log = chat.querySelector('.chat-log');
    var chips = chat.querySelector('.chat-chips');
    var form = chat.querySelector('.chat-form');
    var input = form.querySelector('[name="q"]');
    var token = form.querySelector('[name="_csrf"]');
    var talk = [];
    var turn = 0;       // goes up with each question and each "Clear", so a late answer is never shown in the wrong place
    var busy = false;
    try { talk = JSON.parse(sessionStorage.getItem('millgroup-chat')) || []; } catch (e) { talk = []; }

    var plain = function (s) {
      return ' ' + s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ß/g, 'ss').replace(/[^a-z0-9]+/g, ' ').trim() + ' ';
    };
    var prepared = function (q) {
      var text = plain(q), best = null, top = 0;
      data.topics.forEach(function (topic) {
        var longest = 0, hits = 0;
        topic.k.forEach(function (k) {
          if (text.indexOf(' ' + k + (k.length <= 3 ? ' ' : '')) !== -1) { hits++; longest = Math.max(longest, k.length); }
        });
        var score = (longest + hits / 10) * topic.w;
        if (score > top) { top = score; best = topic; }
      });
      return best ? { text: best.a, links: best.l } : { text: data.unknown, links: ['contact', 'whatsapp', 'support'] };
    };
    var bubble = function (who, text, links) {
      var row = document.createElement('div');
      row.className = 'chat-msg chat-' + who;
      var name = document.createElement('span');
      name.className = 'sr-only';
      name.textContent = (who === 'me' ? data.you : 'Millie') + ': ';
      var p = document.createElement('p');
      p.textContent = text;       // text only: nothing in an answer can become HTML
      row.append(name, p);
      var shown = (links || []).filter(function (l) { return data.links[l]; });
      if (shown.length) {
        var box = document.createElement('div');
        box.className = 'chat-links';
        shown.forEach(function (l) {
          var a = document.createElement('a');
          a.href = data.links[l].u;
          a.textContent = data.links[l].t;
          if (/^https?:/.test(data.links[l].u)) { a.target = '_blank'; a.rel = 'noopener'; }
          box.append(a);
        });
        row.append(box);
      }
      log.append(row);
      log.scrollTop = who === 'me' ? log.scrollHeight : Math.max(0, row.offsetTop - log.offsetTop - 60);
      return row;
    };
    var say = function (who, text, links) {
      talk.push({ w: who, t: text, l: links || [] });
      talk = talk.slice(-30);
      try { sessionStorage.setItem('millgroup-chat', JSON.stringify(talk)); } catch (e) { /* private window: the chat still works */ }
      return bubble(who, text, links);
    };
    var post = function (fields) {
      var body = new URLSearchParams(fields);
      if (token) body.set('_csrf', token.value);
      var stop = new AbortController();
      var timer = setTimeout(function () { stop.abort(); }, 30000);
      return fetch(data.ai, { method: 'POST', body: body, signal: stop.signal, headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .finally(function () { clearTimeout(timer); });
    };
    var ask = function (q) {
      q = q.trim().slice(0, 500);
      if (!q || busy) return;
      var mine = ++turn;
      chips.hidden = true;
      input.value = '';
      say('me', q);
      busy = true;
      var wait = bubble('millie', data.typing);
      wait.classList.add('chat-wait');
      var done = function (a) {
        if (mine !== turn) return;
        busy = false;
        wait.remove();
        say('millie', a.text, a.links);
      };
      if (!data.ai) { setTimeout(function () { done(prepared(q)); }, reduceMotion ? 0 : 450); return; }
      post({ q: q, lang: data.lang })
        .then(function (r) { done(r && r.ok && r.reply ? { text: r.reply, links: r.links } : prepared(q)); })
        .catch(function () { done(prepared(q)); });
    };
    var paint = function () {
      log.textContent = '';
      bubble('millie', data.hello);
      talk.forEach(function (m) { bubble(m.w, m.t, m.l); });
      chips.hidden = talk.length > 0;
    };
    var toggleChat = function (open) {
      panel.hidden = !open;
      chat.classList.toggle('is-open', open);
      openBtn.setAttribute('aria-expanded', String(open));
      if (open) { log.scrollTop = log.scrollHeight; input.focus({ preventScroll: true }); } else openBtn.focus({ preventScroll: true });
    };
    openBtn.addEventListener('click', function () { toggleChat(panel.hidden); });
    chat.querySelector('.chat-close').addEventListener('click', function () { toggleChat(false); });
    chat.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { e.stopPropagation(); toggleChat(false); } });
    chat.querySelector('[data-chat-reset]').addEventListener('click', function () {
      turn++;
      busy = false;
      talk = [];
      try { sessionStorage.removeItem('millgroup-chat'); } catch (e) { /* nothing stored */ }
      if (data.ai) post({ reset: '1' }).catch(function () {});
      paint();
      input.focus();
    });
    chips.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON') { ask(e.target.textContent); input.focus(); } });
    form.addEventListener('submit', function (e) { e.preventDefault(); ask(input.value); });
    paint();
    chat.hidden = false;
  }
})();

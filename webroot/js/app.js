/* IT inventar - ponašanje interfejsa (bez biblioteka) */
(function () {
    'use strict';

    var ICONS = {};
    try { ICONS = JSON.parse(document.getElementById('icon-paths').textContent); } catch (e) { /* nema ikona */ }
    function icon(name) {
        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + (ICONS[name] || '') + '"/></svg>';
    }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function isTyping(el) {
        var t = el && el.tagName;
        return t === 'INPUT' || t === 'TEXTAREA' || t === 'SELECT' || (el && el.isContentEditable);
    }

    /* ---------- Klik na red otvara zapis (delegirano, radi i posle osvežavanja liste) ---------- */
    document.addEventListener('click', function (e) {
        var row = e.target.closest('tr[data-href]');
        if (!row || e.target.closest('a, button, input, select, form, label')) { return; }
        if (window.getSelection && String(window.getSelection())) { return; }
        if (e.ctrlKey || e.metaKey) { window.open(row.getAttribute('data-href'), '_blank'); return; }
        window.location = row.getAttribute('data-href');
    });

    /* ---------- Brza pretraga u listama: rezultati se menjaju dok kucate ---------- */
    document.querySelectorAll('form[data-live]').forEach(function (form) {
        var region = document.querySelector('[data-live-results]');
        if (!region) { return; }
        form.querySelectorAll('[type=submit]').forEach(function (b) { b.hidden = true; });
        var timer = null, seq = 0;
        function url() {
            var params = new URLSearchParams();
            new FormData(form).forEach(function (v, k) { if (v !== '' && k.charAt(0) !== '_') { params.append(k, v); } });
            var qs = params.toString();
            return form.getAttribute('action').split('?')[0] + (qs ? '?' + qs : '');
        }
        function refresh() {
            var target = url(), my = ++seq;
            region.classList.add('loading');
            fetch(target, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    if (my !== seq) { return; }
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.querySelector('[data-live-results]');
                    if (fresh) { region.innerHTML = fresh.innerHTML; }
                    ['.fleet-legend', '.page-head .actions'].forEach(function (sel) {
                        var a = document.querySelector(sel), b = doc.querySelector(sel);
                        if (a && b) { a.innerHTML = b.innerHTML; }
                    });
                    history.replaceState(null, '', target);
                    region.classList.remove('loading');
                    document.dispatchEvent(new CustomEvent('live:updated'));
                })
                .catch(function () { form.submit(); });
        }
        form.addEventListener('input', function (e) {
            if (e.target.matches('input[type=search], input[type=text]:not(.combo-input)')) {
                clearTimeout(timer); timer = setTimeout(refresh, 250);
            }
        });
        form.addEventListener('change', function (e) {
            if (e.target.tagName === 'SELECT') { clearTimeout(timer); refresh(); }
        });
        form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); refresh(); });
        // Linkovi za sortiranje, stranice i čipove filtera takođe bez ponovnog učitavanja
        region.addEventListener('click', function (e) {
            var a = e.target.closest('th a, .pagination a, .chips a');
            if (!a || e.ctrlKey || e.metaKey) { return; }
            e.preventDefault();
            var u = new URL(a.href, window.location.href);
            // uskladi polja forme sa linkom (npr. uklonjen filter)
            form.querySelectorAll('input[name], select[name]').forEach(function (el) {
                if (el.name.charAt(0) === '_') { return; }
                el.value = u.searchParams.get(el.name) || '';
                if (el.tagName === 'SELECT') { el.dispatchEvent(new Event('change')); }
            });
            var my = ++seq;
            region.classList.add('loading');
            fetch(u.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
                if (my !== seq) { return; }
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var fresh = doc.querySelector('[data-live-results]');
                if (fresh) { region.innerHTML = fresh.innerHTML; }
                history.replaceState(null, '', u.pathname + u.search);
                region.classList.remove('loading');
                document.dispatchEvent(new CustomEvent('live:updated'));
            });
        });
    });

    /* ---------- Poruke (toast): uspeh nestaje sam, greška ostaje dok se ne klikne ---------- */
    document.querySelectorAll('.toasts .message').forEach(function (m) {
        m.setAttribute('onclick', '');
        var close = function () { m.classList.add('leaving'); setTimeout(function () { m.remove(); }, 200); };
        m.addEventListener('click', close);
        if (!m.classList.contains('error')) { setTimeout(close, 4500); }
    });

    /* ---------- Paleta komandi (Ctrl+K, /) ---------- */
    var palette = document.getElementById('palette');
    if (palette && typeof palette.showModal === 'function') {
        var input = document.getElementById('palette-q');
        var box = document.getElementById('palette-results');
        var allLink = palette.querySelector('.palette-all');
        var actions = [];
        try { actions = JSON.parse(document.getElementById('palette-actions').textContent); } catch (e) { /* */ }
        var items = [], active = 0, timer = null, seq = 0;

        var GROUPS = [['assets', 'Sredstva', 'laptop'], ['employees', 'Zaposleni', 'users'], ['reverses', 'Reversi', 'file']];

        function render(data, q) {
            var html = '';
            items = [];
            if (!q) {
                html += '<div class="pal-group">Brze radnje</div>';
                actions.forEach(function (a) {
                    items.push(a.url);
                    html += '<a class="pal-item" role="option" href="' + esc(a.url) + '">' + icon(a.icon) + '<span class="pal-title">' + esc(a.title) + '</span></a>';
                });
                html += '<div class="pal-hint">Upišite bar dva znaka za pretragu sredstava, zaposlenih i reversa.</div>';
            } else {
                var any = false;
                GROUPS.forEach(function (g) {
                    var list = (data && data[g[0]]) || [];
                    if (!list.length) { return; }
                    any = true;
                    html += '<div class="pal-group">' + g[1] + '</div>';
                    list.forEach(function (r) {
                        items.push(r.url);
                        var title = g[0] === 'assets' ? '<span class="tag">' + esc(r.title) + '</span>' : '<span class="pal-title">' + esc(r.title) + '</span>';
                        var status = r.status ? '<span class="status status-' + esc(r.status) + '"></span>' : '';
                        html += '<a class="pal-item" role="option" href="' + esc(r.url) + '">' + icon(g[2]) + title +
                            '<span class="pal-sub">' + esc(r.sub) + '</span>' + status + '</a>';
                    });
                });
                if (!any) {
                    html += '<div class="pal-empty">Nema rezultata za „' + esc(q) + '“.</div>';
                }
            }
            box.innerHTML = html;
            active = 0;
            highlight();
            if (q) {
                var url = allLink.getAttribute('data-base') + '?q=' + encodeURIComponent(q);
                allLink.innerHTML = '<a href="' + esc(url) + '">Sva sredstva za „' + esc(q) + '“</a>';
            } else {
                allLink.innerHTML = '';
            }
        }
        function highlight() {
            var els = box.querySelectorAll('.pal-item');
            els.forEach(function (el, i) { el.classList.toggle('on', i === active); el.setAttribute('aria-selected', i === active); });
            if (els[active]) { els[active].scrollIntoView({ block: 'nearest' }); }
        }
        function search() {
            var q = input.value.trim();
            if (q.length < 2) { render(null, ''); return; }
            var my = ++seq;
            fetch(input.getAttribute('data-url') + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) { if (my === seq) { render(data, q); } })
                .catch(function () { if (my === seq) { box.innerHTML = '<div class="pal-empty">Pretraga trenutno nije dostupna.</div>'; } });
        }
        function open() {
            if (palette.open) { return; }
            input.value = '';
            render(null, '');
            palette.showModal();
            input.focus();
        }
        allLink.setAttribute('data-base', (document.querySelector('.nav a[href*="assets"]') || { getAttribute: function () { return '/assets'; } }).getAttribute('href'));

        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 150); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, items.length - 1); highlight(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); highlight(); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                if (items[active]) { window.location = items[active]; }
                else if (input.value.trim()) { window.location = allLink.getAttribute('data-base') + '?q=' + encodeURIComponent(input.value.trim()); }
            }
        });
        palette.addEventListener('click', function (e) { if (e.target === palette) { palette.close(); } });
        document.getElementById('open-palette').addEventListener('click', open);
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); open(); }
            else if (e.key === '/' && !isTyping(e.target)) { e.preventDefault(); open(); }
        });
    }

    /* ---------- Padajući meni sa pretragom (za duge liste, npr. zaposleni) ---------- */
    function enhance(select) {
        if (select.multiple || select.dataset.enhanced) { return; }
        select.dataset.enhanced = '1';
        var wrap = document.createElement('div');
        wrap.className = 'combo';
        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'combo-input';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('autocomplete', 'off');
        if (select.id) { input.id = select.id + '-search'; }
        var label = select.id && document.querySelector('label[for="' + select.id + '"]');
        if (label) { label.setAttribute('for', input.id); }
        var list = document.createElement('ul');
        list.className = 'combo-list';
        list.setAttribute('role', 'listbox');
        list.hidden = true;
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(input);
        wrap.appendChild(list);
        wrap.appendChild(select);
        select.classList.add('combo-native');
        select.tabIndex = -1;

        var placeholder = '';
        var opts = Array.prototype.map.call(select.options, function (o) {
            if (o.value === '') { placeholder = o.text; }
            return { value: o.value, text: o.text, key: o.text.toLowerCase() };
        });
        input.placeholder = placeholder || 'Izaberite…';
        var shown = [], active = -1;

        function current() {
            var o = select.options[select.selectedIndex];
            input.value = o && o.value !== '' ? o.text : '';
        }
        function draw(filter) {
            var words = (filter || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
            shown = opts.filter(function (o) {
                return words.every(function (w) { return o.key.indexOf(w) !== -1; });
            }).slice(0, 200);
            list.innerHTML = shown.map(function (o, i) {
                return '<li role="option" data-i="' + i + '" class="' + (o.value === select.value ? 'sel' : '') + (o.value === '' ? ' empty-opt' : '') + '">' + esc(o.text) + '</li>';
            }).join('') || '<li class="none">Nema rezultata</li>';
            active = shown.length ? 0 : -1;
            mark();
        }
        function mark() {
            list.querySelectorAll('li[data-i]').forEach(function (li) {
                li.classList.toggle('on', +li.getAttribute('data-i') === active);
                if (+li.getAttribute('data-i') === active) { li.scrollIntoView({ block: 'nearest' }); }
            });
        }
        function openList() { list.hidden = false; input.setAttribute('aria-expanded', 'true'); draw(''); input.select(); }
        function closeList() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); current(); }
        function choose(o) {
            if (!o) { return; }
            select.value = o.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            closeList();
        }
        input.addEventListener('focus', openList);
        input.addEventListener('click', function () { if (list.hidden) { openList(); } });
        input.addEventListener('input', function () { list.hidden = false; draw(input.value); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) { openList(); } active = Math.min(active + 1, shown.length - 1); mark(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); mark(); }
            else if (e.key === 'Enter') { if (!list.hidden) { e.preventDefault(); choose(shown[active]); } }
            else if (e.key === 'Escape') { closeList(); }
            else if (e.key === 'Tab') { closeList(); }
        });
        list.addEventListener('mousedown', function (e) {
            var li = e.target.closest('li[data-i]');
            if (li) { e.preventDefault(); choose(shown[+li.getAttribute('data-i')]); }
        });
        input.addEventListener('blur', function () { setTimeout(closeList, 120); });
        select.addEventListener('change', current);
        current();
    }
    document.querySelectorAll('select[data-search], select').forEach(function (s) {
        if (s.closest('.bulk-bar')) { return; }
        if (s.hasAttribute('data-search') || s.options.length > 15) { enhance(s); }
    });

    /* ---------- Prilozi: izbor i prevlačenje fajlova ---------- */
    document.querySelectorAll('.upload-form').forEach(function (form) {
        var zone = form.querySelector('.dropzone');
        var input = form.querySelector('input[type=file]');
        var row = form.querySelector('.upload-row');
        var text = form.querySelector('.dz-text');
        function show() {
            var n = input.files.length;
            row.hidden = n === 0;
            if (n) {
                text.innerHTML = '<strong>' + n + (n === 1 ? ' fajl izabran' : ' fajla izabrano') + '</strong>: ' +
                    esc(Array.prototype.map.call(input.files, function (f) { return f.name; }).join(', '));
            }
        }
        input.addEventListener('change', show);
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('over'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('over'); });
        });
        zone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(); }
        });
        form.addEventListener('submit', function () {
            var b = form.querySelector('button[type=submit]');
            b.disabled = true; b.textContent = 'Otpremanje…';
        });
    });

    /* ---------- Tagovi u formi sredstva: čipovi + upis novih ---------- */
    document.querySelectorAll('.tag-picker').forEach(function (picker) {
        var select = picker.querySelector('select');
        var all = [];
        try { all = JSON.parse(picker.getAttribute('data-tags')) || []; } catch (e) { /* */ }
        var byId = {};
        all.forEach(function (t) { byId[t.id] = t; });
        var chosen = [];       // {id|null, name, color}
        Array.prototype.forEach.call(select.options, function (o) { if (o.selected) { chosen.push(byId[o.value]); } });
        select.hidden = true;

        var box = document.createElement('div');
        box.className = 'tp-box';
        var input = document.createElement('input');
        input.type = 'text'; input.id = 'tag-input'; input.className = 'tp-input';
        input.setAttribute('autocomplete', 'off'); input.maxLength = 50;
        input.placeholder = 'Dodaj tag…';
        var list = document.createElement('ul');
        list.className = 'combo-list tp-list'; list.hidden = true;
        picker.appendChild(box); picker.appendChild(list);
        var hiddenNew = document.createElement('div');
        picker.appendChild(hiddenNew);
        var active = 0, shown = [];

        function norm(s) { return String(s || '').trim().replace(/\s+/g, ' '); }
        function has(name) { return chosen.some(function (c) { return c.name.toLowerCase() === name.toLowerCase(); }); }
        function render() {
            box.innerHTML = '';
            chosen.forEach(function (t, i) {
                var chip = document.createElement('span');
                chip.className = 'tchip tchip-' + (t.color || 'gray') + (t.id ? '' : ' tchip-new');
                chip.innerHTML = '<span class="tchip-dot"></span>' + esc(t.name) + (t.id ? '' : ' <em>novi</em>') +
                    '<button type="button" class="tchip-x" aria-label="Ukloni ' + esc(t.name) + '">×</button>';
                chip.querySelector('button').addEventListener('click', function () { chosen.splice(i, 1); render(); input.focus(); });
                box.appendChild(chip);
            });
            box.appendChild(input);
            Array.prototype.forEach.call(select.options, function (o) {
                o.selected = chosen.some(function (c) { return c.id && String(c.id) === o.value; });
            });
            hiddenNew.innerHTML = chosen.filter(function (c) { return !c.id; }).map(function (c) {
                return '<input type="hidden" name="new_tags[]" value="' + esc(c.name) + '">';
            }).join('');
        }
        function suggest() {
            var q = norm(input.value).toLowerCase();
            shown = all.filter(function (t) { return !has(t.name) && (!q || t.name.toLowerCase().indexOf(q) !== -1); }).slice(0, 30);
            var exact = all.some(function (t) { return t.name.toLowerCase() === q; });
            var html = shown.map(function (t, i) {
                return '<li data-i="' + i + '"><span class="tchip tchip-' + esc(t.color) + '"><span class="tchip-dot"></span>' + esc(t.name) + '</span></li>';
            }).join('');
            if (q && !exact && !has(q)) {
                shown.push({ id: null, name: norm(input.value), color: 'gray' });
                html += '<li data-i="' + (shown.length - 1) + '" class="tp-create">Novi tag: <strong>' + esc(norm(input.value)) + '</strong></li>';
            }
            list.innerHTML = html;
            list.hidden = shown.length === 0;
            active = 0; mark();
        }
        function mark() {
            list.querySelectorAll('li[data-i]').forEach(function (li) { li.classList.toggle('on', +li.getAttribute('data-i') === active); });
        }
        function add(t) {
            if (!t || has(t.name)) { return; }
            chosen.push(t); input.value = ''; render(); suggest(); input.focus();
        }
        box.addEventListener('click', function (e) { if (e.target === box) { input.focus(); } });
        input.addEventListener('focus', suggest);
        input.addEventListener('input', suggest);
        input.addEventListener('blur', function () { setTimeout(function () { list.hidden = true; }, 150); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                if (!list.hidden && shown[active]) { add(shown[active]); }
                else if (norm(input.value)) { add({ id: null, name: norm(input.value), color: 'gray' }); }
            } else if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, shown.length - 1); mark(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); mark(); }
            else if (e.key === 'Backspace' && !input.value && chosen.length) { chosen.pop(); render(); }
            else if (e.key === 'Escape') { list.hidden = true; }
        });
        list.addEventListener('mousedown', function (e) {
            var li = e.target.closest('li[data-i]');
            if (li) { e.preventDefault(); add(shown[+li.getAttribute('data-i')]); }
        });
        render();
    });

    /* ---------- Lista za štikliranje sa filterom ---------- */
    document.querySelectorAll('[data-checklist]').forEach(function (box) {
        var f = box.querySelector('.checklist-filter');
        f.addEventListener('input', function () {
            var words = f.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
            box.querySelectorAll('.checklist-item').forEach(function (it) {
                var t = it.getAttribute('data-text') || '';
                it.hidden = !words.every(function (w) { return t.indexOf(w) !== -1; });
            });
        });
        f.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
    });
})();

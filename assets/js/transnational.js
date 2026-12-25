/*
 * Collapsible sidebar: the green rail shows a hamburger; clicking it slides
 * the sidebar open with the logo and menu, and the hamburger turns into a
 * close (X). Closes on X, outside click, Esc, or picking a menu item.
 * Runs on every page that includes header.php / header2.php.
 */
(function () {
    'use strict';
    var nav = document.querySelector('.side_nav');
    var tog = document.querySelector('.side_nav .my_tog');
    if (!nav || !tog) { return; }

    var overlay = document.createElement('div');
    overlay.className = 'tn-nav-overlay';
    document.body.appendChild(overlay);

    function setOpen(open) {
        nav.classList.toggle('expand_nav', open);
        tog.classList.toggle('close_nav', open);
        overlay.classList.toggle('is-visible', open);
        document.body.classList.toggle('tn-nav-open', open);
        tog.setAttribute('aria-expanded', open ? 'true' : 'false');
        tog.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        var dots = document.getElementById('pp-nav');
        if (dots) { dots.style.display = open ? 'none' : ''; }
        if (open) {
            var first = nav.querySelector('.nav-menu .nav-link');
            if (first) { setTimeout(function () { first.focus({ preventScroll: true }); }, 350); }
        }
    }
    function isOpen() { return nav.classList.contains('expand_nav'); }

    tog.addEventListener('click', function (e) { e.stopPropagation(); setOpen(!isOpen()); });
    tog.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); e.stopPropagation(); setOpen(!isOpen()); }
    });
    overlay.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen()) { setOpen(false); tog.focus(); }
    });
    nav.querySelectorAll('.nav-menu .nav-link').forEach(function (a) {
        a.addEventListener('click', function () { setOpen(false); });
    });
    // keep the page-piling plugin from treating arrow keys in the open menu as "next section"
    nav.addEventListener('keydown', function (e) {
        if (!isOpen()) { return; }
        if (e.key === 'Escape') { setOpen(false); tog.focus(); }
        e.stopPropagation();
    });

    // mobile top-bar hamburger: keyboard support for the template's own toggle
    var mob = document.querySelector('.my_nav_tog');
    if (mob) {
        mob.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); mob.click(); }
        });
    }
})();

/*
 * TransNational registration page: poster slider + 2-step form.
 * Step 1 saves the registration straight away (so a lead is never lost),
 * step 2 adds optional details to the same record, then the visitor
 * goes to confirmationpage.php.
 */
(function () {
    'use strict';

    var form = document.getElementById('tnForm');
    if (!form) { return; }

    // ---------------- poster slider ----------------
    var posters = Array.prototype.slice.call(document.querySelectorAll('.tn-poster'));
    var dots = Array.prototype.slice.call(document.querySelectorAll('.tn-dot'));
    var current = 0, timer = null;

    function show(i) {
        current = (i + posters.length) % posters.length;
        posters.forEach(function (p, k) { p.classList.toggle('is-active', k === current); });
        dots.forEach(function (d, k) { d.classList.toggle('is-active', k === current); });
    }
    function autoplay() {
        clearInterval(timer);
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        timer = setInterval(function () { show(current + 1); }, 5000);
    }
    document.querySelectorAll('[data-slide]').forEach(function (b) {
        b.addEventListener('click', function () { show(current + Number(b.getAttribute('data-slide'))); autoplay(); });
    });
    dots.forEach(function (d) {
        d.addEventListener('click', function () { show(Number(d.getAttribute('data-index'))); autoplay(); });
    });
    posters.forEach(function (p) {
        p.addEventListener('click', function () { choose(p.getAttribute('data-programme')); });
    });
    var frame = document.querySelector('.tn-poster-frame');
    if (frame) {
        frame.addEventListener('mouseenter', function () { clearInterval(timer); });
        frame.addEventListener('mouseleave', autoplay);
    }
    autoplay();

    // ---------------- helpers ----------------
    function f(n) { return form.elements[n]; }
    var steps = form.querySelectorAll('.tn-step');
    var alertBox = document.getElementById('tnAlert');
    var actionInput = form.querySelector('input[name="action"]');
    var fieldsAus = JSON.parse(form.getAttribute('data-fields-ausbildung'));
    var fieldsOther = JSON.parse(form.getAttribute('data-fields-other'));

    // The page-piling plugin turns arrow keys into "next section";
    // keep keys inside the form working normally.
    form.addEventListener('keydown', function (e) { e.stopPropagation(); });

    function goToForm() {
        if (window.jQuery && jQuery.fn.pagepiling && jQuery.fn.pagepiling.moveTo && document.querySelector('.pp-section')) {
            jQuery.fn.pagepiling.moveTo(1);
        } else {
            document.getElementById('lead-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function choose(programme) {
        if (step === 1 && programme) { f('programme').value = programme; clearError('programme'); toggleOther(); }
        goToForm();
        setTimeout(function () {
            var first = form.querySelector('.tn-step:not([hidden]) input:not([type=hidden]), .tn-step:not([hidden]) select');
            if (first) { first.focus({ preventScroll: true }); }
        }, 650);
    }
    document.querySelectorAll('[data-choose]').forEach(function (b) {
        b.addEventListener('click', function () { choose(b.getAttribute('data-choose')); });
    });

    function setError(name, msg) {
        var el = form.querySelector('.tn-err[data-for="' + name + '"]');
        if (el) { el.textContent = msg; }
        var input = form.elements[name];
        if (input && input.classList) { input.classList.add('is-invalid'); }
    }
    function clearError(name) {
        var el = form.querySelector('.tn-err[data-for="' + name + '"]');
        if (el) { el.textContent = ''; }
        var input = form.elements[name];
        if (input && input.classList) { input.classList.remove('is-invalid'); }
    }
    function clearAll() {
        form.querySelectorAll('.tn-err').forEach(function (e) { e.textContent = ''; });
        form.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); });
        showAlert('');
    }
    function showAlert(msg, kind) {
        alertBox.hidden = !msg;
        alertBox.textContent = msg || '';
        alertBox.className = 'tn-alert' + (kind ? ' tn-alert--' + kind : '');
    }
    form.addEventListener('change', function (e) {
        var n = e.target.name;
        if (n && rules[n] && (e.target.tagName === 'SELECT' || e.target.type === 'checkbox')) { check(n); }
    });

    // phone: digits only; India = 10 digits, other countries up to 14
    function isIndia() { return f('country_code').value === '+91'; }
    function phoneMax() { return isIndia() ? 10 : 14; }
    f('phone').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, phoneMax());
    });
    // the box shows just the code ("+91"); the open list shows "India (+91)"
    function showCode() {
        var box = form.querySelector('.tn-cc-val');
        if (box) { box.textContent = f('country_code').value; }
    }
    showCode(); // browsers can restore a previous choice on back/refresh
    f('country_code').addEventListener('change', function () {
        showCode();
        f('phone').maxLength = phoneMax();
        f('phone').value = f('phone').value.slice(0, phoneMax());
        if (f('phone').value) { check('phone'); }
    });

    // one rule per field; returns an error message or ''
    var rules = {
        name: function (v) {
            v = v.trim();
            if (!v) { return 'Please enter your full name.'; }
            if (v.length < 2) { return 'Name is too short.'; }
            if (!/^[A-Za-z][A-Za-z .'-]*$/.test(v)) { return 'Use letters only (no numbers or symbols).'; }
            return '';
        },
        phone: function (v) {
            if (!v) { return 'Please enter your WhatsApp number.'; }
            if (/^0/.test(v)) { return 'Leave out the leading 0.'; }
            if (isIndia()) {
                if (v.length !== 10) { return 'The number must be 10 digits.'; }
                if (!/^[6-9]/.test(v)) { return 'Indian mobile numbers start with 6, 7, 8 or 9.'; }
            } else if (v.length < 6 || v.length > 14) {
                return 'Enter 6 to 14 digits, without the country code.';
            }
            return '';
        },
        age: function (v) {
            if (!v) { return ''; } // optional: only checked when filled in
            var n = Number(v);
            if (!Number.isInteger(n) || n < 15 || n > 60) { return 'Age must be between 15 and 60.'; }
            return '';
        },
        programme: function (v) { return v ? '' : 'Please choose a programme.'; },
        programme_other: function (v) { return !isOthers() || v.trim().length >= 2 ? '' : 'Please enter your course.'; },
        consent: function (v, el) { return el.checked ? '' : 'Please tick the consent box to continue.'; },
        // step 2 (optional): only checked when something is entered
        email: function (v) { return !v || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? '' : 'Enter a valid email address.'; },
        passing_year: function (v, el) {
            if (!v) { return ''; }
            var n = Number(v);
            return Number.isInteger(n) && n >= Number(el.min) && n <= Number(el.max) ? '' : 'Enter a year between ' + el.min + ' and ' + el.max + '.';
        },
        extra: function (v, el) {
            if (!v) { return ''; }
            var n = Number(v);
            return n >= 0 && n <= Number(el.max) ? '' : 'Enter a number between 0 and ' + el.max + '.';
        }
    };
    // mandatory: name, phone, programme, consent (age is checked only if filled in)
    var step1Fields = ['name', 'phone', 'programme', 'programme_other', 'age', 'consent'];
    var step2Fields = ['email', 'passing_year', 'extra'];

    // "Others" programme: show a box to type the course
    function isOthers() { return f('programme').value === form.getAttribute('data-prog-others'); }
    function toggleOther() {
        var box = document.getElementById('tnOther');
        box.hidden = !isOthers();
        f('programme_other').required = isOthers();
        if (!isOthers()) { clearError('programme_other'); }
    }
    f('programme').addEventListener('change', toggleOther);
    toggleOther();

    function check(name) {
        var el = f(name);
        if (!el || !rules[name]) { return true; }
        var msg = rules[name](el.value || '', el);
        if (msg) { setError(name, msg); } else { clearError(name); }
        return !msg;
    }
    function validate(list) {
        var firstBad = null;
        list.forEach(function (k) { if (!check(k) && !firstBad) { firstBad = f(k); } });
        if (firstBad) { firstBad.focus({ preventScroll: false }); }
        return !firstBad;
    }
    // check a field as soon as the visitor leaves it (and re-check while fixing it)
    form.addEventListener('focusout', function (e) {
        var n = e.target.name;
        if (n && rules[n] && (e.target.value || e.target.type === 'checkbox')) { check(n); }
    });
    form.addEventListener('input', function (e) {
        var n = e.target.name;
        if (n && rules[n] && (e.target.classList.contains('is-invalid') || e.target.type === 'checkbox')) { check(n); }
    });
    // name: letters only as they type
    f('name').addEventListener('input', function () {
        var clean = this.value.replace(/[^A-Za-z .'-]/g, '');
        if (clean !== this.value) { this.value = clean; }
    });

    // step 2 adapts to the chosen programme (same rules as the template)
    function prepareStep2() {
        var prog = f('programme').value;
        var list = prog === form.getAttribute('data-prog-ausbildung') ? fieldsAus : fieldsOther;
        f('field').innerHTML = '<option value="">Select</option>' + list.map(function (o) {
            var opt = document.createElement('option');
            opt.value = o; opt.textContent = o;
            return opt.outerHTML;
        }).join('');
        var isExperience = JSON.parse(form.getAttribute('data-prog-experience')).indexOf(prog) !== -1;
        document.getElementById('tnExtraLabel').textContent = isExperience ? 'Experience in years' : 'Academic percentage';
        f('extra').max = isExperience ? 40 : 100;
        document.getElementById('tnExtraTip').setAttribute('data-tip', isExperience
            ? 'Total years of work experience in your field, e.g. 2. Enter 0 if you have none.'
            : 'Your overall percentage in your highest qualification, e.g. 78.5.');
    }

    var step = 1;
    function goStep(n, ref) {
        step = n;
        steps.forEach(function (s) { s.hidden = Number(s.getAttribute('data-step')) !== n; });
        if (n === 2) {
            actionInput.value = 'details';
            document.getElementById('tnFormSub').textContent = 'A few optional details help our counsellors prepare for your call.';
            showAlert('You are registered' + (ref ? ' (Ref ' + ref + ')' : '') + '. Add optional details below, or skip.', 'ok');
        }
    }

    function post() {
        var data = new FormData(form);
        data.append('ajax', '1');
        return fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin' })
            .then(function (r) { return r.json(); });
    }

    function busy(btn, on, label) {
        btn.disabled = on;
        if (on) { btn.dataset.label = btn.innerHTML; btn.textContent = label; }
        else if (btn.dataset.label) { btn.innerHTML = btn.dataset.label; }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (step === 1) {
            clearAll();
            if (!validate(step1Fields)) { showAlert('Please fix the highlighted fields.', 'error'); return; }
            var btn = document.getElementById('tnSubmit');
            busy(btn, true, 'Registering…');
            post().then(function (res) {
                busy(btn, false);
                if (res.ok) { prepareStep2(); goStep(2, res.ref); return; }
                Object.keys(res.errors || {}).forEach(function (k) { if (k !== 'form') { setError(k, res.errors[k]); } });
                showAlert((res.errors && (res.errors.form || res.errors.phone)) || 'Please check the highlighted fields.', 'error');
            }).catch(function () {
                busy(btn, false);
                showAlert('Network problem. Please check your connection and try again.', 'error');
            });
        } else {
            clearAll();
            if (!validate(step2Fields)) { showAlert('Please fix the highlighted fields, or press Skip.', 'error'); return; }
            var fin = document.getElementById('tnFinish');
            busy(fin, true, 'Saving…');
            post().then(function (res) {
                window.location.href = (res && res.redirect) || 'confirmationpage.php';
            }).catch(function () {
                window.location.href = 'confirmationpage.php';
            });
        }
    });

    document.getElementById('tnSkip').addEventListener('click', function () {
        window.location.href = 'confirmationpage.php';
    });
})();

/*
 * Form help tooltips: click (or Enter/Space on) the "i" next to a label to
 * show what to enter. One bubble at a time; closes on a second click,
 * outside click or Esc. The icon sits inside a <label>, so the click is
 * stopped from focusing the input.
 */
(function () {
    'use strict';
    var open = null;

    function close() {
        if (!open) { return; }
        open.tip.setAttribute('aria-expanded', 'false');
        open.bubble.remove();
        open = null;
    }

    function show(tip) {
        var bubble = document.createElement('span');
        bubble.className = 'tn-bubble';
        bubble.setAttribute('role', 'tooltip');
        bubble.id = 'tnBubble';
        bubble.textContent = tip.getAttribute('data-tip');
        bubble.style.setProperty('--tn-arrow-x', Math.max(8, tip.offsetLeft + 2) + 'px');
        tip.parentNode.appendChild(bubble);
        tip.setAttribute('aria-expanded', 'true');
        tip.setAttribute('aria-describedby', 'tnBubble');
        open = { tip: tip, bubble: bubble };
    }

    function toggle(tip) {
        var same = open && open.tip === tip;
        close();
        if (!same) { show(tip); }
    }

    document.addEventListener('click', function (ev) {
        var tip = ev.target.closest ? ev.target.closest('.tn-tip') : null;
        if (tip) {
            ev.preventDefault();
            ev.stopPropagation();
            toggle(tip);
        } else if (open && !open.bubble.contains(ev.target)) {
            close();
        }
    }, true);

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { close(); return; }
        if ((ev.key === 'Enter' || ev.key === ' ') && ev.target.classList && ev.target.classList.contains('tn-tip')) {
            ev.preventDefault();
            toggle(ev.target);
        }
    });
})();

/*
 * Floating page arrow (bottom-right). Points down while there is another
 * section below and moves to it; on the last section it points up and goes
 * back to the first. Works with page-piling (desktop) and normal scrolling
 * (mobile). Only runs on pages with more than one section.
 */
(function () {
    'use strict';
    var sections = Array.prototype.slice.call(document.querySelectorAll('#pagepiling > section'));
    if (sections.length < 2) { return; }

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'tn-page-arrow';
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    document.body.appendChild(btn);

    function piling() { return !!document.querySelector('.pp-section') && window.jQuery && jQuery.fn.pagepiling && jQuery.fn.pagepiling.moveSectionDown; }

    function currentIndex() {
        if (piling()) {
            var active = document.querySelector('.pp-section.active');
            return Math.max(0, sections.indexOf(active));
        }
        // normal scrolling: the last section whose top has passed the middle of the screen
        var idx = 0, mid = window.innerHeight / 2;
        sections.forEach(function (s, i) { if (s.getBoundingClientRect().top <= mid) { idx = i; } });
        // at the very bottom of the page counts as the last section
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) { idx = sections.length - 1; }
        return idx;
    }

    function update() {
        var last = currentIndex() >= sections.length - 1;
        btn.classList.toggle('is-up', last);
        btn.setAttribute('aria-label', last ? 'Back to top' : 'Next section');
        btn.title = last ? 'Back to top' : 'Next section';
    }

    btn.addEventListener('click', function () {
        var i = currentIndex(), last = i >= sections.length - 1;
        if (piling()) {
            if (last) { jQuery.fn.pagepiling.moveTo(1); } else { jQuery.fn.pagepiling.moveSectionDown(); }
        } else if (last) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            sections[i + 1].scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    // page-piling switches the "active" class on sections; normal pages scroll
    if (window.MutationObserver) {
        var mo = new MutationObserver(update);
        sections.forEach(function (s) { mo.observe(s, { attributes: true, attributeFilter: ['class'] }); });
    }
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
})();

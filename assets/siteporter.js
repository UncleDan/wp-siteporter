/* Site Porter: carries the work on while the page is open, and asks before deleting. GPL v3 or later. */
(function () {
    'use strict';
    document.querySelectorAll('.siteporter form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.confirm)) { e.preventDefault(); } });
    });
    document.querySelectorAll('.siteporter form').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!e.defaultPrevented) { setTimeout(function () { f.querySelectorAll('button').forEach(function (b) { b.disabled = true; }); }, 0); }
        });
    });
    // Only the fields of the chosen repetition.
    function choose() {
        var on = document.querySelector('.siteporter [name=repeat]:checked');
        document.querySelectorAll('.siteporter [data-if]').forEach(function (f) {
            var show = on && f.dataset.if.split(' ').indexOf(on.value) >= 0;
            f.hidden = !show; f.disabled = !show;
        });
    }
    document.querySelectorAll('.siteporter [name=repeat]').forEach(function (r) { r.addEventListener('change', choose); });
    choose();
    var root = document.querySelector('.siteporter');
    document.querySelectorAll('[data-siteporter-run]').forEach(function (d, i) {
        var bar = d.querySelector('progress'), button = d.querySelector('button'), failures = 0;
        var form = root.querySelector('form');
        function step() {
            var data = new FormData();
            form.querySelectorAll('input[type=hidden]').forEach(function (h) { data.append(h.name, h.value); });
            data.set('action2', 'advance'); data.set('id', d.dataset.siteporterRun);
            button.hidden = true;
            fetch(form.getAttribute('action'), {method: 'POST', body: data, credentials: 'same-origin'}).then(function (r) {
                if (!r.ok) { throw new Error(); }
                return r.json();
            }).then(function (x) {
                failures = 0; bar.value = x.percent;
                if (x.done) { location.href = form.getAttribute('action'); } else { setTimeout(step, 400); }
            }).catch(function () {
                if (++failures < 5) { setTimeout(step, 2000 * failures); } else { failures = 0; button.hidden = false; }
            });
        }
        button.addEventListener('click', step);
        if (i === 0) { step(); }
    });
})();

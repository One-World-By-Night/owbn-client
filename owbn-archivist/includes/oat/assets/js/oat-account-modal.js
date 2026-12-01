/**
 * The account window for a character: opened from a ✓/✗ button (button.oat-acct[data-char-id]) anywhere on the page,
 * the Registry and the Reports list alike. Shows the character's account, finds another, and connects it; afterwards
 * every mark on the page for each character connected turns to ✓.
 *
 * Expects a global `oatAccountConfig` with ajaxUrl, nonce and i18n.
 */
(function() {
    'use strict';

    var config = window.oatAccountConfig;
    if (!config) return;
    var i18n = config.i18n || {};

    var dlg = null;
    var acct = { charId: 0, choice: null, timer: null, busy: false };

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function(ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function fmt(str) {
        var args = Array.prototype.slice.call(arguments, 1);
        var i = 0;
        return String(str).replace(/%(\d+\$)?([sd])/g, function(m, pos) {
            var v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
            return v == null ? '' : String(v);
        });
    }

    function postRaw(action, data, cb) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('nonce', config.nonce);
        for (var k in data) fd.append(k, data[k]);
        fetch(config.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(r) { cb(!!(r && r.success), r ? r.data : null); })
            .catch(function() { cb(false, null); });
    }

    function dlgEl(sel) { return dlg.querySelector(sel); }

    function setMsg(text, kind) {
        var el = dlgEl('.oat-acct-msg');
        el.textContent = text || '';
        el.className = 'oat-acct-msg' + (kind ? ' oat-acct-' + kind : '');
    }

    function ensureDialog() {
        if (dlg) return dlg;
        dlg = document.createElement('dialog');
        dlg.className = 'oat-acct-dialog';
        dlg.setAttribute('aria-labelledby', 'oat-acct-title');
        dlg.innerHTML = '<h3 id="oat-acct-title" class="oat-acct-title"></h3>'
            + '<p class="oat-acct-current"></p>'
            + '<p class="oat-acct-note"></p>'
            + '<div class="oat-acct-find"><label>' + esc(i18n.acctFind)
            + '<input type="text" class="oat-acct-search" autocomplete="off" placeholder="' + esc(i18n.acctFindHint) + '"></label>'
            + '<ul class="oat-acct-results"></ul></div>'
            + '<p class="oat-acct-msg" aria-live="polite"></p>'
            + '<div class="oat-acct-actions">'
            + '<button type="button" class="button button-primary oat-acct-confirm" hidden></button>'
            + '<button type="button" class="button oat-acct-close">' + esc(i18n.acctClose) + '</button>'
            + '</div>';
        document.body.appendChild(dlg);

        dlgEl('.oat-acct-close').addEventListener('click', function() { dlg.close(); });

        dlgEl('.oat-acct-search').addEventListener('input', function() {
            var term = this.value.trim();
            clearTimeout(acct.timer);
            acct.choice = null;
            dlgEl('.oat-acct-confirm').hidden = true;
            if (term.length < 2) {
                dlgEl('.oat-acct-results').innerHTML = '';
                setMsg('');
                return;
            }
            acct.timer = setTimeout(function() { searchAccounts(term); }, 300);
        });

        dlgEl('.oat-acct-results').addEventListener('click', function(e) {
            var btn = e.target.closest('button[data-user-id]');
            if (!btn) return;
            dlg.querySelectorAll('.oat-acct-results button').forEach(function(b) { b.setAttribute('aria-pressed', 'false'); });
            btn.setAttribute('aria-pressed', 'true');
            acct.choice = { id: parseInt(btn.getAttribute('data-user-id'), 10), name: btn.getAttribute('data-user-name') };
            var confirm = dlgEl('.oat-acct-confirm');
            confirm.textContent = fmt(i18n.acctConnectTo, acct.choice.name);
            confirm.hidden = false;
            setMsg('');
        });

        dlgEl('.oat-acct-confirm').addEventListener('click', function() {
            if (!acct.choice || acct.busy) return;
            acct.busy = true;
            this.disabled = true;
            setMsg(i18n.acctSaving);
            var confirmBtn = this;
            postRaw('owc_oat_link_account', { character_id: acct.charId, user_id: acct.choice.id }, function(ok, data) {
                acct.busy = false;
                confirmBtn.disabled = false;
                if (!ok || !data) {
                    setMsg(typeof data === 'string' && data ? data : i18n.acctFailed, 'error');
                    return;
                }
                var linked = data.linked || [];
                if (!linked.length) {
                    setMsg(i18n.acctSame, 'ok');
                    return;
                }
                linked.forEach(function(id) { markConnected(id); });
                confirmBtn.hidden = true;
                dlgEl('.oat-acct-find').hidden = true;
                dlgEl('.oat-acct-note').textContent = '';
                var name = data.account_name || acct.choice.name;
                dlgEl('.oat-acct-current').textContent = fmt(i18n.acctCurrent, name);
                setMsg(linked.length === 1 ? fmt(i18n.acctDoneOne, name) : fmt(i18n.acctDoneMany, linked.length, name), 'ok');
            });
        });
        return dlg;
    }

    function searchAccounts(term) {
        var url = config.ajaxUrl + (config.ajaxUrl.indexOf('?') === -1 ? '?' : '&')
            + 'action=owc_oat_search_users&nonce=' + encodeURIComponent(config.nonce) + '&term=' + encodeURIComponent(term);
        fetch(url, { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(rows) {
                if (dlgEl('.oat-acct-search').value.trim() !== term) return;
                rows = Array.isArray(rows) ? rows : [];
                var list = dlgEl('.oat-acct-results');
                if (!rows.length) {
                    list.innerHTML = '';
                    setMsg(i18n.acctNoMatch);
                    return;
                }
                setMsg('');
                list.innerHTML = rows.map(function(row) {
                    var label = row.email ? row.display_name + ' — ' + row.email : row.label;
                    return '<li><button type="button" aria-pressed="false" data-user-id="' + (parseInt(row.id, 10) || 0)
                        + '" data-user-name="' + esc(row.display_name) + '">' + esc(label) + '</button></li>';
                }).join('');
            })
            .catch(function() { setMsg(i18n.acctFailed, 'error'); });
    }

    function markConnected(id) {
        document.querySelectorAll('.oat-acct[data-char-id="' + id + '"]').forEach(function(el) {
            el.classList.remove('oat-acct-off');
            el.classList.add('oat-acct-on');
            el.textContent = '✓';
            el.setAttribute('title', i18n.connected);
            el.setAttribute('aria-label', i18n.connected);
        });
    }

    function openAccountDialog(charId, charName) {
        ensureDialog();
        acct.charId = charId;
        acct.choice = null;
        acct.busy = false;
        dlgEl('.oat-acct-title').textContent = fmt(i18n.acctTitle, charName);
        dlgEl('.oat-acct-current').textContent = i18n.loading;
        dlgEl('.oat-acct-note').textContent = '';
        dlgEl('.oat-acct-search').value = '';
        dlgEl('.oat-acct-results').innerHTML = '';
        dlgEl('.oat-acct-find').hidden = false;
        dlgEl('.oat-acct-confirm').hidden = true;
        dlgEl('.oat-acct-confirm').disabled = false;
        setMsg('');
        if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
        postRaw('owc_oat_link_account', { character_id: charId, preview: 1 }, function(ok, data) {
            if (acct.charId !== charId) return;
            if (!ok || !data) {
                dlgEl('.oat-acct-current').textContent = '';
                dlgEl('.oat-acct-find').hidden = true;
                setMsg(typeof data === 'string' && data ? data : i18n.acctFailed, 'error');
                return;
            }
            dlgEl('.oat-acct-current').textContent = data.connected ? fmt(i18n.acctCurrent, data.account_name) : i18n.acctNone;
            var note = '';
            if (data.connected) {
                note = i18n.acctMoveOne;
            } else if (data.others === 1) {
                note = fmt(i18n.acctOtherOne, data.player_email);
            } else if (data.others > 1) {
                note = fmt(i18n.acctOtherMany, data.others, data.player_email);
            }
            dlgEl('.oat-acct-note').textContent = note;
            dlgEl('.oat-acct-search').focus();
        });
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('button.oat-acct[data-char-id]');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        openAccountDialog(parseInt(btn.getAttribute('data-char-id'), 10) || 0, btn.getAttribute('data-char-name') || '');
    });
})();

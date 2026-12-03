
/* compare.js — shared compare-selection logic (shop.php + compare.php)
 * State lives in localStorage (with an in-memory fallback if storage is blocked).
 * Every write is wrapped in try/catch.
 */
(function (w) {
    'use strict';

    var SCOPE = String(w.SB_COMPARE_SCOPE || 'browser');
    var KEY = 'sb_compare_ids_' + SCOPE;
    var FIELDS_KEY = 'sb_compare_fields_' + SCOPE;

    var MAX = 3;
    var MIN = 2;

    var memIds = [];
    var memFields = null;
    var listeners = [];

    function readIds() {
        try {
            var a = JSON.parse(localStorage.getItem(KEY) || '[]');

            return Array.isArray(a)
                ? a.map(Number).filter(Boolean).slice(0, MAX)
                : [];

        } catch (e) {
            return memIds.slice();
        }
    }

    function writeIds(ids) {
        memIds = ids.slice();

        try {
            localStorage.setItem(KEY, JSON.stringify(ids));
        } catch (e) {
            // Storage blocked: use in-memory storage.
        }

        listeners.forEach(function (fn) {
            fn(ids.slice());
        });
    }

    var SBCompare = {
        MAX: MAX,
        MIN: MIN,

        ids: readIds,

        has: function (id) {
            return readIds().indexOf(Number(id)) !== -1;
        },

        add: function (id) {
            id = Number(id);

            var ids = readIds();

            if (ids.indexOf(id) !== -1) {
                return { ok: true };
            }

            if (ids.length >= MAX) {
                return {
                    ok: false,
                    reason: 'limit'
                };
            }

            ids.push(id);
            writeIds(ids);

            return { ok: true };
        },

        remove: function (id) {
            writeIds(
                readIds().filter(function (x) {
                    return x !== Number(id);
                })
            );
        },

        set: function (ids) {
            writeIds(
                ids.map(Number)
                    .filter(Boolean)
                    .slice(0, MAX)
            );
        },

        clear: function () {
            writeIds([]);
        },

        url: function () {
            return 'compare.php?ids=' + readIds().join(',');
        },

        onChange: function (fn) {
            listeners.push(fn);
        },

        /* Saved default template of visible comparison fields */
        getFields: function () {
            try {
                var f = JSON.parse(
                    localStorage.getItem(FIELDS_KEY) || 'null'
                );

                return Array.isArray(f) ? f : null;

            } catch (e) {
                return memFields;
            }
        },

        saveFields: function (arr) {
            memFields = arr.slice();

            try {
                localStorage.setItem(
                    FIELDS_KEY,
                    JSON.stringify(arr)
                );

                return true;

            } catch (e) {
                return false;
            }
        },

        clearFields: function () {
            memFields = null;

            try {
                localStorage.removeItem(FIELDS_KEY);
            } catch (e) {
                // Ignore storage errors.
            }
        },

        /* Visible and screen-reader feedback */
        toast: function (msg, kind) {
            var el = document.getElementById('sbStatus');

            if (!el) {
                return;
            }

            el.textContent = msg;
            el.className = 'sb-toast' + (kind ? ' is-' + kind : '');
            el.hidden = false;

            clearTimeout(el._t);

            el._t = setTimeout(function () {
                el.hidden = true;
            }, 4000);
        }
    };

    w.SBCompare = SBCompare;

})(window);

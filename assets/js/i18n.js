/**
 * i18n.js — SigmaBuys Multi-Language Engine
 * ------------------------------------------------------------------
 * Usage:
 *   1. Include this file + a translation file BEFORE closing </body>
 *   2. Add data-i18n="key" to any element you want translated
 *   3. The engine applies translations on load and on language change
 *
 * Language switcher: renders automatically into #lang-switcher
 * ------------------------------------------------------------------
 */

(function () {
    'use strict';

    const STORAGE_KEY = 'sb_lang';
    const DEFAULT_LANG = 'en';
    const SUPPORTED_LANGS = {
        en: { label: 'English', flag: '🇬🇧', dir: 'ltr' },
        fr: { label: 'Français', flag: '🇫🇷', dir: 'ltr' },
        es: { label: 'Español', flag: '🇪🇸', dir: 'ltr' },
        ar: { label: 'العربية', flag: '🇸🇦', dir: 'rtl' },
        ur: { label: 'اردو',    flag: '🇵🇰', dir: 'rtl' },
    };

    // ── Public API ────────────────────────────────────────────────
    window.I18n = {
        current: DEFAULT_LANG,
        translations: {},

        /** Register a language's translation object */
        register(langCode, data) {
            this.translations[langCode] = data;
        },

        /** Translate a key, optionally interpolating {{vars}} */
        t(key, vars = {}) {
            const dict = this.translations[this.current] || this.translations[DEFAULT_LANG] || {};
            let str = dict[key] || this.translations[DEFAULT_LANG]?.[key] || key;
            Object.entries(vars).forEach(([k, v]) => {
                str = str.replace(new RegExp(`{{${k}}}`, 'g'), v);
            });
            return str;
        },

        /** Apply all data-i18n translations to the document */
        applyAll() {
            document.querySelectorAll('[data-i18n]').forEach(el => {
                const key = el.getAttribute('data-i18n');
                const attr = el.getAttribute('data-i18n-attr'); // e.g. "placeholder"
                const translated = this.t(key);
                if (attr) {
                    el.setAttribute(attr, translated);
                } else {
                    // Preserve child elements (icons etc.) — only update text nodes
                    const icons = Array.from(el.querySelectorAll('i, svg, img'));
                    const iconHTML = icons.map(i => i.outerHTML).join('');
                    if (icons.length > 0) {
                        // Put icons back after translation text
                        el.innerHTML = translated + ' ' + iconHTML;
                    } else {
                        el.textContent = translated;
                    }
                }
            });

            // Handle placeholders separately for inputs
            document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
                el.placeholder = this.t(el.getAttribute('data-i18n-placeholder'));
            });
        },

        /** Switch to a new language and persist choice */
        setLanguage(lang) {
            if (!SUPPORTED_LANGS[lang]) return;
            this.current = lang;
            localStorage.setItem(STORAGE_KEY, lang);

            // Apply RTL/LTR direction
            const dir = SUPPORTED_LANGS[lang].dir;
            document.documentElement.setAttribute('lang', lang);
            document.documentElement.setAttribute('dir', dir);
            document.body.setAttribute('dir', dir);

            this.applyAll();
            this._updateSwitcherUI();
        },

        /** Initialize: detect saved language, build switcher, apply translations */
        init() {
            const saved = localStorage.getItem(STORAGE_KEY) || DEFAULT_LANG;
            this.current = SUPPORTED_LANGS[saved] ? saved : DEFAULT_LANG;
            document.documentElement.setAttribute('lang', this.current);
            document.documentElement.setAttribute('dir', SUPPORTED_LANGS[this.current].dir);
            document.body.setAttribute('dir', SUPPORTED_LANGS[this.current].dir);

            this._buildSwitcher();

            // Apply after a microtask so all translation files (loaded async) are ready
            Promise.resolve().then(() => this.applyAll());
        },

        /** Build the dropdown UI into any element with id="lang-switcher" */
        _buildSwitcher() {
            const container = document.getElementById('lang-switcher');
            if (!container) return;

            const currentMeta = SUPPORTED_LANGS[this.current];
            container.innerHTML = `
                <div class="lang-trigger" id="langTrigger" aria-haspopup="listbox" aria-expanded="false" tabindex="0">
                    <span class="lang-flag">${currentMeta.flag}</span>
                    <span class="lang-label">${currentMeta.label}</span>
                    <i class="fa-solid fa-chevron-down lang-caret"></i>
                </div>
                <ul class="lang-dropdown" role="listbox" id="langDropdown">
                    ${Object.entries(SUPPORTED_LANGS).map(([code, meta]) => `
                        <li role="option" class="lang-option ${code === this.current ? 'active' : ''}"
                            data-lang="${code}" tabindex="0">
                            <span class="lang-flag">${meta.flag}</span>
                            <span>${meta.label}</span>
                        </li>
                    `).join('')}
                </ul>
            `;

            const trigger  = container.querySelector('#langTrigger');
            const dropdown = container.querySelector('#langDropdown');

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = dropdown.classList.toggle('open');
                trigger.setAttribute('aria-expanded', open);
            });

            trigger.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    dropdown.classList.toggle('open');
                }
            });

            container.querySelectorAll('.lang-option').forEach(opt => {
                opt.addEventListener('click', () => {
                    this.setLanguage(opt.dataset.lang);
                    dropdown.classList.remove('open');
                });
                opt.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        this.setLanguage(opt.dataset.lang);
                        dropdown.classList.remove('open');
                    }
                });
            });

            document.addEventListener('click', () => {
                dropdown.classList.remove('open');
                trigger.setAttribute('aria-expanded', 'false');
            });
        },

        /** Refresh the active state in the switcher after a language change */
        _updateSwitcherUI() {
            const meta      = SUPPORTED_LANGS[this.current];
            const trigger   = document.getElementById('langTrigger');
            const dropdown  = document.getElementById('langDropdown');
            if (!trigger || !dropdown) return;

            trigger.querySelector('.lang-flag').textContent  = meta.flag;
            trigger.querySelector('.lang-label').textContent = meta.label;
            dropdown.querySelectorAll('.lang-option').forEach(opt => {
                opt.classList.toggle('active', opt.dataset.lang === this.current);
            });
        },
    };

    // Auto-init after DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => I18n.init());
    } else {
        I18n.init();
    }
})();

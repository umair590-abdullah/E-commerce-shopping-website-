/**
 * chat_widget.js — SigmaBuys Floating Support Chat
 * ------------------------------------------------------------------
 * Injects a floating chat bubble + panel into every page.
 * Smart FAQ quick-replies (no backend needed) + link to full support.
 * Translations pulled from I18n.t() if i18n.js is loaded.
 * ------------------------------------------------------------------
 */

(function () {
    'use strict';

    // Helper: translate or fallback to English default
    function t(key) {
        if (window.I18n && typeof window.I18n.t === 'function') {
            return window.I18n.t(key);
        }
        // Fallback defaults
        const defaults = {
            chat_title:        'SigmaBuys Support',
            chat_subtitle:     'Typically replies in a few hours',
            chat_welcome:      'Hi there! 👋 How can we help you today?',
            chat_faq_1:        'How do I track my order?',
            chat_faq_2:        "What's the return policy?",
            chat_faq_3:        'Do you ship internationally?',
            chat_faq_4:        'How do I contact support?',
            chat_placeholder:  'Type a message...',
            chat_send:         'Send',
            chat_order_track:  'You can track your order in your Profile → My Orders page.',
            chat_return_policy:'We offer a 30-day hassle-free return. Visit our support page for details.',
            chat_shipping_intl:'Yes! We ship internationally. Shipping rates vary by country.',
            chat_faq_redirect: 'Let me take you to our full support centre →',
        };
        return defaults[key] || key;
    }

    // FAQ answer map
    const FAQ_ANSWERS = {
        chat_faq_1: 'chat_order_track',
        chat_faq_2: 'chat_return_policy',
        chat_faq_3: 'chat_shipping_intl',
        chat_faq_4: 'chat_faq_redirect',
    };

    const SUPPORT_URL = '/umair/sigmabuys/public/support.php';

    // ── Build HTML ──────────────────────────────────────────────
    function buildWidget() {
        const widget = document.createElement('div');
        widget.id = 'sb-chat-widget';
        widget.innerHTML = `
            <!-- Bubble -->
            <button id="sb-chat-bubble" aria-label="Open support chat" aria-expanded="false">
                <i class="fa-solid fa-headset"></i>
                <span id="sb-chat-badge">1</span>
            </button>

            <!-- Panel -->
            <div id="sb-chat-panel" role="dialog" aria-label="Support Chat" aria-modal="true">
                <div class="sb-panel-header">
                    <div class="sb-avatar"><i class="fa-solid fa-headset"></i></div>
                    <div class="sb-header-text">
                        <h4 id="sb-title">${t('chat_title')}</h4>
                        <p id="sb-subtitle">${t('chat_subtitle')}</p>
                    </div>
                    <button class="sb-close-btn" id="sb-close-btn" aria-label="Close chat">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="sb-messages" id="sb-messages"></div>

                <div class="sb-quick-replies" id="sb-quick-replies">
                    ${Object.keys(FAQ_ANSWERS).map(key => `
                        <button class="sb-qr-btn" data-faq="${key}">${t(key)}</button>
                    `).join('')}
                </div>

                <div class="sb-input-area">
                    <input type="text" id="sb-input" placeholder="${t('chat_placeholder')}" maxlength="500">
                    <button class="sb-send-btn" id="sb-send-btn" aria-label="${t('chat_send')}">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(widget);
    }

    // ── Message helpers ─────────────────────────────────────────
    function addMsg(text, type) {
        const msgs = document.getElementById('sb-messages');
        if (!msgs) return;
        const div = document.createElement('div');
        div.className = `sb-msg ${type}`;
        div.textContent = text;
        msgs.appendChild(div);
        msgs.scrollTop = msgs.scrollHeight;
    }

    function addBotMsg(text, delay = 600) {
        setTimeout(() => addMsg(text, 'bot'), delay);
    }

    function addLinkMsg(text, url, delay = 700) {
        setTimeout(() => {
            const msgs = document.getElementById('sb-messages');
            if (!msgs) return;
            const div = document.createElement('div');
            div.className = 'sb-msg bot';
            const a = document.createElement('a');
            a.href = url;
            a.textContent = text;
            a.style.cssText = 'color:#1f6f4a;font-weight:600;text-decoration:underline;';
            div.appendChild(a);
            msgs.appendChild(div);
            msgs.scrollTop = msgs.scrollHeight;
        }, delay);
    }

    // ── Open / close ────────────────────────────────────────────
    let initialized = false;

    function openPanel() {
        const bubble = document.getElementById('sb-chat-bubble');
        const panel  = document.getElementById('sb-chat-panel');
        if (!bubble || !panel) return;

        bubble.classList.add('open');
        panel.classList.add('open');
        bubble.setAttribute('aria-expanded', 'true');

        // Hide notification badge
        const badge = document.getElementById('sb-chat-badge');
        if (badge) badge.style.display = 'none';

        // Show welcome message on first open
        if (!initialized) {
            initialized = true;
            addBotMsg(t('chat_welcome'), 300);
        }

        setTimeout(() => document.getElementById('sb-input')?.focus(), 350);
    }

    function closePanel() {
        const bubble = document.getElementById('sb-chat-bubble');
        const panel  = document.getElementById('sb-chat-panel');
        if (!bubble || !panel) return;
        bubble.classList.remove('open');
        panel.classList.remove('open');
        bubble.setAttribute('aria-expanded', 'false');
    }

    // ── FAQ quick-reply handler ─────────────────────────────────
    function handleFAQ(faqKey) {
        // Show user "message" (the question)
        addMsg(t(faqKey), 'user');

        const answerKey = FAQ_ANSWERS[faqKey];
        if (answerKey === 'chat_faq_redirect') {
            addLinkMsg(t('chat_faq_redirect'), SUPPORT_URL, 700);
        } else {
            addBotMsg(t(answerKey), 700);
        }
    }

    // ── User message handler ────────────────────────────────────
    function handleUserMessage() {
        const input = document.getElementById('sb-input');
        if (!input) return;
        const text = input.value.trim();
        if (!text) return;

        addMsg(text, 'user');
        input.value = '';

        // Simple keyword matching
        const lower = text.toLowerCase();
        if (lower.includes('track') || lower.includes('order') || lower.includes('order status')) {
            addBotMsg(t('chat_order_track'), 700);
        } else if (lower.includes('return') || lower.includes('refund') || lower.includes('exchange')) {
            addBotMsg(t('chat_return_policy'), 700);
        } else if (lower.includes('ship') || lower.includes('international') || lower.includes('delivery')) {
            addBotMsg(t('chat_shipping_intl'), 700);
        } else {
            // Escalate to support page
            addBotMsg("I'm redirecting you to our support team for a more detailed answer.", 700);
            addLinkMsg(t('chat_faq_redirect'), SUPPORT_URL, 1300);
        }
    }

    // ── Bind events ─────────────────────────────────────────────
    function bindEvents() {
        const bubble  = document.getElementById('sb-chat-bubble');
        const closeBtn= document.getElementById('sb-close-btn');
        const sendBtn = document.getElementById('sb-send-btn');
        const input   = document.getElementById('sb-input');
        const qrArea  = document.getElementById('sb-quick-replies');

        bubble?.addEventListener('click',  () => {
            const panel = document.getElementById('sb-chat-panel');
            panel?.classList.contains('open') ? closePanel() : openPanel();
        });

        closeBtn?.addEventListener('click', closePanel);

        sendBtn?.addEventListener('click', handleUserMessage);

        input?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') handleUserMessage();
        });

        qrArea?.addEventListener('click', (e) => {
            const btn = e.target.closest('.sb-qr-btn');
            if (btn) handleFAQ(btn.dataset.faq);
        });

        // Re-translate on language change
        document.addEventListener('sb:langchange', refreshTranslations);
    }

    // Update widget strings when language changes
    function refreshTranslations() {
        const title    = document.getElementById('sb-title');
        const subtitle = document.getElementById('sb-subtitle');
        const input    = document.getElementById('sb-input');
        const qrBtns   = document.querySelectorAll('.sb-qr-btn');

        if (title)    title.textContent        = t('chat_title');
        if (subtitle) subtitle.textContent     = t('chat_subtitle');
        if (input)    input.placeholder        = t('chat_placeholder');

        qrBtns.forEach(btn => {
            btn.textContent = t(btn.dataset.faq);
        });
    }

    // ── Init ────────────────────────────────────────────────────
    function init() {
        buildWidget();
        bindEvents();

        // Patch I18n.setLanguage to also fire the widget refresh
        if (window.I18n) {
            const origSet = window.I18n.setLanguage.bind(window.I18n);
            window.I18n.setLanguage = function (lang) {
                origSet(lang);
                refreshTranslations();
            };
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

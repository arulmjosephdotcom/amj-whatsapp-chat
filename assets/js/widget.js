(function () {
    const widget = document.querySelector('.amj-whatsapp-widget');
    if (!widget) {
        return;
    }

    const badge = widget.querySelector('.amj-whatsapp-badge');
    const popup = widget.querySelector('.amj-whatsapp-popup');
    const closeButton = widget.querySelector('.amj-whatsapp-close');
    const startButton = widget.querySelector('.amj-whatsapp-start');
    const chatUrl = widget.dataset.chatUrl;

    const createRipple = (element, event) => {
        const rect = element.getBoundingClientRect();
        const ripple = document.createElement('span');
        const size = Math.max(rect.width, rect.height);
        ripple.className = 'amj-whatsapp-ripple';
        ripple.style.width = ripple.style.height = size + 'px';
        const x = event.clientX ? event.clientX - rect.left : rect.width / 2;
        const y = event.clientY ? event.clientY - rect.top : rect.height / 2;
        ripple.style.left = x - size / 2 + 'px';
        ripple.style.top = y - size / 2 + 'px';
        element.appendChild(ripple);
        ripple.addEventListener('animationend', () => {
            ripple.remove();
        });
    };

    const attachRipple = (element) => {
        if (!element) {
            return;
        }
        element.addEventListener('click', (event) => {
            if (event.button !== 0 && event.button !== undefined) {
                return;
            }
            createRipple(element, event);
        });
    };

    attachRipple(badge);
    attachRipple(startButton);
    attachRipple(closeButton);

    const creditLabel = window.AMJWhatsAppChat && window.AMJWhatsAppChat.creditLabel ? window.AMJWhatsAppChat.creditLabel : 'Powered by';
    const credit = (() => {
        return Array.from(widget.querySelectorAll('span, div')).find((node) => node.textContent && node.textContent.indexOf(creditLabel) !== -1) || null;
    })();
    const enforceCreditVisibility = () => {
        if (!credit) {
            return;
        }
        const style = window.getComputedStyle(credit);
        if (style.visibility === 'hidden') {
            credit.style.setProperty('visibility', 'visible', 'important');
        }
        if (parseFloat(style.opacity) < 0.5) {
            credit.style.setProperty('opacity', '0.85', 'important');
        }
        if (style.display === 'none') {
            credit.style.setProperty('display', 'flex', 'important');
        }
    };

    if (credit) {
        enforceCreditVisibility();
        const creditObserver = new MutationObserver(enforceCreditVisibility);
        creditObserver.observe(credit, { attributes: true, attributeFilter: ['style', 'class'] });
        setInterval(enforceCreditVisibility, 2500);
    }

    const openPopup = () => {
        widget.classList.add('is-open');
        popup.setAttribute('aria-hidden', 'false');
    };

    const closePopup = () => {
        widget.classList.remove('is-open');
        popup.setAttribute('aria-hidden', 'true');
    };

    if (badge) {
        badge.addEventListener('click', () => {
            if (widget.classList.contains('is-open')) {
                closePopup();
            } else {
                openPopup();
            }
        });
    }

    if (closeButton) {
        closeButton.addEventListener('click', closePopup);
    }

    const delay = window.AMJWhatsAppChat ? parseInt(window.AMJWhatsAppChat.delay, 10) : 0;
    if (!isNaN(delay) && delay > 0) {
        setTimeout(openPopup, delay);
    }
})();

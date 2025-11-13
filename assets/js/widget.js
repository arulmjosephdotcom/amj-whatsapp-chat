(function () {
    const widget = document.querySelector('.amj-whatsapp-widget');
    if (!widget) {
        return;
    }

    const badge = widget.querySelector('.amj-whatsapp-badge');
    const popup = widget.querySelector('.amj-whatsapp-popup');
    const closeButton = widget.querySelector('.amj-whatsapp-close');
    const startButton = widget.querySelector('.amj-whatsapp-start');
    
    // Get agents data
    const agentsData = widget.dataset.agents;
    let agents = [];
    try {
        agents = JSON.parse(agentsData);
    } catch (e) {
        console.error('Failed to parse agents data:', e);
        return;
    }

    if (!agents || agents.length === 0) {
        return;
    }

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
    const credit = widget.querySelector('.amj-whatsapp-credit');
    
    const enforceCreditVisibility = () => {
        if (!credit) {
            return;
        }
        
        // Force all important styles
        credit.style.setProperty('display', 'flex', 'important');
        credit.style.setProperty('visibility', 'visible', 'important');
        credit.style.setProperty('opacity', '1', 'important');
        credit.style.setProperty('pointer-events', 'auto', 'important');
        credit.style.setProperty('position', 'relative', 'important');
        credit.style.setProperty('height', 'auto', 'important');
        credit.style.setProperty('width', 'auto', 'important');
        credit.style.setProperty('overflow', 'visible', 'important');
        credit.style.setProperty('clip', 'auto', 'important');
        credit.style.setProperty('clip-path', 'none', 'important');
        credit.style.setProperty('transform', 'none', 'important');
        credit.style.setProperty('max-height', 'none', 'important');
        credit.style.setProperty('min-height', 'auto', 'important');
        
        // Check computed style and force if hidden
        const computedStyle = window.getComputedStyle(credit);
        if (computedStyle.display === 'none') {
            credit.style.setProperty('display', 'flex', 'important');
            // Force repaint
            credit.offsetHeight;
        }
        if (computedStyle.visibility === 'hidden') {
            credit.style.setProperty('visibility', 'visible', 'important');
        }
        if (parseFloat(computedStyle.opacity) === 0) {
            credit.style.setProperty('opacity', '1', 'important');
        }
        
        // Ensure child elements are visible
        const creditChildren = credit.querySelectorAll('*');
        creditChildren.forEach(child => {
            child.style.setProperty('visibility', 'visible', 'important');
            child.style.setProperty('opacity', '1', 'important');
            child.style.setProperty('display', 'inline', 'important');
            if (child.tagName === 'A') {
                child.style.setProperty('pointer-events', 'auto', 'important');
                child.style.setProperty('cursor', 'pointer', 'important');
            }
        });
    };

    if (credit) {
        enforceCreditVisibility();
        
        // Monitor for any attribute or style changes
        const creditObserver = new MutationObserver(enforceCreditVisibility);
        creditObserver.observe(credit, { 
            attributes: true, 
            attributeFilter: ['style', 'class'],
            subtree: true,
            childList: true
        });
        
        // Aggressive periodic enforcement
        setInterval(enforceCreditVisibility, 500);
        
        // Prevent removal
        const parentObserver = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.removedNodes.forEach((node) => {
                    if (node === credit || (node.contains && node.contains(credit))) {
                        location.reload();
                    }
                });
            });
        });
        
        if (credit.parentNode) {
            parentObserver.observe(credit.parentNode, { childList: true });
        }
        
        // Watch for display style changes on element directly
        const styleObserver = new MutationObserver(() => {
            if (credit.style.display === 'none') {
                enforceCreditVisibility();
            }
        });
        styleObserver.observe(credit, {
            attributes: true,
            attributeFilter: ['style']
        });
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

    // Handle agent card clicks
    const agentCards = widget.querySelectorAll('.amj-agent-card');
    agentCards.forEach((card) => {
        attachRipple(card);
        
        card.addEventListener('click', (event) => {
            event.preventDefault();
            const agentIndex = parseInt(card.dataset.agentIndex, 10);
            
            if (agents[agentIndex]) {
                // Open WhatsApp with the selected agent's URL
                window.open(agents[agentIndex].chat_url, '_blank', 'noopener,noreferrer');
            }
        });
        
        // Add keyboard accessibility
        card.setAttribute('tabindex', '0');
        card.setAttribute('role', 'button');
        card.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                card.click();
            }
        });
    });

    const delay = window.AMJWhatsAppChat ? parseInt(window.AMJWhatsAppChat.delay, 10) : 0;
    if (!isNaN(delay) && delay > 0) {
        setTimeout(openPopup, delay);
    }
})();

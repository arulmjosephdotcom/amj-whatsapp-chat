You’re continuing development on the “AMJ WhatsApp Chat” WordPress plugin (author: Arul M Joseph, plugin URI: https://arulmjoseph.com/apps/whatsapp-widget). The repo currently contains:
- amj-whatsapp-chat.php – main plugin bootstrap with settings, color pickers, credit guard, and front-end rendering that exposes CSS vars for header/button colors and adds a badge pulse animation.
- assets/css/widget.css – styling for badge, popup, ripple/pulse effects, and responsive tweaks.
- assets/js/widget.js – vanilla JS handling badge toggle, close button, credit enforcement, and ripple effects.
- assets/js/admin.js – enqueues WP media uploader & color picker bindings.
- README.md and CHANGELOG.md – up-to-date with release 1.0.0 (2025-11-06).

Key behaviors to preserve:
- Settings page fields: agent details, auto-open delay, display scope, popup header color, start button color (WordPress color picker), and mandatory credit.
- Front-end credit text below the badge, resilient against CSS tampering.
- Start Chat button arrow sits on the right; badge has continuous pulse animation.
- Sanitization via sanitize_options, normalize_color, adjust_color, hex_to_rgba, etc.

When making changes, follow WordPress best practices (escaping output, using sanitized options); keep the credit + link intact; don’t remove color customization or ripple effects unless explicitly asked.

Apply updates requested next.
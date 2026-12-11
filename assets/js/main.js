// Main JS file
document.addEventListener('DOMContentLoaded', function() {
    const accountMenuTrigger = document.getElementById('accountMenuTrigger');
    const accountMenu = document.getElementById('accountMenu');

    if (accountMenuTrigger && accountMenu) {
        const accountMenuWrap = accountMenuTrigger.closest('.account-menu-wrap');
        let closeTimer;

        const closeAccountMenu = (restoreFocus) => {
            accountMenuTrigger.setAttribute('aria-expanded', 'false');
            accountMenu.classList.remove('is-open');
            window.clearTimeout(closeTimer);
            closeTimer = window.setTimeout(() => {
                accountMenu.hidden = true;
            }, 160);
            if (restoreFocus) accountMenuTrigger.focus();
        };

        accountMenuTrigger.addEventListener('click', () => {
            const shouldOpen = accountMenuTrigger.getAttribute('aria-expanded') !== 'true';
            window.clearTimeout(closeTimer);
            accountMenuTrigger.setAttribute('aria-expanded', String(shouldOpen));
            if (shouldOpen) {
                accountMenu.hidden = false;
                window.requestAnimationFrame(() => accountMenu.classList.add('is-open'));
            } else {
                closeAccountMenu(false);
            }
        });

        document.addEventListener('click', event => {
            if (!accountMenuWrap.contains(event.target) && accountMenuTrigger.getAttribute('aria-expanded') === 'true') {
                closeAccountMenu(false);
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && accountMenuTrigger.getAttribute('aria-expanded') === 'true') {
                closeAccountMenu(true);
            }
        });
    }

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-success, .alert-info');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => {
                if (alert.isConnected) alert.remove();
            }, 500);
        }, 5000);
    });
    
    // Tooltip initialization
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (el) {
        if (window.bootstrap && window.bootstrap.Tooltip) {
            return new bootstrap.Tooltip(el);
        }
    });

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduceMotion && 'IntersectionObserver' in window) {
        const revealTargets = document.querySelectorAll(
            '.home-job-card, .home-work-card, .home-stat, .candidate-panel, .stat-card, .feature-card, .candidate-job-card, .candidate-recommendation-card'
        );

        revealTargets.forEach((target, index) => {
            target.classList.add('reveal');
            if (index % 3 === 1) target.classList.add('reveal-delay-1');
            if (index % 3 === 2) target.classList.add('reveal-delay-2');
        });

        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -32px' });

        revealTargets.forEach(target => observer.observe(target));
    }
});
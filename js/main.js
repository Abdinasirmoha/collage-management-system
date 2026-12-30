/**
 * Small shared behaviour: mobile menu toggles and the session expiry warning.
 * CMS_SESSION_TIMEOUT_MINUTES is printed by includes/dashboard_header.php
 * only on dashboard pages; public pages simply do not define it.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Collapsible horizontal menu on small screens (public site).
    var navToggle = document.querySelector('.nav-toggle');
    var navList = document.querySelector('.main-nav ul');
    if (navToggle && navList) {
        navToggle.addEventListener('click', function () {
            navList.classList.toggle('show');
        });
    }

    // Collapsible sidebar on small screens (dashboard).
    var menuToggle = document.querySelector('.menu-toggle');
    var dashSidebar = document.querySelector('.dash-sidebar');
    if (menuToggle && dashSidebar) {
        menuToggle.addEventListener('click', function () {
            dashSidebar.classList.toggle('collapsed');
        });
    }

    // Confirm before any delete button submits its form.
    document.querySelectorAll('.confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm('Are you sure you want to delete this record? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    if (typeof CMS_SESSION_TIMEOUT_MINUTES !== 'undefined') {
        setupSessionExpiryWarning(CMS_SESSION_TIMEOUT_MINUTES);
    }
});

/**
 * Shows a warning 1 minute before the session times out, with a button
 * that calls keep_alive.php to reset the inactivity timer.
 * param number timeoutMinutes the inactivity limit read from settings
 */
function setupSessionExpiryWarning(timeoutMinutes) {
    var timeoutMs = Math.max(1, timeoutMinutes) * 60 * 1000;
    var warnBeforeMs = Math.min(60000, timeoutMs - 1000);
    var modal = document.getElementById('expiryModal');
    var countdownEl = document.getElementById('expiryCountdown');
    var stayBtn = document.getElementById('stayLoggedInBtn');
    var warnTimer = null;
    var tickTimer = null;
    var expireTimer = null;
    var secondsLeft = 60;

    /** Starts (or restarts) the countdown that leads to the warning. */
    function startTimers() {
        clearTimeout(warnTimer);
        clearTimeout(expireTimer);
        clearInterval(tickTimer);
        if (modal) { modal.classList.remove('show'); }

        warnTimer = setTimeout(showWarning, timeoutMs - warnBeforeMs);
    }

    /** Displays the countdown modal and starts ticking it down. */
    function showWarning() {
        if (!modal) { return; }
        secondsLeft = Math.round(warnBeforeMs / 1000);
        if (countdownEl) { countdownEl.textContent = secondsLeft; }
        modal.classList.add('show');

        tickTimer = setInterval(function () {
            secondsLeft--;
            if (countdownEl) { countdownEl.textContent = Math.max(0, secondsLeft); }
            if (secondsLeft <= 0) {
                clearInterval(tickTimer);
            }
        }, 1000);

        expireTimer = setTimeout(function () {
            // The user may be active in another tab, so let the server decide.
            window.location.reload();
        }, warnBeforeMs);
    }

    if (stayBtn) {
        stayBtn.addEventListener('click', function () {
            fetch('keep_alive.php', { method: 'POST', credentials: 'same-origin' })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data && data.ok) {
                        startTimers();
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function () {
                    window.location.reload();
                });
        });
    }

    startTimers();
}

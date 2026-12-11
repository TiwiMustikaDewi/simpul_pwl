(function () {
    const timeoutModal = document.getElementById('sessionTimeoutModal');
    const logoutForm = document.getElementById('sessionTimeoutLogoutForm');

    if (!timeoutModal || !logoutForm) {
        console.error('SIMPUL session timeout markup is missing.');
        return;
    }

    const timeoutMs = Number(timeoutModal.dataset.timeoutMs);
    const heartbeatUrl = timeoutModal.dataset.heartbeatUrl;
    const csrfInput = logoutForm.querySelector('input[name="_token"]');
    const loginButton = document.getElementById('sessionTimeoutLoginButton');

    if (!Number.isFinite(timeoutMs) || timeoutMs <= 0 || !heartbeatUrl || !csrfInput || !loginButton) {
        console.error('SIMPUL session timeout configuration is invalid.');
        return;
    }

    const activityStorageKey = 'simpul-last-activity-at';
    const heartbeatIntervalMs = 60 * 1000;
    let lastActivityAt = Date.now();
    let lastActivityBroadcastAt = 0;
    let lastHeartbeatAt = lastActivityAt;
    let heartbeatInProgress = false;
    let storageUnavailable = false;
    let sessionExpired = false;

    function warnStorageUnavailable(error) {
        if (storageUnavailable) {
            return;
        }

        storageUnavailable = true;
        console.warn('SIMPUL cannot synchronize activity across tabs.', error);
    }

    function getLastActivityAt() {
        try {
            const sharedActivityAt = Number(window.localStorage.getItem(activityStorageKey));

            if (Number.isFinite(sharedActivityAt)) {
                lastActivityAt = Math.max(lastActivityAt, sharedActivityAt);
            }
        } catch (error) {
            warnStorageUnavailable(error);
        }

        return lastActivityAt;
    }

    function broadcastActivity(activityAt) {
        if (activityAt - lastActivityBroadcastAt < 1000) {
            return;
        }

        try {
            window.localStorage.setItem(activityStorageKey, String(activityAt));
            lastActivityBroadcastAt = activityAt;
        } catch (error) {
            warnStorageUnavailable(error);
        }
    }

    function endSession() {
        if (sessionExpired) {
            return;
        }

        sessionExpired = true;
        timeoutModal.classList.add('is-active');
        timeoutModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        loginButton.focus({ preventScroll: true });
    }

    function handleActivity(event) {
        if (sessionExpired) {
            return;
        }

        const now = Date.now();

        if (now - getLastActivityAt() >= timeoutMs) {
            if (event) {
                if (event.cancelable) {
                    event.preventDefault();
                }

                event.stopImmediatePropagation();
            }

            endSession();
            return;
        }

        lastActivityAt = now;
        broadcastActivity(now);
    }

    function sendHeartbeat(now) {
        heartbeatInProgress = true;
        lastHeartbeatAt = now;

        fetch(heartbeatUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfInput.value,
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (response) {
                if (response.redirected || response.status === 401 || response.status === 419) {
                    endSession();
                    return;
                }

                if (!response.ok) {
                    console.error('SIMPUL session heartbeat failed with status ' + response.status + '.');
                }
            })
            .catch(function (error) {
                console.error('SIMPUL session heartbeat could not reach the server.', error);
            })
            .finally(function () {
                heartbeatInProgress = false;
            });
    }

    function checkSession() {
        if (sessionExpired) {
            return;
        }

        const now = Date.now();

        if (now - getLastActivityAt() >= timeoutMs) {
            endSession();
            return;
        }

        if (!heartbeatInProgress && now - lastHeartbeatAt >= heartbeatIntervalMs) {
            sendHeartbeat(now);
        }
    }

    broadcastActivity(lastActivityAt);

    ['pointerdown', 'pointermove', 'keydown', 'click', 'input', 'scroll', 'touchstart', 'submit'].forEach(function (eventName) {
        document.addEventListener(eventName, handleActivity, true);
    });

    window.addEventListener('storage', function (event) {
        if (event.key !== activityStorageKey || !event.newValue) {
            return;
        }

        const sharedActivityAt = Number(event.newValue);

        if (Number.isFinite(sharedActivityAt)) {
            lastActivityAt = Math.max(lastActivityAt, sharedActivityAt);
        }
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            checkSession();
        }
    });

    window.addEventListener('pageshow', checkSession);
    window.setInterval(checkSession, 1000);
})();

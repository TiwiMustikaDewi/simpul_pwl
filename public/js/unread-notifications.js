(function () {
    const notificationLink = document.querySelector('[data-unread-notification-link]');
    const countBadge = notificationLink && notificationLink.querySelector('[data-unread-notification-count]');

    if (!notificationLink || !countBadge) {
        console.error('SIMPUL unread notification markup is missing.');
        return;
    }

    const unreadCountUrl = notificationLink.dataset.unreadNotificationsUrl;
    const timeoutMs = Number(notificationLink.dataset.timeoutMs);
    const maxCount = Number(countBadge.dataset.maxCount);
    const activityStorageKey = 'simpul-last-activity-at';
    const pollingIntervalMs = 30 * 1000;
    let requestInProgress = false;
    let storageWarningShown = false;

    if (!unreadCountUrl || !Number.isFinite(timeoutMs) || timeoutMs <= 0 || !Number.isInteger(maxCount) || maxCount <= 0) {
        console.error('SIMPUL unread notification configuration is invalid.');
        return;
    }

    function userIsActive() {
        try {
            const lastActivityAt = Number(window.localStorage.getItem(activityStorageKey));

            return Number.isFinite(lastActivityAt) && Date.now() - lastActivityAt < timeoutMs;
        } catch (error) {
            if (!storageWarningShown) {
                storageWarningShown = true;
                console.warn('SIMPUL cannot check activity before polling notifications.', error);
            }

            return false;
        }
    }

    function updateBadge(count) {
        countBadge.textContent = count > maxCount ? maxCount + '+' : String(count);
        countBadge.hidden = count === 0;
        notificationLink.setAttribute(
            'aria-label',
            count === 0 ? 'Pusat Notifikasi' : 'Pusat Notifikasi, ' + count + ' belum dibaca'
        );
    }

    function refreshUnreadCount() {
        if (requestInProgress || document.visibilityState !== 'visible' || !userIsActive()) {
            return;
        }

        requestInProgress = true;

        fetch(unreadCountUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (response) {
                if (!response.ok || response.redirected) {
                    throw new Error('Unread notification request failed with status ' + response.status + '.');
                }

                return response.json();
            })
            .then(function (data) {
                if (!Number.isInteger(data.count) || data.count < 0) {
                    throw new Error('Unread notification response returned an invalid count.');
                }

                updateBadge(data.count);
            })
            .catch(function (error) {
                console.error('SIMPUL could not refresh unread notifications.', error);
            })
            .finally(function () {
                requestInProgress = false;
            });
    }

    refreshUnreadCount();
    window.setInterval(refreshUnreadCount, pollingIntervalMs);

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            refreshUnreadCount();
        }
    });

    window.addEventListener('focus', refreshUnreadCount);
})();

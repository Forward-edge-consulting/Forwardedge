document.querySelectorAll('[data-event-countdown]').forEach(timer => {
    const target = Date.parse(timer.dataset.eventCountdown);
    const units = timer.querySelectorAll('[data-countdown-seconds]');

    function update() {
        const milliseconds = target - Date.now();
        if (!Number.isFinite(milliseconds) || milliseconds <= 0) {
            timer.hidden = true;
            return;
        }

        let remaining = Math.ceil(milliseconds / 1000);
        for (const unit of units) {
            const size = Number(unit.dataset.countdownSeconds);
            const value = String(Math.floor(remaining / size)).padStart(2, '0');
            if (unit.textContent !== value) unit.textContent = value;
            remaining %= size;
        }

        setTimeout(update, milliseconds % 1000 || 1000);
    }

    update();
});

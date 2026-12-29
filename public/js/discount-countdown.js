/* Ticks every [data-discount-countdown] on the page (partials/courses/discount-countdown.blade.php). */
(function () {
    var timers = Array.prototype.map.call(document.querySelectorAll('[data-discount-countdown]'), function (el) {
        var units = {};
        el.querySelectorAll('[data-unit]').forEach(function (unit) {
            units[unit.dataset.unit] = { el: unit, value: unit.querySelector('[data-value]') };
        });
        return {
            el: el,
            units: units,
            // Count by the server's clock: the visitor's device clock may be wrong
            endsAt: Number(el.dataset.ends) * 1000 + (Date.now() - Number(el.dataset.now) * 1000)
        };
    });

    function setUnit(unit, number) {
        var text = String(number).padStart(2, '0');
        if (unit.value.textContent !== text) {
            unit.value.textContent = text;
        }
    }

    function finish(timer) {
        timer.el.classList.add('is-ended');
        timer.el.querySelector('[data-ended]').textContent =
            timer.el.querySelector('[data-ended-text]').content.textContent;
    }

    function tick() {
        var now = Date.now();
        timers = timers.filter(function (timer) {
            var left = Math.ceil((timer.endsAt - now) / 1000);
            if (left <= 0) {
                finish(timer);
                return false;
            }
            var days = Math.floor(left / 86400);
            setUnit(timer.units.days, days);
            timer.units.days.el.hidden = days === 0;
            setUnit(timer.units.hours, Math.floor(left % 86400 / 3600));
            setUnit(timer.units.minutes, Math.floor(left % 3600 / 60));
            setUnit(timer.units.seconds, left % 60);
            timer.el.classList.toggle('is-urgent', left < 86400);
            return true;
        });
        if (timers.length) {
            setTimeout(tick, 1000 - (Date.now() % 1000));
        }
    }

    tick();
})();

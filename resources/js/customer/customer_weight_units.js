(() => {
    const gramsPerUnit = { kg: 1_000, g: 1, lb: 453.59237, t: 1_000_000 };
    const labels = { kg: 'kg', g: 'g', lb: 'lb', t: 't' };
    const formatter = new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    const rangeFormatter = new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 3,
    });

    const updateDisplay = (card, unit) => {
        const divisor = gramsPerUnit[unit];
        const value = card.querySelector('[data-weight-value]');
        const minimum = card.querySelector('[data-weight-min]');
        const maximum = card.querySelector('[data-weight-max]');
        const unitLabels = card.querySelectorAll('[data-weight-unit-label]');

        if (value) {
            value.textContent = formatter.format(Number(card.dataset.weightGrams) / divisor);
        }
        if (minimum && maximum) {
            minimum.textContent = rangeFormatter.format(Number(card.dataset.weightMinGrams) / divisor);
            maximum.textContent = rangeFormatter.format(Number(card.dataset.weightMaxGrams) / divisor);
        }
        unitLabels.forEach((label) => { label.textContent = labels[unit]; });
    };

    document.querySelectorAll('[data-weight-unit-selector]').forEach((selector) => {
        const scope = selector.closest('[data-weight-unit-scope]');
        const buttons = selector.querySelectorAll('[data-weight-unit]');
        if (!scope) return;

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const unit = button.dataset.weightUnit;
                scope.querySelectorAll('[data-weight-display]').forEach((card) => {
                    if (card.dataset.weightCaptured !== 'false') updateDisplay(card, unit);
                    card.querySelectorAll('[data-weight-unit-label]').forEach((label) => { label.textContent = labels[unit]; });
                });
                buttons.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
                scope.querySelectorAll('[data-weight-range-display]').forEach((range) => updateDisplay(range, unit));
            });
        });
    });
})();

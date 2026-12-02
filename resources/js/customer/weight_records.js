(() => {
    const search = document.getElementById('weight-record-search');
    const filterToggle = document.getElementById('records-filter-toggle');
    const filterPanel = document.getElementById('records-filter-panel');
    const filterForm = document.getElementById('records-filter-panel');
    const table = document.getElementById('weight-records-table');
    const emptyRow = document.getElementById('records-empty-row');

    if (!search || !filterToggle || !filterPanel || !filterForm || !table || !emptyRow) return;

    const rows = [...table.querySelectorAll('.weight-record-row')];
    const controls = {
        month: document.getElementById('filter-month'),
        year: document.getElementById('filter-year'),
        time: document.getElementById('filter-time'),
        weightMin: document.getElementById('filter-weight-min'),
        weightMax: document.getElementById('filter-weight-max'),
        priceMin: document.getElementById('filter-price-min'),
        priceMax: document.getElementById('filter-price-max'),
    };

    const asNumber = (value) => value === '' ? null : Number(value);
    const asMinutes = (value) => {
        if (!value) return null;
        const [hours, minutes] = value.split(':').map(Number);
        return (hours * 60) + minutes;
    };
    const asDate = (value) => {
        if (!value) return null;
        const normalized = value.includes('T') ? value : value.replace(' ', 'T');
        const date = new Date(normalized).getTime();
        return Number.isNaN(date) ? null : date;
    };
    const manilaDateParts = (date) => {
        const parts = new Intl.DateTimeFormat('en', {
            timeZone: 'Asia/Manila', year: 'numeric', month: 'numeric', day: 'numeric',
            hour: 'numeric', minute: 'numeric', hourCycle: 'h23',
        }).formatToParts(date).reduce((result, part) => {
            result[part.type] = Number(part.value);
            return result;
        }, {});
        return parts;
    };

    const applyFilters = () => {
        const query = search.value.trim().toLocaleLowerCase();
        const month = asNumber(controls.month.value);
        const year = asNumber(controls.year.value);
        const time = asMinutes(controls.time.value);
        const weightMin = asNumber(controls.weightMin.value);
        const weightMax = asNumber(controls.weightMax.value);
        const priceMin = asNumber(controls.priceMin.value);
        const priceMax = asNumber(controls.priceMax.value);
        let visibleCount = 0;

        rows.forEach((row) => {
            const textMatches = row.textContent.toLocaleLowerCase().includes(query);
            const weight = Number(row.dataset.weight);
            const price = Number(row.dataset.price);
            const date = asDate(row.dataset.date);
            const recordDate = date === null ? null : manilaDateParts(new Date(date));
            const recordMinutes = recordDate === null ? null : (recordDate.hour * 60) + recordDate.minute;
            const dateMatches = (month === null || (recordDate !== null && recordDate.month === month))
                && (year === null || (recordDate !== null && recordDate.year === year))
                && (time === null || recordMinutes === time);
            const weightMatches = (weightMin === null || weight >= weightMin)
                && (weightMax === null || weight <= weightMax);
            const priceMatches = (priceMin === null || price >= priceMin)
                && (priceMax === null || price <= priceMax);
            const visible = textMatches && dateMatches && weightMatches && priceMatches;

            row.hidden = !visible;
            if (visible) visibleCount += 1;
        });

        emptyRow.hidden = visibleCount > 0;
        table.classList.toggle('has-records', visibleCount > 0);
    };

    filterToggle.addEventListener('click', () => {
        const isOpen = filterToggle.getAttribute('aria-expanded') === 'true';
        filterToggle.setAttribute('aria-expanded', String(!isOpen));
        filterToggle.setAttribute('aria-label', isOpen ? 'Open filters' : 'Close filters');
        filterPanel.hidden = isOpen;
    });

    search.addEventListener('input', applyFilters);
    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        applyFilters();
    });
    filterForm.addEventListener('input', applyFilters);
    filterForm.addEventListener('reset', () => requestAnimationFrame(applyFilters));

    applyFilters();
})();

(() => {
    const form = document.getElementById('ps-filters');
    const dataElement = document.getElementById('ps-available-dates');
    if (form && dataElement) {
        const available = JSON.parse(dataElement.textContent);
        const machine = form.elements.work_unit_id;
        document.getElementById('ps-data-source')?.addEventListener('change', () => {
            const params = new URLSearchParams(new FormData(form));
            ['year', 'month', 'week', 'day'].forEach(key => params.delete(key));
            window.location.assign(`${form.action.split('?')[0]}?${params}`);
        });
        const year = form.elements.year;
        const month = form.elements.month;
        const week = form.elements.week;
        const day = form.elements.day;
        const monthNames = ['Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'];
        const setOptions = (select, values, label, selected, placeholder = '—') => {
            select.replaceChildren(new Option(placeholder, ''));
            values.forEach(value => select.add(new Option(label(value), String(value))));
            select.value = values.some(value => String(value) === String(selected)) ? String(selected) : '';
            select.disabled = values.length === 0;
        };
        const machineData = () => available[machine.value] || {};
        // Mese e settimana sono alternativi; il giorno richiede un mese con dati.
        const refresh = () => {
            const data = machineData()[year.value] || {};
            const months = Object.keys(data.months || {}).map(Number).sort((a, b) => a - b);
            setOptions(month, months, value => monthNames[value - 1], month.value);
            if (month.value) {
                setOptions(week, [], String, '');
            } else {
                setOptions(week, data.weeks || [], value => String(value).padStart(2, '0'), week.value);
            }
            if (week.value) {
                month.value = '';
                month.disabled = true;
            }
            setOptions(day, month.value ? (data.months?.[month.value] || []) : [], String, day.value);
            document.getElementById('ps-period-help').textContent = !machine.value
                ? 'Seleziona prima una macchina per scegliere i periodi disponibili.'
                : !Object.keys(machineData()).length
                    ? 'Nessun dato storico disponibile per questa macchina.'
                    : !year.value
                        ? 'Seleziona un anno tra quelli presenti nello storico della macchina.'
                        : 'Sono selezionabili solo i periodi con dati. Per analizzare una settimana lascia vuoto il mese.';
        };
        // Ogni cambio di livello annulla le selezioni dipendenti, senza sceglierle al posto dell’utente.
        machine.addEventListener('change', () => {
            const years = Object.keys(machineData()).map(Number).sort((a, b) => b - a);
            setOptions(year, years, String, '', 'Seleziona…');
            month.value = week.value = day.value = '';
            refresh();
        });
        year.addEventListener('change', () => {
            month.value = week.value = day.value = '';
            refresh();
        });
        month.addEventListener('change', () => {
            week.value = day.value = '';
            refresh();
        });
        week.addEventListener('change', () => {
            month.value = day.value = '';
            refresh();
        });
        form.elements.site_id.addEventListener('change', () => {
            form.elements.area_id.value = '';
            machine.value = '';
            setOptions(year, [], String, '', 'Seleziona…');
            [month, week, day].forEach(select => setOptions(select, [], String, ''));
            form.requestSubmit();
        });
        form.elements.area_id.addEventListener('change', () => {
            machine.value = '';
            setOptions(year, [], String, '', 'Seleziona…');
            [month, week, day].forEach(select => setOptions(select, [], String, ''));
            form.requestSubmit();
        });
        form.addEventListener('submit', event => {
            if (machine.value && Object.keys(machineData()).length && !year.value) {
                event.preventDefault();
                year.reportValidity();
            }
        });
        refresh();
    }
    const timelineDay = document.getElementById('ps-timeline-day');
    timelineDay?.addEventListener('change', () => {
        document.querySelectorAll('[data-timeline-day]').forEach(row => {
            row.hidden = row.dataset.timelineDay !== timelineDay.value;
        });
    });
})();

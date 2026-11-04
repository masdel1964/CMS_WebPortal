(() => {
    const form = document.getElementById('ps-filters');
    if (form) {
        form.elements.site_id.addEventListener('change', () => {
            form.elements.area_id.value = '';
            form.elements.work_unit_id.value = '';
            form.requestSubmit();
        });
        form.elements.area_id.addEventListener('change', () => {
            form.elements.work_unit_id.value = '';
            form.requestSubmit();
        });
    }
    const day = document.getElementById('ps-timeline-day');
    day?.addEventListener('change', () => {
        document.querySelectorAll('[data-timeline-day]').forEach(row => {
            row.hidden = row.dataset.timelineDay !== day.value;
        });
    });
})();

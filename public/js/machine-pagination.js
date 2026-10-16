// Paginazione misurata sul layout reale; disattivata conserva la tabella originale.
window.machinePagination = function (rows, settings) {
    if (!settings.enabled) return {update() {}};
    const controls = document.getElementById('pagination-controls');
    const indicator = document.getElementById('page-indicator');
    const progress = document.getElementById('page-progress');
    const pause = document.getElementById('page-pause');
    let pages = [], current = 0, paused = false, deadline = 0;
    const duration = settings.seconds * 1000;
    function show(reset = false) {
        const visible = new Set(pages[current] || []);
        for (const row of rows.children) row.hidden = !visible.has(row);
        controls.hidden = pages.length <= 1;
        indicator.hidden = progress.hidden = !settings.indicator;
        indicator.textContent = `Pagina ${current + 1} di ${pages.length}`;
        if (reset) deadline = performance.now() + duration;
        progress.value = paused ? 0 : Math.max(0, Math.min(100, 100 * (1 - (deadline - performance.now()) / duration)));
    }
    function move(step) {
        if (pages.length < 2) return;
        current = (current + step + pages.length) % pages.length;
        show(true);
    }
    function update() {
        const previousCount = pages.length;
        const children = Array.from(rows.children);
        // Verifica prima se la tabella completa entra senza comandi.
        controls.hidden = true;
        indicator.hidden = progress.hidden = !settings.indicator;
        children.forEach(row => { row.hidden = false; });
        let top = rows.getBoundingClientRect().top;
        const totalHeight = children.reduce((sum, row) => sum + row.getBoundingClientRect().height, 0);
        if (totalHeight > window.innerHeight - top - 16 && children.length > 1) {
            controls.hidden = false;
            top = rows.getBoundingClientRect().top;
        }
        const available = Math.max(0, window.innerHeight - top - 16);
        pages = [];
        let page = [], used = 0;
        for (const row of children) {
            const height = row.getBoundingClientRect().height;
            if (page.length && used + height > available) {
                pages.push(page);
                page = [];
                used = 0;
            }
            page.push(row);
            used += height;
        }
        if (page.length) pages.push(page);
        current = Math.min(current, Math.max(0, pages.length - 1));
        show(!deadline || pages.length !== previousCount);
    }
    document.getElementById('page-previous').addEventListener('click', () => move(-1));
    document.getElementById('page-next').addEventListener('click', () => move(1));
    pause.addEventListener('click', () => {
        paused = !paused;
        pause.textContent = paused ? 'Riprendi' : 'Pausa';
        pause.setAttribute('aria-pressed', String(paused));
        show(true);
    });
    window.setInterval(() => {
        if (!paused && pages.length > 1 && !document.hidden) {
            if (performance.now() >= deadline) move(1);
            else show();
        }
    }, 200);
    let frame;
    const schedule = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(update);
    };
    window.addEventListener('resize', schedule);
    window.addEventListener('load', schedule);
    document.addEventListener('fullscreenchange', schedule);
    document.addEventListener('visibilitychange', () => { deadline = performance.now() + duration; });
    if (document.fonts) document.fonts.ready.then(schedule);
    return {update};
};

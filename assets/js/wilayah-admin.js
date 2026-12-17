(() => {
    'use strict';
    const root = document.querySelector('.wa-page');
    if (!root) return;
    const panels = [...root.querySelectorAll('[data-wa-panel]')];
    const tabs = [...root.querySelectorAll('[data-wa-tab]')];
    const activate = () => {
        const hash = location.hash.slice(1);
        const target = ['penugasan-checker', 'tambah-checker'].includes(hash) ? 'penugasan-checker' : hash === 'cakupan-supervisor' ? 'supervisor-panel' : 'lokasi';
        panels.forEach(panel => { panel.hidden = panel.id !== target; });
        tabs.forEach(tab => { tab.setAttribute('aria-selected', String(tab.dataset.waTab === (target === 'supervisor-panel' ? 'cakupan-supervisor' : target))); });
        if (hash === 'tambah-checker') document.getElementById('tambah-checker').open = true;
    };
    window.addEventListener('hashchange', activate);
    activate();
    root.querySelectorAll('a[href="#tambah-checker"]').forEach(link => link.addEventListener('click', () => { document.getElementById('tambah-checker').open = true; }));
    root.querySelectorAll('.wilayah-edit').forEach(button => button.addEventListener('click', () => {
        document.getElementById('wilayah-id').value = button.dataset.id;
        document.getElementById('wilayah-nama').value = button.dataset.name;
        document.getElementById('wilayah-form-title').textContent = 'Ubah lokasi #' + button.dataset.id;
        document.getElementById('wilayah-nama').focus();
    }));
    document.getElementById('wilayah-reset').addEventListener('click', () => {
        document.getElementById('wilayah-id').value = '';
        document.getElementById('wilayah-nama').value = '';
        document.getElementById('wilayah-form-title').textContent = 'Tambah wilayah';
    });
    const wireFilter = (container, items, checker) => {
        const bar = document.createElement('div'); bar.className = 'wa-filter';
        const search = document.createElement('input'); search.type = 'search'; search.className = 'form-control'; search.placeholder = checker ? 'Cari nama atau username checker…' : 'Cari nama lokasi atau supervisor…'; search.setAttribute('aria-label', search.placeholder);
        bar.append(search);
        const team = document.createElement('select');
        if (checker) { team.className = 'form-control'; team.setAttribute('aria-label', 'Filter tim checker'); team.innerHTML = '<option value="">Semua tim</option><option value="1">Tim 1</option><option value="2">Tim 2</option>'; bar.append(team); }
        const count = document.createElement('span'); count.setAttribute('aria-live', 'polite'); bar.append(count);
        const empty = document.createElement('p'); empty.className = 'wa-empty'; empty.textContent = 'Tidak ada data yang cocok. Coba kata kunci lain.'; empty.hidden = true;
        const more = document.createElement('button'); more.type = 'button'; more.className = 'btn btn-outline-primary wa-more'; more.textContent = 'Tampilkan lebih banyak'; more.hidden = true;
        const records = items.map(item => {
            const select = item.querySelector('select[name="wilayah"]');
            const cells = [...item.querySelectorAll('td')];
            const text = checker ? cells.slice(0, 2).map(cell => cell.textContent).join(' ') + ' ' + (select?.selectedOptions[0]?.textContent || '') : item.textContent;
            return { item, text: text.toLocaleLowerCase(), team: item.querySelector('select[name="tim"]')?.value || '' };
        });
        let limit = checker ? 12 : Infinity;
        const update = () => {
            const query = search.value.trim().toLocaleLowerCase();
            const matches = records.filter(record => record.text.includes(query) && (!checker || !team.value || record.team === team.value));
            records.forEach(record => { record.item.hidden = true; });
            matches.slice(0, limit).forEach(record => { record.item.hidden = false; });
            count.textContent = `${matches.length} dari ${records.length}`;
            empty.hidden = matches.length > 0;
            more.hidden = matches.length <= limit;
        };
        search.addEventListener('input', () => { limit = checker ? 12 : Infinity; update(); });
        team.addEventListener('change', () => { limit = 12; update(); });
        more.addEventListener('click', () => { limit += 12; update(); });
        const table = container.querySelector('.table-responsive');
        container.insertBefore(bar, table || items[0] || null); container.append(empty, more); update();
    };
    const checkerTable = root.querySelector('#penugasan-checker .table');
    wireFilter(checkerTable.closest('.card-body'), [...checkerTable.querySelectorAll('tbody tr')].filter(row => row.querySelector('form')), true);
    const locationTable = root.querySelector('#lokasi .table');
    wireFilter(locationTable.closest('.card-body'), [...locationTable.querySelectorAll('tbody tr')], false);
    const scopeBody = root.querySelector('#cakupan-supervisor .card-body');
    wireFilter(scopeBody, [...scopeBody.querySelectorAll('details')], false);
    const createForm = document.getElementById('create-checker-form');
    const username = document.getElementById('checker-username');
    const progress = () => {
        username.value = username.value.toLowerCase();
        document.getElementById('checker-progress').value = [...createForm.querySelectorAll('[required]')].filter(field => field.value.trim() && field.checkValidity()).length;
        document.getElementById('checker-preview').textContent = username.value ? '@' + username.value : 'Akun checker baru';
    };
    createForm.addEventListener('input', progress); createForm.addEventListener('change', progress); progress();
    root.querySelectorAll('form').forEach(form => {
        if (form.querySelector('[name="original_tim"], [name="original_coverage"]')) {
            const fields = [...form.elements].filter(field => field.tagName === 'SELECT' || field.type === 'checkbox');
            const snapshot = () => JSON.stringify(fields.map(field => field.type === 'checkbox' ? field.checked : field.value));
            const initial = snapshot();
            const note = document.createElement('div'); note.className = 'wa-dirty'; note.setAttribute('aria-live', 'polite'); form.append(note);
            const button = form.querySelector('button[type="submit"]');
            const update = () => {
                const dirty = initial !== snapshot(); button.disabled = !dirty; note.textContent = dirty ? 'Perubahan belum disimpan' : '';
                const boxes = fields.filter(field => field.type === 'checkbox');
                if (boxes.length) {
                    const count = boxes.filter(box => box.checked).length;
                    boxes[0].setCustomValidity(count ? '' : 'Pilih minimal satu wilayah.');
                    form.closest('details').querySelector('.badge').textContent = count + ' wilayah';
                }
            };
            fields.forEach(field => field.addEventListener('change', update)); update();
        }
        form.addEventListener('submit', () => { const button = form.querySelector('button[type="submit"]'); if (button) { button.disabled = true; button.textContent = 'Menyimpan…'; } });
    });
})();

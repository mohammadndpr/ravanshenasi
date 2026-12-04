(() => {
    const form = document.querySelector('.appointment-list .filters');
    if (!form || typeof Intl.DateTimeFormat !== 'function') return;
    const names = ['from', 'until', 'booked_from', 'booked_until', 'cancelled_from', 'cancelled_until'];
    const formatter = new Intl.DateTimeFormat('en-US-u-ca-persian', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'UTC' });
    const titleFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: 'long', timeZone: 'UTC' });
    const dateParts = date => {
        const parts = Object.fromEntries(formatter.formatToParts(date).map(part => [part.type, part.value]));
        return { year: Number(parts.year), month: Number(parts.month), day: Number(parts.day) };
    };
    const shift = (date, days) => new Date(date.getTime() + days * 86400000);
    const firstOfMonth = date => shift(date, 1 - dateParts(date).day);
    const today = () => { const date = new Date(); return new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate())); };
    const normalize = value => value.replace(/[۰-۹٠-٩]/g, digit => {
        const persian = '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit);
        return String(persian >= 0 ? persian : '٠١٢٣٤٥٦٧٨٩'.indexOf(digit));
    });
    function selectedDate(value) {
        const match = normalize(value.trim()).match(/^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$/);
        if (!match) return today();
        const year = Number(match[1]), month = Number(match[2]), day = Number(match[3]);
        if (year < 1300 || year > 1500 || month < 1 || month > 12 || day < 1 || day > 31) return today();
        let candidate = new Date(Date.UTC(year + 621, 2, 1));
        for (let i = 0; i < 400; i++, candidate = shift(candidate, 1)) {
            const p = dateParts(candidate);
            if (p.year === year && p.month === month && p.day === day) return candidate;
        }
        return today();
    }
    names.forEach(name => {
        const input = form.elements.namedItem(name);
        if (!input || !input.parentElement) return;
        const label = input.parentElement;
        label.classList.add('date-picker-label');
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'date-picker-trigger';
        trigger.setAttribute('aria-label', 'انتخاب تاریخ شمسی برای ' + label.textContent.trim());
        trigger.setAttribute('aria-expanded', 'false');
        trigger.textContent = '▦';
        const picker = document.createElement('div');
        picker.className = 'persian-picker';
        picker.id = 'persian-picker-' + name;
        picker.hidden = true;
        trigger.setAttribute('aria-controls', picker.id);
        const inputWrap = document.createElement('span');
        inputWrap.className = 'date-picker-input';
        input.before(inputWrap);
        inputWrap.append(input, trigger);
        label.append(picker);
        let month = firstOfMonth(today());
        const close = () => { picker.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
        function render() {
            picker.replaceChildren();
            const header = document.createElement('div');
            header.className = 'persian-picker-header';
            const previous = document.createElement('button');
            previous.type = 'button'; previous.textContent = '‹'; previous.setAttribute('aria-label', 'ماه قبل');
            previous.addEventListener('click', event => { event.stopPropagation(); month = firstOfMonth(shift(month, -1)); render(); });
            const title = document.createElement('strong'); title.textContent = titleFormatter.format(month);
            const next = document.createElement('button');
            next.type = 'button'; next.textContent = '›'; next.setAttribute('aria-label', 'ماه بعد');
            next.addEventListener('click', event => { event.stopPropagation(); month = firstOfMonth(shift(month, 32)); render(); });
            header.append(previous, title, next);
            const grid = document.createElement('div'); grid.className = 'persian-picker-grid';
            ['ش','ی','د','س','چ','پ','ج'].forEach(text => { const cell = document.createElement('span'); cell.textContent = text; grid.append(cell); });
            const offset = (month.getUTCDay() + 1) % 7;
            for (let i = 0; i < offset; i++) grid.append(document.createElement('span'));
            const currentMonth = dateParts(month).month;
            for (let day = month; dateParts(day).month === currentMonth; day = shift(day, 1)) {
                const value = dateParts(day);
                const button = document.createElement('button'); button.type = 'button'; button.textContent = String(value.day);
                const dateValue = value.year + '/' + String(value.month).padStart(2, '0') + '/' + String(value.day).padStart(2, '0');
                button.setAttribute('aria-label', dateValue);
                if (dateValue === normalize(input.value).replaceAll('-', '/')) button.setAttribute('aria-current', 'date');
                button.addEventListener('click', () => { input.value = dateValue; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); close(); input.focus(); });
                grid.append(button);
            }
            picker.append(header, grid);
        }
        trigger.addEventListener('click', () => {
            if (!picker.hidden) { close(); return; }
            document.querySelectorAll('.persian-picker').forEach(element => { element.hidden = true; });
            document.querySelectorAll('.date-picker-trigger').forEach(element => element.setAttribute('aria-expanded', 'false'));
            month = firstOfMonth(selectedDate(input.value)); render(); picker.hidden = false; trigger.setAttribute('aria-expanded', 'true');
        });
        picker.addEventListener('keydown', event => { if (event.key === 'Escape') { close(); trigger.focus(); } });
        document.addEventListener('click', event => { if (!label.contains(event.target)) close(); });
    });
})();

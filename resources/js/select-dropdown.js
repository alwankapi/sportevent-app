export const initSelectDropdowns = () => {
    let select = null;
    let index = -1;
    let search = '';
    let timer;
    const panel = document.createElement('div');
    panel.id = 'select-dropdown-options';
    panel.className = 'select-dropdown';
    panel.setAttribute('role', 'listbox');
    panel.hidden = true;
    const popover = typeof panel.showPopover === 'function';
    if (popover) panel.setAttribute('popover', 'manual');
    document.body.append(panel);
    const eligible = el => el instanceof HTMLSelectElement && !el.disabled && !el.multiple && el.size <= 1;
    const enabled = option => option && !option.disabled && !option.hidden && !option.closest('optgroup')?.disabled;
    const close = () => {
        if (!select) return;
        for (const name of ['aria-expanded', 'aria-controls', 'aria-activedescendant']) select.removeAttribute(name);
        if (popover && panel.matches(':popover-open')) panel.hidePopover();
        panel.hidden = true;
        select = null;
        search = '';
        clearTimeout(timer);
    };
    const highlight = next => {
        index = next;
        for (const item of panel.children) item.classList.toggle('is-active', Number(item.dataset.index) === index);
        const item = panel.querySelector(`[data-index="${index}"]`);
        if (item) {
            select.setAttribute('aria-activedescendant', item.id);
            item.scrollIntoView({ block: 'nearest' });
        }
    };
    const open = target => {
        close();
        select = target;
        panel.replaceChildren();
        panel.setAttribute('aria-label', Array.from(select.labels ?? []).map(label => label.textContent.trim()).join(' ') || select.getAttribute('aria-label') || 'Pilihan');
        Array.from(select.options).forEach((option, i) => {
            if (option.hidden) return;
            const item = document.createElement('div');
            item.id = `select-dropdown-option-${i}`;
            item.dataset.index = String(i);
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', String(option.selected));
            item.setAttribute('aria-disabled', String(!enabled(option)));
            item.textContent = option.label;
            panel.append(item);
        });
        const rect = select.getBoundingClientRect();
        const below = innerHeight - rect.bottom >= Math.min(288, panel.children.length * 44);
        panel.style.width = `${Math.min(rect.width, innerWidth - 16)}px`;
        panel.style.left = `${Math.max(8, Math.min(rect.left, innerWidth - rect.width - 8))}px`;
        panel.style.maxHeight = `${Math.min(288, Math.max(44, (below ? innerHeight - rect.bottom : rect.top) - 12))}px`;
        panel.style.top = below ? `${rect.bottom + 4}px` : 'auto';
        panel.style.bottom = below ? 'auto' : `${innerHeight - rect.top + 4}px`;
        panel.hidden = false;
        if (popover) panel.showPopover();
        select.setAttribute('aria-expanded', 'true');
        select.setAttribute('aria-controls', panel.id);
        select.focus({ preventScroll: true });
        highlight(enabled(select.options[select.selectedIndex]) ? select.selectedIndex : Array.from(select.options).findIndex(enabled));
    };
    const choose = i => {
        if (!select || !enabled(select.options[i])) return;
        const target = select;
        const changed = target.selectedIndex !== i;
        target.selectedIndex = i;
        close();
        if (changed) {
            target.dispatchEvent(new Event('input', { bubbles: true }));
            target.dispatchEvent(new Event('change', { bubbles: true }));
        }
    };
    document.addEventListener('pointerdown', event => {
        if (eligible(event.target)) {
            event.preventDefault();
            if (select === event.target) close();
            else open(event.target);
        } else if (!panel.contains(event.target)) close();

    }, true);
    document.addEventListener('click', event => {
        if (eligible(event.target)) {
            event.preventDefault();
            if (event.detail === 0) open(event.target);
        }
        const item = event.target.closest('[data-index][role="option"]');
        if (item && panel.contains(item)) choose(Number(item.dataset.index));
    }, true);
    document.addEventListener('keydown', event => {
        if (!eligible(event.target)) return;
        const key = event.key;
        if (key === 'Tab') { close(); return; }
        if (key === 'Escape') { event.preventDefault(); close(); return; }
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter', ' '].includes(key) && (key.length !== 1 || event.ctrlKey || event.metaKey || event.altKey)) return;
        event.preventDefault();
        if (select !== event.target) {
            open(event.target);
            if (['Enter', ' '].includes(key)) return;
        } else if (['Enter', ' '].includes(key)) { choose(index); return; }
        const available = Array.from(select.options).flatMap((option, i) => enabled(option) ? [i] : []);
        if (!available.length) return;
        if (key === 'Home' || key === 'End') highlight(key === 'Home' ? available[0] : available.at(-1));
        else if (key === 'ArrowDown' || key === 'ArrowUp') highlight(available[(available.indexOf(index) + (key === 'ArrowDown' ? 1 : -1) + available.length) % available.length]);
        else if (key.length === 1) {
            search += key.toLocaleLowerCase();
            clearTimeout(timer);
            timer = setTimeout(() => { search = ''; }, 700);
            const match = available.find(i => select.options[i].label.toLocaleLowerCase().startsWith(search));
            if (match !== undefined) highlight(match);
        }
    }, true);

    document.addEventListener('focusin', event => {
        if (select && event.target !== select && !panel.contains(event.target)) close();
    });
    document.addEventListener('scroll', event => {
        if (!panel.contains(event.target)) close();
    }, true);
    window.addEventListener('resize', close);
    document.addEventListener('livewire:navigating', () => { close(); panel.remove(); });
    document.addEventListener('livewire:navigated', () => {
        if (!panel.isConnected) document.body.append(panel);
    });
};

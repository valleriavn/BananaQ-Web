(() => {
    const skipLink = document.querySelector('.skip-link');
    if (skipLink) {
        skipLink.addEventListener('click', (event) => {
            event.preventDefault();
            const main = document.querySelector('.main-content');
            if (main) {
                main.setAttribute('tabindex', '-1');
                main.focus();
            }
        });
    }

    const menuButton = document.querySelector('.menu-button');
    const navigation = document.querySelector('#primary-nav');

    if (menuButton && navigation) {
        const setMenuOpen = (open) => {
            navigation.classList.toggle('open', open);
            menuButton.setAttribute('aria-expanded', String(open));
            menuButton.textContent = open ? 'Close' : 'Menu';
        };

        menuButton.addEventListener('click', () => {
            setMenuOpen(menuButton.getAttribute('aria-expanded') !== 'true');
        });
        navigation.addEventListener('click', (event) => {
            if (event.target.closest('a')) setMenuOpen(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setMenuOpen(false);
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 760) setMenuOpen(false);
        });
    }

    const status = document.querySelector('#connection-status');
    if (status) {
        const label = status.querySelector('span');
        const updateStatus = () => {
            const online = navigator.onLine;
            status.classList.toggle('positive', online);
            label.textContent = online ? 'App online' : 'Device offline';
        };
        window.addEventListener('online', updateStatus);
        window.addEventListener('offline', updateStatus);
        updateStatus();
    }

    const deleteForms = document.querySelectorAll('form[onsubmit*="confirm"]');
    if (deleteForms.length) {
        const dialog = document.createElement('dialog');
        dialog.className = 'delete-confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'delete-confirm-title');
        dialog.setAttribute('aria-describedby', 'delete-confirm-description');
        dialog.innerHTML = `
            <div class="delete-confirm-content">
                <p class="delete-confirm-label">Delete record</p>
                <h2 id="delete-confirm-title">Are you sure?</h2>
                <p id="delete-confirm-description">This permanently removes the record from Supabase and MySQL. Related records may also be removed.</p>
                <div class="delete-confirm-actions">
                    <button type="button" class="delete-confirm-cancel">Cancel</button>
                    <button type="button" class="delete-confirm-submit">Delete record</button>
                </div>
            </div>
        `;
        document.body.append(dialog);

        const cancelButton = dialog.querySelector('.delete-confirm-cancel');
        const confirmButton = dialog.querySelector('.delete-confirm-submit');
        let pendingForm = null;

        deleteForms.forEach((form) => {
            form.removeAttribute('onsubmit');
            form.addEventListener('submit', (event) => {
                if (form.dataset.deleteConfirmed === 'true') return;

                event.preventDefault();
                pendingForm = form;

                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else if (window.confirm('Delete this record from Supabase and MySQL? Related records may also be removed.')) {
                    form.dataset.deleteConfirmed = 'true';
                    form.requestSubmit();
                }
            });
        });

        cancelButton.addEventListener('click', () => {
            pendingForm = null;
            dialog.close();
        });
        confirmButton.addEventListener('click', () => {
            if (!pendingForm) return;

            const form = pendingForm;
            pendingForm = null;
            form.dataset.deleteConfirmed = 'true';
            dialog.close();
            form.requestSubmit();
        });
        dialog.addEventListener('close', () => {
            pendingForm = null;
        });
    }
})();

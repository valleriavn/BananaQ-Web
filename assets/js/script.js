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
})();

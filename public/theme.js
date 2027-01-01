(function() {
    const saved = localStorage.getItem('elibrary-theme');
    if (saved === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
})();

const moonIcon = '<path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z" fill="currentColor" stroke="none"></path>';
const sunIcon = '<circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>';

document.querySelectorAll('[data-theme-icon="dark"]').forEach((icon) => {
    icon.innerHTML = moonIcon;
});
document.querySelectorAll('[data-theme-icon="light"]').forEach((icon) => {
    icon.innerHTML = sunIcon;
});

function toggleTheme() {
    const html = document.documentElement;
    const isDark = html.getAttribute('data-theme') === 'dark';
    html.setAttribute('data-theme', isDark ? 'light' : 'dark');
    localStorage.setItem('elibrary-theme', isDark ? 'light' : 'dark');
    updateThemeToggle();
}

function updateThemeToggle() {
    const button = document.getElementById('theme-toggle');
    if (!button) {
        return;
    }

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    button.querySelector('[data-theme-icon="dark"]').hidden = isDark;
    button.querySelector('[data-theme-icon="light"]').hidden = !isDark;

    const targetTheme = isDark ? 'light' : 'dark';
    button.setAttribute('aria-label', `Switch to ${targetTheme} mode`);
    button.title = `Switch to ${targetTheme} mode`;
}

updateThemeToggle();

document.addEventListener('DOMContentLoaded', function () {
    const issueForm = document.querySelector('form[action*="circulation/issue"]');
    if (issueForm) {
        issueForm.addEventListener('submit', function (e) {
            const barcode = this.querySelector('input[name="barcode"]').value.trim();
            const memberId = this.querySelector('input[name="member_id"]').value.trim();
            if (!barcode || !memberId) {
                e.preventDefault();
                alert('Please enter both Barcode and Member ID.');
            }
        });
    }
    document.querySelectorAll('td').forEach(td => {
        if (td.textContent.includes('Overdue')) {
            td.style.color = '#b91c1c';
            td.style.fontWeight = 'bold';
        }
    });
});
const eye = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';

document.querySelectorAll('input[type="password"]').forEach((input) => {
    if (input.closest('.password-field')) {
        return;
    }

    const wrap = document.createElement('span');
    const button = document.createElement('button');
    wrap.className = 'pw-wrap';
    button.type = 'button';
    button.className = 'pw-toggle';
    button.innerHTML = eye;
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    button.onclick = () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.title = show ? 'Hide password' : 'Show password';
    };
    input.before(wrap);
    wrap.append(input, button);
});

// Animate important words inside headings.
const important = /(e-?Library|Library|Registration|Welcome|Dashboard|Catalogue)/i;
document.querySelectorAll('h1, h2').forEach((heading) => {
    [...heading.childNodes].filter((node) => node.nodeType === 3 && important.test(node.textContent)).forEach((node) => {
        const parts = node.textContent.split(important).map((text, index) => {
            if (index % 2 === 0) return text;
            const span = document.createElement('span');
            span.className = 'glow-word';
            span.textContent = text;
            return span;
        });
        node.replaceWith(...parts);
    });
});

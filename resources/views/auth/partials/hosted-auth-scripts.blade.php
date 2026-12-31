<script>
(() => {
    const showLabel = @json(__('console.auth.show_password'));
    const hideLabel = @json(__('console.auth.hide_password'));
    const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.6A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4"/><path d="M6.6 6.9A16.6 16.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4.4-1.1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.dataset.passwordToggle === 'true') return;
        input.dataset.passwordToggle = 'true';

        const wrapper = document.createElement('div');
        wrapper.className = 'password-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle';
        button.setAttribute('aria-label', showLabel);
        button.setAttribute('aria-pressed', 'false');
        button.innerHTML = eye;
        wrapper.appendChild(button);

        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!showing));
            button.setAttribute('aria-label', showing ? showLabel : hideLabel);
            button.innerHTML = showing ? eye : eyeOff;
            input.focus();
        });
    });

    document.querySelectorAll('.field input').forEach((input) => {
        if (input.type === 'hidden') return;
        input.addEventListener('invalid', () => input.setAttribute('aria-invalid', 'true'));
        input.addEventListener('blur', () => {
            if (input.value.trim() !== '' && !input.checkValidity()) {
                input.setAttribute('aria-invalid', 'true');
            }
        });
        input.addEventListener('input', () => {
            if (input.checkValidity()) input.removeAttribute('aria-invalid');
        });
    });
})();
</script>

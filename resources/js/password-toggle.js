/**
 * Adds a show/hide (eye) button to every password field on the page.
 *
 * Each input[type=password] is wrapped in a .password-field element and gets
 * a button inside its right edge. The wrapper copies the input's is-invalid
 * class, so Bootstrap still shows the .invalid-feedback message that follows it.
 * Add data-no-toggle to an input to leave it alone.
 */
export function initPasswordToggles(root = document) {
    root.querySelectorAll('input[type="password"]:not([data-no-toggle]):not([data-toggle-ready])').forEach((input) => {
        input.dataset.toggleReady = 'true';

        const wrapper = document.createElement('div');
        wrapper.className = 'password-field';
        if (input.classList.contains('is-invalid')) {
            wrapper.classList.add('is-invalid');
        }
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle';
        button.setAttribute('aria-controls', input.id || '');
        wrapper.appendChild(button);

        const render = (visible) => {
            input.type = visible ? 'text' : 'password';
            button.innerHTML = `<i class="bi ${visible ? 'bi-eye-slash' : 'bi-eye'}" aria-hidden="true"></i>`;
            button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.title = visible ? 'Hide password' : 'Show password';
        };

        render(false);

        button.addEventListener('click', () => {
            const caret = input.selectionStart;
            render(input.type === 'password');
            input.focus();
            if (caret !== null) {
                input.setSelectionRange(caret, caret);
            }
        });

        // Never submit the form with the password still showing as plain text.
        input.form?.addEventListener('submit', () => render(false));
    });
}

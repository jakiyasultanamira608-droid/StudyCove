import * as bootstrap from 'bootstrap';
import { initPasswordToggles } from './password-toggle';
import { initProfilePictureCropper } from './profile-picture-cropper';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initProfilePictureCropper();

    // Print buttons (the invoice): the browser's print dialog can also save the page as a PDF.
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });
});

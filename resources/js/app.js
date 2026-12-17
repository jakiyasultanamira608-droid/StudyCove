import * as bootstrap from 'bootstrap';
import { initPasswordToggles } from './password-toggle';
import { initProfilePictureCropper } from './profile-picture-cropper';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initProfilePictureCropper();
});

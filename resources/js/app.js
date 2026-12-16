import * as bootstrap from 'bootstrap';
import { initProfilePictureCropper } from './profile-picture-cropper';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    initProfilePictureCropper();
});

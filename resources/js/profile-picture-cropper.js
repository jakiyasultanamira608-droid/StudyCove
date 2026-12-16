/**
 * Square crop for the profile picture (FR-04).
 *
 * The chosen image opens in a modal. The user drags and zooms it inside a
 * 400×400 canvas, and the cropped result replaces the file in the input.
 * If the user cancels, the input is cleared so nothing uncropped is uploaded.
 */
const OUTPUT_SIZE = 400;

export function initProfilePictureCropper() {
    const input = document.querySelector('[data-cropper-input]');
    const modalElement = document.getElementById('crop-modal');

    if (!input || !modalElement || !window.bootstrap) {
        return;
    }

    const canvas = document.getElementById('crop-canvas');
    const zoomInput = document.getElementById('crop-zoom');
    const applyButton = document.getElementById('crop-apply');
    const preview = document.getElementById('avatar-preview');
    const context = canvas.getContext('2d');
    const modal = new window.bootstrap.Modal(modalElement);

    const state = { image: null, baseScale: 1, zoom: 1, x: 0, y: 0, fileName: 'profile.jpg', applied: false };
    let drag = null;

    const scale = () => state.baseScale * state.zoom;

    // Keep the image covering the whole square so there are no empty edges.
    const clamp = () => {
        const width = state.image.width * scale();
        const height = state.image.height * scale();
        state.x = Math.min(0, Math.max(OUTPUT_SIZE - width, state.x));
        state.y = Math.min(0, Math.max(OUTPUT_SIZE - height, state.y));
    };

    const draw = () => {
        clamp();
        context.fillStyle = '#fff';
        context.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);
        context.drawImage(state.image, state.x, state.y, state.image.width * scale(), state.image.height * scale());
    };

    input.addEventListener('change', () => {
        const file = input.files[0];

        if (!file || !file.type.startsWith('image/')) {
            return;
        }

        const image = new Image();
        image.onload = () => {
            state.image = image;
            state.fileName = file.name.replace(/\.[^.]+$/, '') + '.jpg';
            state.baseScale = OUTPUT_SIZE / Math.min(image.width, image.height);
            state.zoom = 1;
            zoomInput.value = 1;
            state.x = (OUTPUT_SIZE - image.width * state.baseScale) / 2;
            state.y = (OUTPUT_SIZE - image.height * state.baseScale) / 2;
            state.applied = false;
            draw();
            modal.show();
            URL.revokeObjectURL(image.src);
        };
        image.src = URL.createObjectURL(file);
    });

    zoomInput.addEventListener('input', () => {
        // Zoom around the centre of the square.
        const previousScale = scale();
        state.zoom = Number(zoomInput.value);
        const ratio = scale() / previousScale;
        const centre = OUTPUT_SIZE / 2;
        state.x = centre - (centre - state.x) * ratio;
        state.y = centre - (centre - state.y) * ratio;
        draw();
    });

    const toCanvasPoint = (event) => {
        const rect = canvas.getBoundingClientRect();
        const ratio = OUTPUT_SIZE / rect.width;
        return { x: (event.clientX - rect.left) * ratio, y: (event.clientY - rect.top) * ratio };
    };

    canvas.addEventListener('pointerdown', (event) => {
        canvas.setPointerCapture(event.pointerId);
        const point = toCanvasPoint(event);
        drag = { startX: point.x, startY: point.y, imageX: state.x, imageY: state.y };
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!drag) {
            return;
        }
        const point = toCanvasPoint(event);
        state.x = drag.imageX + (point.x - drag.startX);
        state.y = drag.imageY + (point.y - drag.startY);
        draw();
    });

    canvas.addEventListener('pointerup', () => {
        drag = null;
    });

    applyButton.addEventListener('click', () => {
        canvas.toBlob((blob) => {
            const cropped = new File([blob], state.fileName, { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(cropped);
            input.files = transfer.files;

            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = canvas.toDataURL('image/jpeg', 0.9);
            img.alt = 'New profile picture';
            img.className = 'avatar avatar-lg';
            preview.appendChild(img);

            state.applied = true;
            modal.hide();
        }, 'image/jpeg', 0.9);
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        if (!state.applied) {
            input.value = '';
        }
    });
}

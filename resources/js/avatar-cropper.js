import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

// Shared by every avatar-picker instance on the page (navbar's profile-edit
// modal and the standalone /profile page both include the same partial) -
// only one crop can be in progress at a time, so a single Cropper.js
// instance/object-URL pair is reused rather than keeping one per instance.
let cropper = null;
let objectUrl = null;

const OUTPUT_SIZE = 512; // mirrors AvatarStorage::DIMENSION - the server re-crops/re-encodes anyway, but matching it here avoids pointless upscaling/downscaling.
const JPEG_QUALITY = 0.85; // mirrors AvatarStorage::JPEG_QUALITY

function open(imgEl, file) {
    close();

    objectUrl = URL.createObjectURL(file);
    imgEl.src = objectUrl;

    cropper = new Cropper(imgEl, {
        aspectRatio: 1,
        viewMode: 1,
        dragMode: 'move',
        autoCropArea: 1,
        background: false,
        guides: false,
        center: false,
        highlight: false,
    });
}

function getCroppedBlob() {
    if (!cropper) {
        return Promise.resolve(null);
    }

    const canvas = cropper.getCroppedCanvas({
        width: OUTPUT_SIZE,
        height: OUTPUT_SIZE,
        imageSmoothingQuality: 'high',
    });

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));
}

function close() {
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }

    if (objectUrl) {
        URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    }
}

export function initAvatarCropper() {
    window.AvatarCropper = { open, getCroppedBlob, close };
}

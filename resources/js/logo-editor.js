import { detectBackground, removeBackground } from './logo-background.js';

export function logoEditor() {
    let frame, original;
    let cropper, source, selection, revision = 0;
    const fitRatio = () => {
        const { width } = cropper.getCropBoxData();
        const { naturalWidth, naturalHeight } = cropper.getCanvasData();
        return width / Math.max(naturalWidth, naturalHeight);
    };

    return {
        ready: false, editing: false, uploading: false, saving: false,
        preview: '', error: '', zoom: 100,
        removing: false, before: false, tolerance: 20, color: '', notice: '',

        refreshCrop() {
            if (!this.ready) return;
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                original = null;
                this.renderPreview();
            });
        },
        renderPreview(auto = false) {
            if (!this.ready) return;
            try {
                const maxSize = Math.max(512, Math.ceil(512 * this.zoom / 100));
                original ??= cropper.getCroppedCanvas({
                    width: 512, height: 512, maxWidth: maxSize, maxHeight: maxSize, imageSmoothingQuality: 'high',
                });
                const context = this.$refs.sample.getContext('2d', { willReadFrequently: true });
                context.clearRect(0, 0, 512, 512);
                context.drawImage(original, 0, 0, 512, 512);
                this.notice = this.error = '';
                if (!this.removing || this.before) return;
                const image = context.getImageData(0, 0, 512, 512);
                if (auto) {
                    const detected = detectBackground(image);
                    if (!detected) {
                        this.notice = 'Warna tepi tidak seragam. Pilih warna latar secara manual.';
                        this.removing = false;
                        return;
                    }
                    this.color = detected;
                }
                if (!removeBackground(image, this.color, this.tolerance)) {
                    this.notice = 'Warna tidak ditemukan di tepi. Ubah warna atau toleransi.';
                    return;
                }
                context.putImageData(image, 0, 0);
            } catch {
                this.error = 'Pratinjau gagal diproses. Pilih ulang gambar.';
            }
        },
        remove(auto = false) {
            this.removing = true;
            this.before = false;
            this.renderPreview(auto);
        },
        restore() {
            this.removing = this.before = false;
            this.renderPreview();
        },

        choose(input) {
            const file = input.files[0];
            input.value = '';
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2097152) {
                this.error = 'Pilih JPG, PNG, atau WebP maksimal 2 MB.';
                return;
            }
            this.open(file);
        },

        edit() {
            this.open(selection || this.$root.dataset.current);
        },

        async open(image) {
            this.dispose();
            const request = revision;
            this.editing = true;
            const { dialog, image: target } = this.$refs;
            this.$refs.sample.getContext('2d', { willReadFrequently: true }).clearRect(0, 0, 512, 512);
            if (!dialog.open) dialog.showModal();
            source = image instanceof Blob ? URL.createObjectURL(image) : image;
            target.src = source;
            try {
                const [{ default: Cropper }] = await Promise.all([import('cropperjs'), import('cropperjs/dist/cropper.css'), target.decode()]);
                if (request !== revision) return;
                if (target.naturalWidth > 4096 || target.naturalHeight > 4096) {
                    this.error = 'Dimensi logo maksimal 4096 × 4096 piksel.';
                    return;
                }
                cropper = new Cropper(target, {
                    aspectRatio: 1, dragMode: 'move', autoCropArea: 0.9,
                    crop: () => this.refreshCrop(),
                    cropBoxMovable: false, cropBoxResizable: false, toggleDragModeOnDblclick: false,
                    minContainerWidth: 0, minContainerHeight: 0,
                    ready: () => {
                        if (request !== revision) return;
                        this.ready = true;
                        this.fit();
                    },
                    zoom: event => {
                        const percent = Math.round(event.detail.ratio / fitRatio() * 100);
                        if (percent < 10 || percent > 500) event.preventDefault();
                        else this.zoom = percent;
                    },
                });
            } catch {
                if (request === revision) this.error = 'Gambar tidak dapat dibuka. Coba pilih ulang.';
            }
        },

        fit() {
            const box = cropper.getCropBoxData();
            const { naturalWidth, naturalHeight } = cropper.getCanvasData();
            const ratio = fitRatio();
            cropper.setCanvasData({ width: naturalWidth * ratio,
                left: box.left + (box.width - naturalWidth * ratio) / 2,
                top: box.top + (box.height - naturalHeight * ratio) / 2 });
            this.zoom = 100;
        },
        reset() { cropper.reset(); this.fit(); },
        rotate(degrees) { cropper.rotate(degrees); },
        scale(percent) { cropper.zoomTo(fitRatio() * percent / 100); },
        move(event) {
            const offset = { ArrowLeft: [-4, 0], ArrowRight: [4, 0], ArrowUp: [0, -4], ArrowDown: [0, 4] }[event.key];
            if (!offset || !this.ready) return;
            event.preventDefault();
            cropper.move(...offset);
        },

        async apply() {
            if (!this.ready || this.saving) return;
            const request = revision;
            this.saving = true;
            try {
                this.before = false;
                original = null;
                this.renderPreview();
                if (this.error) return;
                const canvas = this.$refs.sample;
                const pixels = canvas.getContext('2d').getImageData(0, 0, 512, 512).data;
                if (!pixels.some((value, i) => i % 4 === 3 && value)) {
                    this.error = this.removing ? 'Hasil kosong. Kurangi toleransi atau pulihkan latar.' : 'Geser logo ke dalam bingkai terlebih dahulu.';
                    return;
                }
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
                if (!blob) throw new Error('PNG');
                const { output, dialog } = this.$refs;
                if (request !== revision || !dialog.open) return;
                const files = new DataTransfer();
                files.items.add(new File([blob], 'logo-tim.png', { type: 'image/png' }));
                output.files = files.files;
                const remove = output.form?.elements.namedItem('remove_logo');
                if (remove) remove.checked = false;
                if (this.preview) URL.revokeObjectURL(this.preview);
                selection = blob;
                this.preview = URL.createObjectURL(blob);
                dialog.close();
                output.dispatchEvent(new Event('change', { bubbles: true }));
            } catch {
                this.error = 'Logo gagal diproses. Pilih ulang gambar atau coba browser lain.';
            } finally {
                this.saving = false;
            }
        },
        clear() {
            this.$refs.output.value = '';
            if (this.preview) URL.revokeObjectURL(this.preview);
            selection = null;
            this.preview = this.error = '';
        },
        uploadFailed() {
            this.uploading = false;
            this.clear();
            this.error = 'Unggahan logo gagal. Pilih ulang gambar.';
        },
        dispose() {
            revision++;
            if (frame) cancelAnimationFrame(frame);
            original = null;
            this.removing = this.before = false;
            this.color = '';
            this.tolerance = 20;
            this.notice = '';
            cropper?.destroy();
            cropper = null;
            if (source?.startsWith('blob:')) URL.revokeObjectURL(source);
            this.ready = this.saving = this.editing = false;
            this.error = '';
        },
        destroy() {
            this.dispose();
            if (this.preview) URL.revokeObjectURL(this.preview);
        },
    };
}

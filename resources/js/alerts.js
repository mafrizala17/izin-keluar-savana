import Swal from 'sweetalert2';

/**
 * Tampilkan dialog konfirmasi sebelum menjalankan aksi penting (PRD 9.4).
 */
export async function confirmAction({
    title = 'Konfirmasi',
    text = 'Apakah Anda yakin ingin melanjutkan?',
    confirmText = 'Ya, lanjutkan',
    cancelText = 'Batal',
    icon = 'warning',
    confirmButtonColor = '#2563EB',
} = {}) {
    const result = await Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        confirmButtonColor,
        cancelButtonColor: '#6B7280',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-3xl',
        },
    });

    return result.isConfirmed;
}

/**
 * Tampilkan notifikasi sukses singkat (toast otomatis hilang).
 */
export function toastSuccess(message) {
    return Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: message,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
    });
}

/**
 * Tampilkan modal error dengan penjelasan.
 */
export function showError(message, title = 'Terjadi Kesalahan') {
    return Swal.fire({
        icon: 'error',
        title,
        text: message,
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#0f172a',
    });
}

window.Swal = Swal;
window.confirmAction = confirmAction;
window.toastSuccess = toastSuccess;
window.showError = showError;

/**
 * Tampilkan modal konfirmasi dengan input keterangan realisasi (opsional/wajib jika selisih jam).
 */
export async function confirmWithNote({
    title = 'Konfirmasi',
    text = '',
    placeholder = 'Isi keterangan jika jam realisasi berbeda dari rencana...',
    confirmText = 'Simpan',
    cancelText = 'Batal',
} = {}) {
    const result = await Swal.fire({
        title,
        text,
        input: 'textarea',
        inputPlaceholder: placeholder,
        inputAttributes: {
            'aria-label': 'Keterangan realisasi',
        },
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        confirmButtonColor: '#2563EB',
        cancelButtonColor: '#6B7280',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-3xl',
        },
    });

    if (!result.isConfirmed) {
        return null;
    }

    return result.value ?? '';
}

window.confirmWithNote = confirmWithNote;

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.confirmed === 'true') {
        return;
    }

    const message = form.dataset.confirm;
    if (!message) {
        return;
    }

    event.preventDefault();

    if (form.dataset.confirmNote === 'true') {
        const note = await confirmWithNote({
            title: form.dataset.confirmTitle || 'Konfirmasi Realisasi',
            text: message,
            confirmText: form.dataset.confirmButton || 'Ya, catat',
        });

        if (note !== null) {
            const noteInput = form.querySelector('input[name="keterangan"]');
            if (noteInput) {
                noteInput.value = note;
            }
            form.dataset.confirmed = 'true';
            form.submit();
        }
        return;
    }

    const confirmed = await confirmAction({
        title: form.dataset.confirmTitle || 'Konfirmasi',
        text: message,
        confirmText: form.dataset.confirmButton || 'Ya, lanjutkan',
        icon: form.dataset.confirmIcon || 'warning',
    });

    if (confirmed) {
        form.dataset.confirmed = 'true';
        form.submit();
    }
});

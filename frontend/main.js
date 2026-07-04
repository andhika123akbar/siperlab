// ── SweetAlert2 Toast Notification ──
function showToast(msg, type = 'success') {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    Toast.fire({
        icon: type === 'success' ? 'success' : 'error',
        title: msg
    });
}

// ── Auto-hide alerts manual after 5 detik ──
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity .5s, transform .5s';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-10px)';
            setTimeout(() => el.remove(), 500);
        }, 5000);
    });
});

// ── Validasi waktu (start < end) dengan SweetAlert ──
document.addEventListener('DOMContentLoaded', () => {
    const startInput = document.querySelector('input[name="start_time"]');
    const endInput   = document.querySelector('input[name="end_time"]');
    if (startInput && endInput) {
        endInput.addEventListener('change', () => {
            if (startInput.value && endInput.value && endInput.value <= startInput.value) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Waktu Tidak Valid!',
                    text: 'Jam selesai harus lebih besar dari jam mulai.',
                    confirmButtonColor: '#4f46e5'
                });
                endInput.value = '';
            }
        });
    }
});
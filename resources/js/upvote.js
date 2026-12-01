function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

function setFeedback(widget, message, type = 'success', loginUrl = null) {
    const box = widget.querySelector('[data-upvote-feedback]');
    if (!box) return;

    box.classList.remove(
        'hidden',
        'bg-emerald-50',
        'text-emerald-800',
        'border-emerald-200',
        'bg-rose-50',
        'text-rose-800',
        'border-rose-200',
        'bg-amber-50',
        'text-amber-800',
        'border-amber-200'
    );
    box.classList.add('border');

    if (type === 'success') {
        box.classList.add('bg-emerald-50', 'text-emerald-800', 'border-emerald-200');
    } else if (type === 'warning') {
        box.classList.add('bg-amber-50', 'text-amber-800', 'border-amber-200');
    } else {
        box.classList.add('bg-rose-50', 'text-rose-800', 'border-rose-200');
    }

    // Gunakan textContent & createElement agar aman dari XSS
    box.textContent = '';
    const textSpan = document.createElement('span');
    textSpan.textContent = message;
    box.appendChild(textSpan);

    if (loginUrl) {
        const link = document.createElement('a');
        link.href = loginUrl;
        link.textContent = ' Masuk sekarang →';
        link.className = 'font-bold underline ml-1 hover:opacity-80';
        if (widget.dataset.laporanId) {
            link.setAttribute('dusk', `link-login-upvote-${widget.dataset.laporanId}`);
        }
        box.appendChild(link);
    }
}

function applyUpvotedVisual(widget, canCancel = true) {
    const btn = widget.querySelector('[data-upvote-btn]');
    const cancelBtn = widget.querySelector('[data-cancel-upvote-btn]');
    const label = widget.querySelector('[data-upvote-label]');

    if (btn) {
        btn.disabled = true;
        btn.setAttribute('aria-pressed', 'true');
        btn.classList.remove(
            'bg-white',
            'text-[#1F3A5F]',
            'border-slate-300',
            'hover:bg-teal-50',
            'hover:border-[#0E7C86]',
            'hover:text-[#0E7C86]',
            'cursor-pointer'
        );
        btn.classList.add('bg-[#0E7C86]', 'text-white', 'border-[#0E7C86]', 'cursor-default');
    }

    if (label) {
        label.textContent = 'Sudah Di-upvote';
    }

    if (cancelBtn && canCancel) {
        cancelBtn.classList.remove('hidden');
        cancelBtn.disabled = false;
    }
}

function applyUnupvotedVisual(widget) {
    const btn = widget.querySelector('[data-upvote-btn]');
    const cancelBtn = widget.querySelector('[data-cancel-upvote-btn]');
    const label = widget.querySelector('[data-upvote-label]');

    if (btn) {
        btn.disabled = false;
        btn.setAttribute('aria-pressed', 'false');
        btn.classList.remove('bg-[#0E7C86]', 'text-white', 'border-[#0E7C86]', 'cursor-default');
        btn.classList.add(
            'bg-white',
            'text-[#1F3A5F]',
            'border-slate-300',
            'hover:bg-teal-50',
            'hover:border-[#0E7C86]',
            'hover:text-[#0E7C86]',
            'cursor-pointer'
        );
    }

    if (label) {
        label.textContent = 'Upvote';
    }

    if (cancelBtn) {
        cancelBtn.classList.add('hidden');
        cancelBtn.disabled = false;
    }
}

document.addEventListener('click', async (event) => {
    const upvoteBtn = event.target.closest('[data-upvote-btn]');
    if (upvoteBtn) {
        if (upvoteBtn.disabled || upvoteBtn.dataset.loading === 'true') return;

        const widget = upvoteBtn.closest('.upvote-widget');
        if (!widget) return;

        if (widget.dataset.authenticated !== 'true') {
            setFeedback(
                widget,
                'Silakan masuk (login) sebagai warga terlebih dahulu untuk memberikan upvote.',
                'warning',
                widget.dataset.loginUrl || '/login'
            );
            return;
        }

        upvoteBtn.dataset.loading = 'true';
        upvoteBtn.disabled = true;

        try {
            const response = await fetch(widget.dataset.upvoteUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({}),
            });

            if (response.status === 401) {
                upvoteBtn.disabled = false;
                setFeedback(
                    widget,
                    'Sesi Anda belum aktif. Silakan masuk (login) terlebih dahulu untuk memberikan upvote.',
                    'warning',
                    widget.dataset.loginUrl || '/login'
                );
                return;
            }

            const data = await response.json().catch(() => ({}));
            const countEl = widget.querySelector('[data-upvote-count]');

            if (response.ok && data.success) {
                if (countEl && typeof data.upvotes_count === 'number') {
                    countEl.textContent = String(data.upvotes_count);
                }
                applyUpvotedVisual(widget, data.can_cancel !== false);
                setFeedback(widget, data.message || 'Upvote berhasil diberikan.', 'success');
            } else {
                if (countEl && typeof data.upvotes_count === 'number') {
                    countEl.textContent = String(data.upvotes_count);
                }
                if (data.already_upvoted) {
                    applyUpvotedVisual(widget, data.can_cancel !== false);
                } else {
                    upvoteBtn.disabled = false;
                }
                setFeedback(widget, data.message || 'Gagal memberikan upvote. Silakan coba lagi.', 'error');
            }
        } catch (err) {
            upvoteBtn.disabled = false;
            setFeedback(widget, 'Gagal terhubung ke server. Jumlah dukungan tidak berubah.', 'error');
        } finally {
            delete upvoteBtn.dataset.loading;
        }
        return;
    }

    const cancelBtn = event.target.closest('[data-cancel-upvote-btn]');
    if (cancelBtn) {
        if (cancelBtn.disabled || cancelBtn.dataset.loading === 'true') return;

        const widget = cancelBtn.closest('.upvote-widget');
        if (!widget) return;

        cancelBtn.dataset.loading = 'true';
        cancelBtn.disabled = true;

        try {
            const response = await fetch(widget.dataset.cancelUrl, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 401) {
                cancelBtn.disabled = false;
                setFeedback(
                    widget,
                    'Silakan masuk (login) terlebih dahulu.',
                    'warning',
                    widget.dataset.loginUrl || '/login'
                );
                return;
            }

            const data = await response.json().catch(() => ({}));
            const countEl = widget.querySelector('[data-upvote-count]');

            if (response.ok && data.success) {
                if (countEl && typeof data.upvotes_count === 'number') {
                    countEl.textContent = String(data.upvotes_count);
                }
                applyUnupvotedVisual(widget);
                setFeedback(widget, data.message || 'Upvote berhasil dibatalkan.', 'warning');
            } else {
                if (countEl && typeof data.upvotes_count === 'number') {
                    countEl.textContent = String(data.upvotes_count);
                }
                cancelBtn.disabled = false;
                setFeedback(widget, data.message || 'Gagal membatalkan upvote.', 'error');
            }
        } catch (err) {
            cancelBtn.disabled = false;
            setFeedback(widget, 'Gagal terhubung ke server. Status dukungan tetap aman.', 'error');
        } finally {
            delete cancelBtn.dataset.loading;
        }
    }
});

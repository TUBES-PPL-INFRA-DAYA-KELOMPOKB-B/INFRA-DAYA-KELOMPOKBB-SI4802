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

function requireLogin(widget, message) {
    setFeedback(widget, message, 'warning', widget.dataset.loginUrl || '/login');
}

function sendVote(widget, cancel) {
    const options = {
        method: cancel ? 'DELETE' : 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
    };
    if (!cancel) options.body = JSON.stringify({});
    return fetch(cancel ? widget.dataset.cancelUrl : widget.dataset.upvoteUrl, options);
}

function updateVoteCount(widget, count) {
    const element = widget.querySelector('[data-upvote-count]');
    if (element && typeof count === 'number') {
        element.textContent = String(count);
    }
}

function showVoteSuccess(widget, data, cancel) {
    if (cancel) {
        applyUnupvotedVisual(widget);
        setFeedback(widget, data.message || 'Upvote berhasil dibatalkan.', 'warning');
        return;
    }
    applyUpvotedVisual(widget, data.can_cancel !== false);
    setFeedback(widget, data.message || 'Upvote berhasil diberikan.', 'success');
}

function showVoteError(widget, button, data, cancel) {
    if (!cancel && data.already_upvoted) {
        applyUpvotedVisual(widget, data.can_cancel !== false);
    } else {
        button.disabled = false;
    }
    const fallback = cancel ? 'Gagal membatalkan upvote.' : 'Gagal memberikan upvote. Silakan coba lagi.';
    setFeedback(widget, data.message || fallback, 'error');
}

async function handleVote(widget, button, cancel) {
    button.dataset.loading = 'true';
    button.disabled = true;
    try {
        const response = await sendVote(widget, cancel);
        if (response.status === 401) {
            button.disabled = false;
            requireLogin(widget, cancel
                ? 'Silakan masuk (login) terlebih dahulu.'
                : 'Sesi Anda belum aktif. Silakan masuk (login) terlebih dahulu untuk memberikan upvote.');
            return;
        }

        const data = await response.json().catch(() => ({}));
        updateVoteCount(widget, data.upvotes_count);
        if (response.ok && data.success) {
            showVoteSuccess(widget, data, cancel);
        } else {
            showVoteError(widget, button, data, cancel);
        }
    } catch {
        button.disabled = false;
        const message = cancel
            ? 'Gagal terhubung ke server. Status dukungan tetap aman.'
            : 'Gagal terhubung ke server. Jumlah dukungan tidak berubah.';
        setFeedback(widget, message, 'error');
    } finally {
        delete button.dataset.loading;
    }
}

document.addEventListener('click', async (event) => {
    const upvote = event.target.closest('[data-upvote-btn]');
    const button = upvote || event.target.closest('[data-cancel-upvote-btn]');
    if (!button || button.disabled || button.dataset.loading === 'true') return;

    const widget = button.closest('.upvote-widget');
    if (!widget) return;

    if (upvote && widget.dataset.authenticated !== 'true') {
        requireLogin(widget, 'Silakan masuk (login) sebagai warga terlebih dahulu untuk memberikan upvote.');
        return;
    }

    await handleVote(widget, button, !upvote);
});

@props(['laporan'])

@php
    $hasKomentarTable = \Illuminate\Support\Facades\Schema::hasTable('komentar') && method_exists($laporan, 'komentar');
    $canAccessComments = $hasKomentarTable && auth()->check() && auth()->user()->can('viewAnyForLaporan', [\App\Models\Komentar::class, $laporan]);
    $komentarList = $canAccessComments
        ? $laporan->komentar()->with('user')->orderBy('created_at', 'asc')->get()
        : collect();
@endphp

@if($canAccessComments)
<x-card class="p-6 space-y-5" id="komentar-section" dusk="komentar-section">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-base font-bold text-slate-800">Kolom Komentar &amp; Klarifikasi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Komunikasi resmi antara pelapor, Admin DSDABM, dan Petugas Lapangan.</p>
        </div>
        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full" id="komentar-count">
            {{ $komentarList->count() }} Komentar
        </span>
    </div>

    <div id="komentar-list" dusk="komentar-list" class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
        @forelse($komentarList as $item)
            @php
                $badgeClasses = match ($item->user?->role) {
                    'admin' => 'bg-blue-100 text-blue-700 border-blue-200',
                    'petugas' => 'bg-amber-100 text-amber-800 border-amber-200',
                    default => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                };
            @endphp
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5" dusk="komentar-item-{{ $item->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-800">{{ $item->user?->name ?? 'Pengguna' }}</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeClasses }}">
                            {{ $item->role_label }}
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-400">{{ $item->created_at?->format('d M Y, H:i') }}</span>
                </div>
                <p class="text-sm text-slate-700 whitespace-pre-line break-words">{{ $item->isi_komentar }}</p>
            </div>
        @empty
            <div id="komentar-empty" class="py-8 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                Belum ada komentar pada tiket ini. Mulai percakapan di bawah.
            </div>
        @endforelse
    </div>

    <form
        id="komentar-form"
        dusk="komentar-form"
        method="POST"
        action="{{ route('laporan.komentar.store', $laporan->id, false) }}"
        class="space-y-3 pt-2 border-t border-slate-100"
    >
        @csrf
        <div>
            <label for="isi_komentar" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Tulis Komentar Baru
            </label>
            <textarea
                id="isi_komentar"
                name="isi_komentar"
                dusk="komentar-input"
                rows="3"
                maxlength="2000"
                placeholder="Tulis klarifikasi lokasi, progres lapangan, atau pertanyaan..."
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >{{ old('isi_komentar') }}</textarea>
            <p id="komentar-error" dusk="komentar-error" class="text-xs text-rose-600 mt-1 {{ $errors->has('isi_komentar') ? '' : 'hidden' }}">
                {{ $errors->first('isi_komentar') }}
            </p>
        </div>
        <div class="flex justify-end">
            <button
                type="submit"
                id="komentar-submit-btn"
                dusk="komentar-submit-btn"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 text-xs font-bold shadow-xs transition-colors cursor-pointer"
            >
                <span>Kirim Komentar</span>
            </button>
        </div>
    </form>
</x-card>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('komentar-form');
    if (!form) return;

    const input = document.getElementById('isi_komentar');
    const errorEl = document.getElementById('komentar-error');
    const listEl = document.getElementById('komentar-list');
    const countEl = document.getElementById('komentar-count');
    const submitBtn = document.getElementById('komentar-submit-btn');

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        errorEl.textContent = '';
        errorEl.classList.add('hidden');
        submitBtn.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
                body: new FormData(form),
            });

            const data = await response.json();

            if (!response.ok) {
                const msg = (data.errors && data.errors.isi_komentar && data.errors.isi_komentar[0])
                    || data.message
                    || 'Gagal mengirim komentar.';
                errorEl.textContent = msg;
                errorEl.classList.remove('hidden');
                return;
            }

            const emptyEl = document.getElementById('komentar-empty');
            if (emptyEl) emptyEl.remove();

            const k = data.komentar;
            const item = document.createElement('div');
            item.className = 'rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5';
            item.setAttribute('dusk', 'komentar-item-' + k.id);

            const header = document.createElement('div');
            header.className = 'flex flex-wrap items-center justify-between gap-2';

            const left = document.createElement('div');
            left.className = 'flex items-center gap-2';

            const nameSpan = document.createElement('span');
            nameSpan.className = 'text-xs font-bold text-slate-800';
            nameSpan.textContent = k.user_name;

            const badgeSpan = document.createElement('span');
            let badgeColor = 'bg-emerald-100 text-emerald-700 border-emerald-200';
            if (k.role === 'admin') badgeColor = 'bg-blue-100 text-blue-700 border-blue-200';
            else if (k.role === 'petugas') badgeColor = 'bg-amber-100 text-amber-800 border-amber-200';
            badgeSpan.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border ' + badgeColor;
            badgeSpan.textContent = k.role_label;

            left.appendChild(nameSpan);
            left.appendChild(badgeSpan);

            const timeSpan = document.createElement('span');
            timeSpan.className = 'text-[11px] text-slate-400';
            timeSpan.textContent = k.created_at || '';

            header.appendChild(left);
            header.appendChild(timeSpan);

            const bodyP = document.createElement('p');
            bodyP.className = 'text-sm text-slate-700 whitespace-pre-line break-words';
            bodyP.textContent = k.isi_komentar;

            item.appendChild(header);
            item.appendChild(bodyP);
            listEl.appendChild(item);

            const currentCount = listEl.querySelectorAll('[dusk^="komentar-item-"]').length;
            if (countEl) {
                countEl.textContent = currentCount + ' Komentar';
            }

            input.value = '';
            listEl.scrollTop = listEl.scrollHeight;
        } catch (err) {
            errorEl.textContent = 'Terjadi kesalahan jaringan saat mengirim komentar.';
            errorEl.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
        }
    });
});
</script>
@endif

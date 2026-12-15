<x-admin-layout title="Surat Tugas">
    <div class="space-y-6">
        <h1 class="text-2xl font-bold text-slate-800">Surat Perintah Tugas</h1>
        @if (session('error'))
            <p role="alert" class="rounded-lg bg-rose-50 p-4 text-rose-800">{{ session('error') }}</p>
        @endif
        <form method="GET" action="{{ route('admin.surat-tugas.index') }}" class="flex flex-wrap items-center gap-3">
            <label for="search" class="sr-only">Nomor surat, nomor tiket, atau nama petugas</label>
            <input id="search" type="search" name="search" value="{{ $search }}" placeholder="Nomor surat, tiket, atau nama petugas"
                   class="min-w-0 flex-1 rounded-lg border-slate-300 px-4 py-2">
            <button class="rounded-lg bg-teal-700 px-5 py-2 font-semibold text-white">Cari</button>
            <a class="px-3 py-2 text-teal-800" href="{{ route('admin.surat-tugas.index') }}">Reset</a>
        </form>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        @foreach (['Nomor surat', 'Tiket', 'Petugas', 'Tanggal disposisi', 'Status', 'Aksi'] as $label)
                            <th scope="col" class="p-4">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($disposisiList as $row)
                        <tr>
                            <td class="p-4 font-semibold">{{ $row->nomor_surat_tugas }}</td>
                            <td class="p-4">{{ $row->laporan?->nomor_tiket ?? '-' }}</td>
                            <td class="p-4">{{ $row->petugas?->name ?? '-' }}</td>
                            <td class="p-4">{{ $row->tanggal_disposisi?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="p-4">{{ strtoupper(str_replace('_', ' ', $row->status_penugasan)) }}</td>
                            <td class="p-4"><a class="font-semibold text-teal-700" href="{{ route('admin.surat-tugas.show', $row->id) }}">Pratinjau</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-slate-600">
                            {{ $search === '' ? 'Belum ada disposisi yang dapat ditampilkan' : 'Disposisi tidak ditemukan' }}
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $disposisiList->links() }}
    </div>
</x-admin-layout>

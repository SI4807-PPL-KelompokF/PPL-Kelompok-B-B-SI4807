@php
    $actionViewer = $viewer ?? Auth::user();
@endphp

@if ($tiket->canBeEditedOrCancelledBy($actionViewer))
    <a href="{{ route('pengajuan.edit', $tiket->nomor_tiket) }}"
       dusk="btn-edit-pengajuan"
       class="tu-btn tu-btn--ghost tu-btn--sm border-amber-300 dark:border-amber-700/70 text-amber-900 dark:text-amber-200 hover:border-tiger-flame hover:text-tiger-flame">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
        </svg>
        <span>Edit Pengajuan</span>
    </a>

    <button type="button"
            onclick="openBatalPengajuanModal()"
            dusk="btn-batal-pengajuan"
            class="tu-btn tu-btn--ghost tu-btn--sm border-red-300 dark:border-red-800/80 text-racing-red dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-950/40 hover:border-racing-red">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
        <span>Batalkan Pengajuan</span>
    </button>

    {{-- Modal Konfirmasi Pembatalan Pengajuan (SPK-25) --}}
    <div id="modal-batal-pengajuan"
         dusk="modal-batal-pengajuan"
         class="fixed inset-0 z-50 hidden bg-black/60 dark:bg-black/75 backdrop-blur-sm flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-batal-title"
         onclick="if (event.target === this) closeBatalPengajuanModal()">
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg max-w-md w-full overflow-hidden shadow-sm text-left" onclick="event.stopPropagation()">
            <div class="flex items-start justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <h3 id="modal-batal-title" class="text-base font-bold text-gray-950 dark:text-white">
                        Batalkan Pengajuan Pengujian?
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Aksi ini bersifat permanen dan membebaskan kuota instrumen.
                    </p>
                </div>
                <button type="button"
                        onclick="closeBatalPengajuanModal()"
                        dusk="btn-tutup-modal-batal"
                        class="tu-icon-btn !w-8 !h-8"
                        aria-label="Tutup modal">
                    &times;
                </button>
            </div>

            <form method="POST" action="{{ route('pengajuan.cancel', $tiket->nomor_tiket) }}" id="form-batal-pengajuan">
                @csrf
                <div class="p-6 space-y-4">
                    <div class="rounded-md border border-red-200 dark:border-red-900/60 bg-red-50/70 dark:bg-red-950/30 px-4 py-3 space-y-1">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-racing-red dark:text-red-400">
                            Tiket yang Dibatalkan
                        </p>
                        <p class="text-sm font-bold text-gray-950 dark:text-white tu-mono">
                            {{ $tiket->nomor_tiket }}
                        </p>
                        <p class="text-xs text-gray-600 dark:text-gray-300">
                            {{ $tiket->nama_sampel }} &middot; {{ $tiket->instrumen }}
                        </p>
                    </div>

                    <div>
                        <label for="alasan_pembatalan" class="tu-label">Alasan Pembatalan (Opsional)</label>
                        <textarea id="alasan_pembatalan"
                                  name="alasan_pembatalan"
                                  rows="3"
                                  maxlength="500"
                                  dusk="input-alasan-pembatalan"
                                  placeholder="Contoh: Jadwal pengujian berubah atau sampel perlu disiapkan ulang..."
                                  class="tu-input"></textarea>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            Slot kuota harian instrumen pada tanggal <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $tiket->tanggal_uji ? $tiket->tanggal_uji->format('d/m/Y') : '-' }}</span> akan langsung tersedia kembali.
                        </p>
                    </div>
                </div>

                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-950/60 border-t border-gray-200 dark:border-gray-800 flex justify-end gap-2.5">
                    <button type="button" onclick="closeBatalPengajuanModal()" dusk="btn-batal-modal" class="tu-btn tu-btn--ghost tu-btn--sm">
                        Kembali
                    </button>
                    <button type="submit" dusk="btn-konfirmasi-batal" class="tu-btn tu-btn--sm">
                        Ya, Batalkan Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openBatalPengajuanModal() {
            var modal = document.getElementById('modal-batal-pengajuan');
            var textarea = document.getElementById('alasan_pembatalan');
            if (!modal) return;
            modal.classList.remove('hidden');
            if (textarea) {
                setTimeout(function () { textarea.focus(); }, 50);
            }
        }

        function closeBatalPengajuanModal() {
            var modal = document.getElementById('modal-batal-pengajuan');
            if (!modal) return;
            modal.classList.add('hidden');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeBatalPengajuanModal();
            }
        });
    </script>
@elseif ($tiket->isDibatalkan())
    <span dusk="badge-status-dibatalkan"
          class="tu-chip bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-700 text-xs">
        Status: Dibatalkan
    </span>
@endif

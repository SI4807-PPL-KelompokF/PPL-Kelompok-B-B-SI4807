@php
    $actionViewer = $viewer ?? Auth::user();
@endphp

@if ($tiket->canBeEditedOrCancelledBy($actionViewer))
    <a href="{{ route('pengajuan.edit', $tiket->nomor_tiket) }}"
       dusk="btn-edit-pengajuan"
       class="tu-btn tu-btn--ghost tu-btn--sm border-amber-300 dark:border-amber-700/80 text-amber-900 dark:text-amber-200 hover:border-tiger-flame hover:text-tiger-flame">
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
         class="fixed inset-0 z-50 hidden bg-gray-950/65 dark:bg-black/80 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-batal-title"
         onclick="if (event.target === this) closeBatalPengajuanModal()">
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg max-w-md w-full overflow-hidden text-left" onclick="event.stopPropagation()">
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
                        aria-label="Tutup dialog pembatalan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST"
                  action="{{ route('pengajuan.cancel', $tiket->nomor_tiket) }}"
                  id="form-batal-pengajuan"
                  onsubmit="lockBatalSubmitButton()">
                @csrf
                <div class="p-6 space-y-4">
                    <div class="rounded-md border border-red-200 dark:border-red-900/70 bg-red-50/70 dark:bg-red-950/35 px-4 py-3 space-y-1">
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

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label for="alasan_pembatalan" class="tu-label !mb-0">Alasan Pembatalan (Opsional)</label>
                            <span id="counter-alasan-batal" class="text-[11px] text-gray-400 dark:text-gray-500 tabular-nums">0 / 500</span>
                        </div>

                        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Pilihan cepat alasan pembatalan">
                            <button type="button"
                                    dusk="chip-alasan-jadwal"
                                    onclick="applyQuickCancelReason('Jadwal pengujian riset berubah dan akan dijadwalkan ulang.')"
                                    class="px-2.5 py-1 text-[11px] font-medium rounded border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-racing-red hover:text-racing-red dark:hover:border-red-500 transition-colors">
                                Perubahan jadwal
                            </button>
                            <button type="button"
                                    dusk="chip-alasan-preparasi"
                                    onclick="applyQuickCancelReason('Spesimen perlu preparasi ulang sesuai SOP laboratorium.')"
                                    class="px-2.5 py-1 text-[11px] font-medium rounded border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-racing-red hover:text-racing-red dark:hover:border-red-500 transition-colors">
                                Preparasi ulang sampel
                            </button>
                            <button type="button"
                                    dusk="chip-alasan-instrumen"
                                    onclick="applyQuickCancelReason('Pergantian pilihan instrumen atau metode karakterisasi uji.')"
                                    class="px-2.5 py-1 text-[11px] font-medium rounded border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-racing-red hover:text-racing-red dark:hover:border-red-500 transition-colors">
                                Ganti instrumen
                            </button>
                        </div>

                        <textarea id="alasan_pembatalan"
                                  name="alasan_pembatalan"
                                  rows="3"
                                  maxlength="500"
                                  oninput="updateCancelReasonCounter()"
                                  dusk="input-alasan-pembatalan"
                                  placeholder="Contoh: Jadwal pengujian berubah atau sampel perlu disiapkan ulang..."
                                  class="tu-input"></textarea>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Slot kuota harian instrumen pada tanggal <span class="font-semibold text-gray-800 dark:text-gray-200 tabular-nums">{{ $tiket->tanggal_uji ? $tiket->tanggal_uji->format('d/m/Y') : '-' }}</span> akan langsung tersedia kembali.
                        </p>
                    </div>
                </div>

                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-950/60 border-t border-gray-200 dark:border-gray-800 flex justify-end gap-2.5">
                    <button type="button" onclick="closeBatalPengajuanModal()" dusk="btn-batal-modal" class="tu-btn tu-btn--ghost tu-btn--sm">
                        Kembali
                    </button>
                    <button type="submit" id="btn-submit-konfirmasi-batal" dusk="btn-konfirmasi-batal" class="tu-btn tu-btn--sm">
                        <span>Ya, Batalkan Pengajuan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateCancelReasonCounter() {
            var textarea = document.getElementById('alasan_pembatalan');
            var counter = document.getElementById('counter-alasan-batal');
            if (!textarea || !counter) return;
            counter.textContent = textarea.value.length + ' / 500';
        }

        function applyQuickCancelReason(reasonText) {
            var textarea = document.getElementById('alasan_pembatalan');
            if (!textarea) return;
            textarea.value = reasonText;
            updateCancelReasonCounter();
            textarea.focus();
        }

        function lockBatalSubmitButton() {
            var btn = document.getElementById('btn-submit-konfirmasi-batal');
            if (!btn) return;
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');
        }

        function openBatalPengajuanModal() {
            var modal = document.getElementById('modal-batal-pengajuan');
            var textarea = document.getElementById('alasan_pembatalan');
            if (!modal) return;
            modal.classList.remove('hidden');
            updateCancelReasonCounter();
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

    @if ($tiket->isOwnedBy($actionViewer))
        <a href="{{ route('pengajuan.create') }}"
           dusk="btn-ajukan-ulang-batal"
           class="tu-btn tu-btn--ghost tu-btn--sm border-gray-300 dark:border-gray-700 text-gray-800 dark:text-gray-200 hover:border-racing-red hover:text-racing-red">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Ajukan Sampel Baru</span>
        </a>
    @endif
@endif

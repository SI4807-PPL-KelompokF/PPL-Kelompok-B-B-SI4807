<!-- ============================================================== -->
<!-- PBI-17: KOMPONEN DISKUSI & CATATAN TIKET                       -->
<!-- ============================================================== -->
@if (Auth::user()->isPemohon() || Auth::user()->isLaboran())
<section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-6 sm:p-8 shadow-sm tu-reveal" aria-labelledby="diskusi-heading" dusk="section-diskusi-tiket">
    <div class="border-b border-gray-100 dark:border-gray-800 pb-5 mb-6">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-racing-red/10 dark:bg-red-900/40 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-racing-red dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
            </div>
            <div>
                <h2 id="diskusi-heading" class="text-lg font-bold tracking-tight text-gray-950 dark:text-white">
                    Diskusi &amp; Catatan Tiket
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Ruang komunikasi antara Pemohon dan Laboran terkait tiket <span class="tu-mono font-semibold text-gray-700 dark:text-gray-300">{{ $tiket->nomor_tiket }}</span>
                </p>
            </div>
        </div>
    </div>

    {{-- Notifikasi diskusi --}}
    @if (session('diskusi_status'))
        <div class="mb-4 p-3 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 rounded-md text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2" role="alert" dusk="alert-diskusi-sukses">
            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('diskusi_status') }}</span>
        </div>
    @endif

    {{-- Riwayat Percakapan --}}
    <div class="space-y-4 mb-6 max-h-[480px] overflow-y-auto pr-1" dusk="diskusi-riwayat">
        @forelse ($diskusi as $item)
            @php
                $isLaboranMsg = $item->user && $item->user->isLaboran();
                $senderName = $item->user ? $item->user->displayName() : 'Pengguna';
                $sentAt = $item->waktu_kirim ?: $item->created_at;
            @endphp
            <div class="flex {{ $isLaboranMsg ? 'justify-start' : 'justify-end' }}" dusk="diskusi-pesan-{{ $item->id }}">
                <div class="max-w-[85%] sm:max-w-[70%] rounded-lg p-4 {{ $isLaboranMsg ? 'bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700' : 'bg-racing-red/5 dark:bg-red-950/40 border border-racing-red/20 dark:border-red-800/60' }}">
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="text-xs font-bold {{ $isLaboranMsg ? 'text-tiger-flame dark:text-orange-400' : 'text-racing-red dark:text-red-400' }}">
                            {{ $senderName }}
                        </span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold {{ $isLaboranMsg ? 'bg-tiger-flame/10 dark:bg-orange-900/40 text-tiger-flame dark:text-orange-300' : 'bg-racing-red/10 dark:bg-red-900/50 text-racing-red dark:text-red-300' }}">
                            {{ $isLaboranMsg ? 'Laboran' : 'Pemohon' }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-800 dark:text-gray-100 leading-relaxed whitespace-pre-line break-words" dusk="diskusi-isi-{{ $item->id }}">{{ $item->pesan }}</p>
                    <p class="text-[10px] text-gray-400 dark:text-gray-400 mt-2 tu-mono" dusk="diskusi-waktu-{{ $item->id }}">
                        {{ $sentAt ? $sentAt->translatedFormat('d M Y, H:i') : '-' }} WIB
                    </p>
                </div>
            </div>
        @empty
            <div class="text-center py-10" dusk="diskusi-empty-state">
                <div class="w-14 h-14 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-7 h-7 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Belum ada pesan</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Mulai komunikasi dengan mengirimkan catatan pertama.</p>
            </div>
        @endforelse
    </div>

    {{-- Form Kirim Pesan --}}
    <div class="border-t border-gray-100 dark:border-gray-800 pt-5" dusk="diskusi-form-wrapper">
        <form method="POST" action="{{ route('pengajuan.diskusi.store', $tiket->nomor_tiket) }}" dusk="form-diskusi">
            @csrf
            <div class="space-y-3">
                <label for="pesan" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Tulis Catatan / Pesan
                </label>
                <textarea
                    id="pesan"
                    name="pesan"
                    rows="3"
                    maxlength="5000"
                    placeholder="Tulis pesan atau catatan terkait tiket pengujian ini..."
                    class="w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-racing-red dark:focus:border-red-500 focus:ring-1 focus:ring-racing-red dark:focus:ring-red-500 transition-colors resize-y @error('pesan') border-racing-red ring-1 ring-racing-red dark:border-red-500 @enderror"
                    dusk="input-diskusi-pesan"
                >{{ old('pesan') }}</textarea>

                @error('pesan')
                    <p class="text-xs text-racing-red dark:text-red-400 font-medium flex items-center gap-1" dusk="error-diskusi-pesan">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror

                <div class="flex items-center justify-end">
                    <button type="submit" class="tu-btn tu-btn--sm" dusk="btn-kirim-diskusi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span>Kirim Catatan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</section>
@endif

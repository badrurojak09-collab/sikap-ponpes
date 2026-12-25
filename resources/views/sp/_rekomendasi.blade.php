@php
    $r = $rekomendasi ?? null;
    $bolehProses = auth()->user()?->role && in_array(auth()->user()->role, ['admin', 'keamanan', 'pengasuh'], true);
    $labelStatus = match ($r['status'] ?? null) {
        'belum_cukup' => 'Belum perlu SP',
        'sudah_terbit' => 'Sudah terbit',
        'menunggu_persetujuan' => 'Menunggu persetujuan',
        'perlu_diproses' => 'Perlu diproses',
        default => '-',
    };
    $kelasStatus = match ($r['status'] ?? null) {
        'perlu_diproses' => 'lencana-emas',
        'menunggu_persetujuan' => 'lencana-info',
        'sudah_terbit' => 'lencana-ringan',
        default => 'lencana-netral',
    };
@endphp

@if ($r)
    <div class="kartu">
        <div class="kartu-kepala">
            <span class="kartu-judul">Rekomendasi SP</span>
            <span class="lencana {{ $kelasStatus }}">{{ $labelStatus }}</span>
        </div>
        <div class="kartu-isi space-y-3 text-sm">
            <div class="flex justify-between">
                <span class="teks-redup">Poin tahun ini</span>
                <strong>{{ $r['poin'] }}</strong>
            </div>
            <div class="flex justify-between">
                <span class="teks-redup">Level menurut poin</span>
                <strong>{{ $r['level_poin'] > 0 ? 'SP '.$r['level_poin'] : '—' }}</strong>
            </div>
            <div class="flex justify-between">
                <span class="teks-redup">SP tertinggi terbit</span>
                <strong>{{ $r['level_terbit'] > 0 ? 'SP '.$r['level_terbit'] : '—' }}</strong>
            </div>

            <p class="text-xs teks-redup">
                @if ($r['status'] === 'belum_cukup')
                    Poin belum mencapai ambang SP1.
                @elseif ($r['status'] === 'sudah_terbit')
                    SP level {{ $r['level_terbit'] }} sudah terbit untuk tahun ajaran ini. Belum ada level lebih tinggi yang perlu diproses.
                @elseif ($r['status'] === 'menunggu_persetujuan')
                    SP {{ $r['level'] }} sudah diajukan dan sedang menunggu persetujuan Keamanan lalu Pengasuh.
                @else
                    Poin mencapai ambang SP {{ $r['level'] }} ({{ $r['ambang'] }} poin). Draf SP {{ $r['level'] }} perlu dibuat atau dinaikkan.
                @endif
            </p>

            @if ($r['bisa_diproses'] && $bolehProses)
                <form method="POST" action="{{ route('sp.rekomendasi', $r['santri']) }}">
                    @csrf
                    <button class="btn btn-emas w-full" type="submit">
                        {{ $r['sp'] && $r['sp']->status === 'draft' ? 'Naikkan draf ke SP '.$r['level'] : 'Buat draf SP '.$r['level'] }}
                    </button>
                </form>
            @endif

            @if ($r['sp'])
                <a href="{{ route('sp.show', $r['sp']) }}" class="btn btn-garis w-full">Buka SP {{ $r['sp']->level }}</a>
            @endif
        </div>
    </div>
@endif

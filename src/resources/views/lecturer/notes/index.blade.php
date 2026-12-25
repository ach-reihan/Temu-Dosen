@extends('layouts.app')

@section('title', 'Riwayat Catatan Bimbingan')

@section('content')
@php
    use App\Support\StatusBadge;
@endphp

<div class="mb-4">
    <h1 class="h4 fw-bold td-text-navy mb-1">Riwayat Catatan Bimbingan</h1>
    <p class="text-muted small mb-0">Daftar sesi bimbingan yang telah selesai beserta catatan arahan atau revisi.</p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($notes->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                Belum ada riwayat bimbingan yang selesai.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Tiket</th>
                            <th>Mahasiswa</th>
                            <th>Topik</th>
                            <th>Catatan Dosen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notes as $note)
                            <tr>
                                <td>{{ $note->schedule->tanggal->format('d/m/Y') }}</td>
                                <td class="fw-semibold td-text-navy">{{ StatusBadge::formatTicketNumber($note->no_antrean) }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $note->student->nama }}</div>
                                    <div class="small text-muted">{{ $note->student->nim_nip }}</div>
                                </td>
                                <td>{{ $note->topik }}</td>
                                <td>{{ $note->catatan_dosen ?: 'Tidak ada catatan tambahan.' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if ($notes->hasPages())
        <div class="card-footer bg-white">
            {{ $notes->links() }}
        </div>
    @endif
</div>
@endsection

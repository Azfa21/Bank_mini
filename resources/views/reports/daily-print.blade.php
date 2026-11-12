@extends('layouts.app')

@php
    $bankName = \App\Models\SystemConfig::value('bank_name', 'Bank Mini Sekolah');
    $statusLabels = [
        'draft' => 'Draf',
        'submitted' => 'Menunggu validasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];
    $backQuery = array_filter([
        'period' => 'daily',
        'report_date' => $reportDate->toDateString(),
        'status' => $status,
    ]);
@endphp

@section('title', 'Cetak Laporan Harian | Bank Mini')
@section('section', 'Administrator')

@section('content')
    <style>
        @media print {
            /* Alasan: orientasi mendatar menjaga kolom saldo per teller terbaca pada cetakan. */
            @page {
                size: A4 landscape;
                margin: 12mm;
            }
        }
    </style>

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Laporan kas harian</h1>
            <p class="mt-1 text-sm text-stone-600">Tanggal kerja {{ $reportDate->format('d/m/Y') }}. {{ $status ? 'Status: '.$statusLabels[$status].'.' : 'Semua status.' }}</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <button type="button" data-print class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white hover:bg-brand-900">
                Cetak laporan
            </button>
            <a href="{{ route('admin.reports.index', $backQuery) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-stone-300 px-4 text-sm font-semibold text-stone-700 hover:bg-stone-100">
                Kembali ke laporan
            </a>
        </div>
    </div>

    <div class="print-sheet ledger-rule mx-auto max-w-6xl rounded-2xl border border-stone-200 bg-white p-5 sm:p-7" id="daily-report">
        <header class="border-b border-dashed border-stone-300 pb-4 text-center">
            <p class="text-lg font-bold text-stone-900">{{ $bankName }}</p>
            <h2 class="mt-1 text-base font-semibold text-stone-900">Laporan kas harian</h2>
            <p class="mt-1 text-sm text-stone-600">Tanggal kerja {{ $reportDate->format('d/m/Y') }}</p>
            <p class="text-sm text-stone-600">{{ $status ? 'Status: '.$statusLabels[$status] : 'Semua status' }}</p>
        </header>

        <dl class="my-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-lg border border-stone-200 px-3 py-2">
                <dt class="text-xs text-stone-600">Jumlah laporan</dt>
                <dd class="mt-1 font-semibold text-stone-900 tnum">{{ number_format($totals['count']) }}</dd>
            </div>
            <div class="rounded-lg border border-stone-200 px-3 py-2">
                <dt class="text-xs text-stone-600">Total setoran</dt>
                <dd class="mt-1 font-semibold text-stone-900 tnum">Rp {{ number_format($totals['deposit'], 0, ',', '.') }}</dd>
            </div>
            <div class="rounded-lg border border-stone-200 px-3 py-2">
                <dt class="text-xs text-stone-600">Kas diterima</dt>
                <dd class="mt-1 font-semibold text-stone-900 tnum">Rp {{ number_format($totals['cash_received'], 0, ',', '.') }}</dd>
            </div>
            <div class="rounded-lg border border-stone-200 px-3 py-2">
                <dt class="text-xs text-stone-600">Total penarikan</dt>
                <dd class="mt-1 font-semibold text-stone-900 tnum">Rp {{ number_format($totals['withdrawal'], 0, ',', '.') }}</dd>
            </div>
        </dl>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-xs sm:text-sm">
                <caption class="sr-only">Rincian laporan penutupan kas teller pada {{ $reportDate->format('d/m/Y') }}</caption>
                <thead class="border-y border-stone-300 bg-stone-100 text-left text-stone-700">
                    <tr>
                        <th scope="col" class="px-2 py-2">Laporan dan teller</th>
                        <th scope="col" class="px-2 py-2 text-right">Saldo awal</th>
                        <th scope="col" class="px-2 py-2 text-right">Setoran</th>
                        <th scope="col" class="px-2 py-2 text-right">Kas diterima</th>
                        <th scope="col" class="px-2 py-2 text-right">Penarikan</th>
                        <th scope="col" class="px-2 py-2 text-right">Saldo akhir</th>
                        <th scope="col" class="px-2 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($reports as $report)
                        <tr>
                            <th scope="row" class="px-2 py-2 text-left font-medium text-stone-900">
                                <span class="tnum">{{ $report->report_number }}</span>
                                <span class="mt-0.5 block font-normal text-stone-600">{{ $report->teller->full_name ?? '-' }}</span>
                            </th>
                            <td class="whitespace-nowrap px-2 py-2 text-right tnum">Rp {{ number_format($report->opening_balance, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-2 py-2 text-right tnum">Rp {{ number_format($report->total_deposit, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-2 py-2 text-right tnum">Rp {{ number_format($report->total_cash_received, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-2 py-2 text-right tnum">Rp {{ number_format($report->total_withdrawal, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-2 py-2 text-right font-semibold tnum">Rp {{ number_format($report->closing_balance_system, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-2 py-2">{{ $report->statusLabel() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-sm text-stone-600">Belum ada laporan pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-right text-xs text-stone-500">Dicetak {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection

@extends('layouts.app')

@php
    $isCredit = $transaction->isCreditFor($account->id);
    $notes = $transaction->displayNotes();
@endphp

@section('title', 'Detail Transaksi | Bank Mini')
@section('section', 'Piket Teller')

@section('content')
    <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Detail transaksi</h1>
            <p class="mt-1 text-sm text-stone-600">Bukti {{ $transaction->receipt_number }}</p>
        </div>
        <a href="{{ route('teller.passbook.show', $account) }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-brand-900 hover:underline">
            &larr; Kembali ke buku tabungan
        </a>
    </div>

    @if ($transaction->isReversed())
        <div role="status" class="mb-4 max-w-3xl rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            Transaksi ini dikoreksi pada {{ $transaction->reversed_at?->format('d/m/Y H:i') }} oleh {{ $transaction->reversedBy?->full_name ?? 'Administrator' }}.
            Alasan: {{ $transaction->reversal_reason ?: 'Tidak dicantumkan' }}
        </div>
    @endif

    <section aria-label="Rincian transaksi" class="max-w-3xl rounded-2xl border border-stone-200 border-t-[3px] border-t-brand-800 bg-white p-5 sm:p-6">
        <dl class="grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-stone-600">Tanggal dan waktu</dt>
                <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $transaction->transaction_at?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-stone-600">Jenis</dt>
                <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $transaction->directionLabelFor($account->id) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-stone-600">Nominal</dt>
                <dd class="mt-1 font-mono text-base font-bold {{ $isCredit ? 'text-olive-700' : 'text-red-800' }}">
                    {{ $isCredit ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-stone-600">Status</dt>
                <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $transaction->statusLabel() }}</dd>
            </div>

            @if ($transaction->isTransferMovement())
                <div>
                    <dt class="text-xs font-medium text-stone-600">Rekening pengirim</dt>
                    <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $transaction->account->saver?->full_name ?? 'Penabung' }}</dd>
                    <dd class="font-mono text-xs text-stone-700">{{ $transaction->account->account_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-stone-600">Rekening penerima</dt>
                    <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $transaction->recipientAccount?->saver?->full_name ?? 'Penabung' }}</dd>
                    <dd class="font-mono text-xs text-stone-700">{{ $transaction->recipientAccount?->account_number ?? 'Rekening tidak tersedia' }}</dd>
                </div>
            @else
                <div>
                    <dt class="text-xs font-medium text-stone-600">Rekening</dt>
                    <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $transaction->account->saver?->full_name ?? 'Penabung' }}</dd>
                    <dd class="font-mono text-xs text-stone-700">{{ $transaction->account->account_number }}</dd>
                </div>
            @endif

            <div>
                <dt class="text-xs font-medium text-stone-600">Nomor struk</dt>
                <dd class="mt-1 font-mono text-sm text-stone-900">{{ $transaction->receipt_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-stone-600">Referensi jurnal</dt>
                <dd class="mt-1 font-mono text-sm text-stone-900">{{ $transaction->journalEntries->first()?->journal_number ?? 'Belum tersedia' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-stone-600">Teller</dt>
                <dd class="mt-1 text-sm text-stone-900">{{ $transaction->teller?->full_name ?? 'Tidak tersedia' }}</dd>
            </div>
            @if ($transaction->slip_number)
                <div>
                    <dt class="text-xs font-medium text-stone-600">Nomor slip</dt>
                    <dd class="mt-1 font-mono text-sm text-stone-900">{{ $transaction->slip_number }}</dd>
                </div>
            @endif
            @if ($notes)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-stone-600">Keterangan</dt>
                    <dd class="mt-1 break-words whitespace-pre-line text-sm text-stone-900">{{ $notes }}</dd>
                </div>
            @endif
            @if ($transaction->reversalOf)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-stone-600">Koreksi dari</dt>
                    <dd class="mt-1 font-mono text-sm text-stone-900">{{ $transaction->reversalOf->receipt_number }}</dd>
                </div>
            @endif
        </dl>
    </section>
@endsection

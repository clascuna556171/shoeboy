@extends('layouts.app')

@section('title', 'Financial & Profit Reports')

@php
    $net = $metrics['net_operating_balance'];
    $netZero = abs($net) < 0.005;
    $netPositive = $net > 0;
    $netColor = $netZero
        ? 'text-neutral-900 dark:text-white'
        : ($netPositive ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300');
    $netColorSoft = $netZero
        ? 'text-neutral-900 dark:text-white'
        : ($netPositive ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400');
    $netCardClass = $netZero
        ? 'bg-white dark:bg-[#1C1C1E] border-neutral-200 dark:border-neutral-800'
        : ($netPositive
            ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border-emerald-200/70 dark:border-emerald-900/50'
            : 'bg-amber-50/60 dark:bg-amber-950/20 border-amber-200/70 dark:border-amber-900/50');
@endphp

@section('content')
<div class="space-y-6" x-data="{
        reportTab: @js(request('reportTab', 'batches')),
        sort: @js($sort),
        dir: @js($direction),
        setReportTab(key) {
            this.reportTab = key;
            const u = new URL(location.href);
            u.searchParams.set('reportTab', key);
            history.replaceState(null, '', u);
        },
        sortUrl(column) {
            const u = new URL(location.href);
            u.searchParams.set('reportTab', this.reportTab);
            const nextDir = (this.sort === column && this.dir === 'asc') ? 'desc' : 'asc';
            u.searchParams.set('sort', column);
            u.searchParams.set('direction', nextDir);
            return u.toString();
        }
     }">

    {{-- Page header --}}
    <div class="app-card p-5 lg:p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="min-w-0">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">Owner Access Only</div>
                <h1 class="text-xl md:text-2xl font-bold tracking-tight text-[#1D1D1F] dark:text-white mt-0.5">Consolidated Profit Report</h1>
                </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('backups.index') }}"
               class="px-4 py-2.5 rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-[#1C1C1E] hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-200 font-semibold text-sm shadow-sm flex items-center gap-2 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10a2 2 0 002 2h12a2 2 0 002-2V9a2 2 0 00-2-2h-5L9 5H6a2 2 0 00-2 2z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 12v4m-2-2h4"/></svg>
                <span>Backups</span>
            </a>

            <button type="button" @click="$store.exportModal.open = true"
                    data-tour="export"
                    class="px-5 py-2.5 rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-[#1C1C1E] hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-200 font-semibold text-sm shadow-sm flex items-center gap-2 transition-all shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Report</span>
            </button>
        </div>
    </div>

    {{-- Headline numbers: net balance is the takeaway, the rest support it --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="rounded-3xl p-5 border shadow-sm h-full {{ $netCardClass }}">
            <div class="h-full flex flex-col justify-center items-end text-right">
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Net Operating Balance</span>
                    <span class="badge badge-neutral shrink-0">{{ $range->isAll() ? 'All time' : $range->presetLabel() }}</span>
                </div>
                <div class="mt-2 text-3xl sm:text-4xl font-semibold tracking-tight tabular-nums whitespace-nowrap {{ $netColor }}">
                    {{ $net < 0 ? '−' : '' }}₱{{ number_format(abs($net), 2) }}
                </div>
                <p class="mt-2 text-xs text-neutral-500 dark:text-neutral-400">Gross profit minus store expenses{{ $range->isAll() ? '.' : ' for '.$range->rangeLabel().'.' }}</p>
            </div>
        </div>

        <div class="lg:col-span-2 app-card p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-neutral-900 dark:text-white">How the net balance is built</div>
                        <div class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">These totals feed every breakdown below.</div>
                    </div>
                    <span class="badge badge-neutral shrink-0">Totals</span>
                </div>

                {{-- Desktop: card equation --}}
                <div class="mt-4 hidden xl:flex flex-col items-stretch gap-2 xl:flex-row xl:items-center">
                    <div class="flex-1 min-w-0 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30 p-3">
                        <div class="text-xs font-medium uppercase tracking-wider text-neutral-500">Gross Sales</div>
                        <x-money :value="$metrics['total_revenue']" class="mt-1 block text-right font-mono text-lg font-bold text-[#1D1D1F] dark:text-white" />
                    </div>
                    <div class="self-center font-mono text-lg text-neutral-500 dark:text-neutral-400">−</div>
                    <div class="flex-1 min-w-0 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30 p-3">
                        <div class="text-xs font-medium uppercase tracking-wider text-neutral-500">Allocated COGS</div>
                        <x-money :value="$metrics['total_cogs']" class="mt-1 block text-right font-mono text-lg font-bold text-neutral-800 dark:text-neutral-200" />
                    </div>
                    <div class="self-center font-mono text-lg text-neutral-500 dark:text-neutral-400">=</div>
                    <div class="flex-1 min-w-0 rounded-xl border border-emerald-200/70 dark:border-emerald-900/50 bg-emerald-50/50 dark:bg-emerald-950/20 p-3">
                        <div class="text-xs font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Gross Profit</div>
                        <x-money :value="$metrics['gross_profit']" class="mt-1 block text-right font-mono text-lg font-bold text-emerald-700 dark:text-emerald-300" />
                    </div>
                    <div class="self-center font-mono text-lg text-neutral-500 dark:text-neutral-400">−</div>
                    <div class="flex-1 min-w-0 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30 p-3">
                        <div class="text-xs font-medium uppercase tracking-wider text-neutral-500">Store Expenses</div>
                        <x-money :value="$metrics['total_expenses']" class="mt-1 block text-right font-mono text-lg font-bold text-rose-600 dark:text-rose-400" />
                    </div>
                </div>

                {{-- Desktop: computed net balance --}}
                <div class="mt-4 hidden xl:flex items-center justify-end gap-2 border-t border-neutral-100 dark:border-neutral-800 pt-3">
                    <span class="font-mono text-lg text-neutral-500 dark:text-neutral-400">=</span>
                    <span class="text-xs font-medium uppercase tracking-wider text-neutral-500">Net Operating Balance</span>
                    <span class="font-mono text-lg font-bold tabular-nums {{ $netColorSoft }}">{{ $net < 0 ? '−' : '' }}₱{{ number_format(abs($net), 2) }}</span>
                </div>

                {{-- Mobile/tablet: aligned compact equation --}}
                <div class="mt-4 xl:hidden divide-y divide-neutral-100 dark:divide-neutral-800 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                    <div class="flex items-center gap-2.5 px-3 py-2.5">
                        <span class="w-4 shrink-0 text-center font-mono text-sm text-transparent">+</span>
                        <span class="flex-1 text-xs font-medium text-neutral-500">Gross Sales</span>
                        <x-money :value="$metrics['total_revenue']" class="font-mono text-sm font-bold text-[#1D1D1F] dark:text-white" />
                    </div>
                    <div class="flex items-center gap-2.5 px-3 py-2.5">
                        <span class="w-4 shrink-0 text-center font-mono text-sm text-neutral-400">−</span>
                        <span class="flex-1 text-xs font-medium text-neutral-500">Allocated COGS</span>
                        <x-money :value="$metrics['total_cogs']" class="font-mono text-sm font-bold text-neutral-800 dark:text-neutral-200" />
                    </div>
                    <div class="flex items-center gap-2.5 px-3 py-2.5 bg-emerald-50/40 dark:bg-emerald-950/10">
                        <span class="w-4 shrink-0 text-center font-mono text-sm text-emerald-600 dark:text-emerald-400">=</span>
                        <span class="flex-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">Gross Profit</span>
                        <x-money :value="$metrics['gross_profit']" class="font-mono text-sm font-bold text-emerald-700 dark:text-emerald-300" />
                    </div>
                    <div class="flex items-center gap-2.5 px-3 py-2.5">
                        <span class="w-4 shrink-0 text-center font-mono text-sm text-neutral-400">−</span>
                        <span class="flex-1 text-xs font-medium text-neutral-500">Store Expenses</span>
                        <x-money :value="$metrics['total_expenses']" class="font-mono text-sm font-bold text-rose-600 dark:text-rose-400" />
                    </div>
                    <div class="flex items-center gap-2.5 px-3 py-2.5 bg-neutral-50 dark:bg-neutral-800/40">
                        <span class="w-4 shrink-0 text-center font-mono text-sm {{ $netZero ? 'text-neutral-400' : ($netPositive ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400') }}">=</span>
                        <span class="flex-1 text-xs font-semibold uppercase tracking-wider text-neutral-500">Net Balance</span>
                        <span class="font-mono text-base font-bold tabular-nums {{ $netColorSoft }}">{{ $net < 0 ? '−' : '' }}₱{{ number_format(abs($net), 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Breakdown tabs --}}
    <div class="app-card" data-tour="list">
        <div class="p-4 border-b border-neutral-200 dark:border-neutral-800">
            <div class="mb-3">
                <div class="text-sm font-semibold text-neutral-900 dark:text-white">Breakdown</div>
                <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                    @if($range->isAll())
                        Each view below sums to the totals above.
                    @else
                        Totals and the session, sales, and expense ledgers follow {{ $range->presetLabel() }} ({{ $range->rangeLabel() }}). Batch and price-tier breakdowns stay lifetime.
                    @endif
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div data-tour="tabs" class="flex flex-nowrap items-center bg-neutral-100 dark:bg-neutral-800 p-1 rounded-xl text-xs overflow-x-auto max-w-full">
                @foreach(['batches' => 'By Batch Intake', 'sessions' => 'By Session / Date', 'tiers' => 'By Price Tier', 'sales' => 'Sales Ledger', 'expenses' => 'Expenses Ledger'] as $key => $label)
                    <button type="button"
                            @click="setReportTab('{{ $key }}')"
                            :class="reportTab === '{{ $key }}' ? 'bg-white dark:bg-[#2C2C2E] font-bold text-[#1D1D1F] dark:text-white shadow-sm' : 'text-neutral-500 dark:text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200'"
                            class="px-3 py-1.5 rounded-lg transition-all whitespace-nowrap">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <form method="GET" action="{{ route('reports.index') }}" class="flex w-full items-center gap-2 text-xs sm:w-auto">
                <input type="hidden" name="reportTab" :value="reportTab">
                <input type="date" name="start_date" value="{{ $startDate }}" autocomplete="off" class="app-input app-input-sm flex-1 min-w-0 sm:!w-auto">
                <span class="text-neutral-500 shrink-0 hidden sm:inline">to</span>
                <input type="date" name="end_date" value="{{ $endDate }}" autocomplete="off" class="app-input app-input-sm flex-1 min-w-0 sm:!w-auto">
                <button type="submit" class="app-btn app-btn-secondary app-btn-sm shrink-0">Filter</button>
                @if($startDate || $endDate)
                    <a href="{{ route('reports.index', ['reportTab' => request('reportTab', 'batches')]) }}" class="app-btn app-btn-secondary app-btn-sm shrink-0" title="Reset dates">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </a>
                @endif
            </form>
            </div>
        </div>

        {{-- By batch --}}
        <div x-show="reportTab === 'batches'">
            <div class="app-scroll-x">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-neutral-500 dark:text-neutral-400 uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-800">
                        <tr class="bg-neutral-50/60 dark:bg-neutral-800/30">
                            <x-report-sort-th column="batch_code" label="Batch" />
                            <x-report-sort-th column="supplier_name" label="Supplier" />
                            <th class="py-3 px-4 font-semibold text-right">Pairs (S/R/A)</th>
                            <x-report-sort-th column="total_cost" label="Batch Cost" align="right" />
                            <x-report-sort-th column="realized_revenue" label="Realized Sales" align="right" />
                            <x-report-sort-th column="order_profit_sum" label="Order Profit" align="right" />
                            <x-report-sort-th column="batch_expenses" label="Expenses" align="right" />
                            <x-report-sort-th column="net_proceeds" label="Net Proceeds" align="right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60">
                        @foreach($batchReports as $b)
                        <tr class="app-row hover:bg-neutral-50/70 dark:hover:bg-neutral-800/30">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]">
                                {{ $b['batch_code'] }}
                                <span class="block text-[10px] text-neutral-500">{{ $b['date_acquired'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-neutral-800 dark:text-neutral-200">{{ $b['supplier_name'] }}</td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums whitespace-nowrap">
                                <span class="text-neutral-900 dark:text-white font-bold">{{ $b['sold_pairs'] }}</span> /
                                <span class="text-amber-600">{{ $b['reserved_pairs'] }}</span> /
                                <span class="text-emerald-600">{{ $b['available_pairs'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-neutral-600 dark:text-neutral-400"><x-money :value="$b['total_cost']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="$b['realized_revenue']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold {{ $b['order_profit_sum'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                                <x-signed-money :value="$b['order_profit_sum']" />
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-rose-500"><x-money :value="$b['batch_expenses']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold {{ $b['net_proceeds'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-500' }}">
                                <x-signed-money :value="$b['net_proceeds']" />
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    @if(count($batchReports))
                    <tfoot class="border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30">
                        <tr>
                            <td colspan="3" class="py-3 px-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Totals</td>
                            <td class="py-3 px-4 text-right font-mono text-neutral-600 dark:text-neutral-400"><x-money :value="collect($batchReports)->sum('total_cost')" /></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="collect($batchReports)->sum('realized_revenue')" /></td>
                            @php($profitTotal = collect($batchReports)->sum('order_profit_sum'))
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $profitTotal >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}"><x-signed-money :value="$profitTotal" /></td>
                            <td class="py-3 px-4 text-right font-mono text-rose-500"><x-money :value="collect($batchReports)->sum('batch_expenses')" /></td>
                            @php($netTotal = collect($batchReports)->sum('net_proceeds'))
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $netTotal >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-500' }}"><x-signed-money :value="$netTotal" /></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- By session --}}
        <div x-show="reportTab === 'sessions'" x-cloak>
            <div class="app-scroll-x">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-neutral-500 dark:text-neutral-400 uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-800">
                        <tr class="bg-neutral-50/60 dark:bg-neutral-800/30">
                            <x-report-sort-th column="date" label="Date" />
                            <x-report-sort-th column="orders_count" label="Completed Orders" align="right" />
                            <x-report-sort-th column="gross_sales" label="Gross Sales" align="right" />
                            <x-report-sort-th column="net_profit" label="Realized Net Profit" align="right" />
                            <x-report-sort-th column="cash_collected" label="Cash Collected" align="right" />
                            <x-report-sort-th column="gcash_collected" label="GCash Verified" align="right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60">
                        @forelse($sessionReports as $s)
                        <tr class="app-row hover:bg-neutral-50/70 dark:hover:bg-neutral-800/30">
                            <td class="py-3.5 px-4 font-mono font-bold text-neutral-800 dark:text-neutral-200">{{ $s['date'] }}</td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums font-semibold">{{ $s['orders_count'] }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="$s['gross_sales']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold {{ $s['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                                <x-signed-money :value="$s['net_profit']" />
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-neutral-700 dark:text-neutral-300"><x-money :value="$s['cash_collected']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="$s['gcash_collected']" /></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6">
                                <div class="app-empty">
                                    <svg class="w-8 h-8 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span class="text-xs font-medium">No session transactions match the date range.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($sessionReports))
                    <tfoot class="border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30">
                        <tr>
                            <td class="py-3 px-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Totals</td>
                            <td class="py-3 px-4 text-right font-mono tabular-nums font-bold">{{ collect($sessionReports)->sum('orders_count') }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="collect($sessionReports)->sum('gross_sales')" /></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                <x-signed-money :value="collect($sessionReports)->sum('net_profit')" />
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-neutral-700 dark:text-neutral-300"><x-money :value="collect($sessionReports)->sum('cash_collected')" /></td>
                            <td class="py-3 px-4 text-right font-mono text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="collect($sessionReports)->sum('gcash_collected')" /></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- By tier --}}
        <div x-show="reportTab === 'tiers'" x-cloak>
            <div class="app-scroll-x">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-neutral-500 dark:text-neutral-400 uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-800">
                        <tr class="bg-neutral-50/60 dark:bg-neutral-800/30">
                            <x-report-sort-th column="tier" label="Price Tier" />
                            <x-report-sort-th column="sold_count" label="Units Sold / Total" align="right" />
                            <x-report-sort-th column="total_revenue" label="Gross Sales" align="right" />
                            <x-report-sort-th column="total_cogs" label="Allocated COGS" align="right" />
                            <x-report-sort-th column="net_profit" label="Net Profit" align="right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60">
                        @foreach($tierReports as $t)
                        <tr class="app-row hover:bg-neutral-50/70 dark:hover:bg-neutral-800/30">
                            <td class="py-3.5 px-4 font-semibold text-neutral-800 dark:text-neutral-200">{{ $t['tier'] }}</td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums whitespace-nowrap">{{ $t['sold_count'] }} / {{ $t['total_items'] }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="$t['total_revenue']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono text-neutral-500"><x-money :value="$t['total_cogs']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold {{ $t['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                                <x-signed-money :value="$t['net_profit']" />
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    @if(count($tierReports))
                    <tfoot class="border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30">
                        <tr>
                            <td colspan="2" class="py-3 px-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Totals</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-[#0071E3] dark:text-[#0A84FF]"><x-money :value="collect($tierReports)->sum('total_revenue')" /></td>
                            <td class="py-3 px-4 text-right font-mono text-neutral-500"><x-money :value="collect($tierReports)->sum('total_cogs')" /></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                <x-signed-money :value="collect($tierReports)->sum('net_profit')" />
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Sales ledger --}}
        @php($salesGross = collect($salesLedger)->sum('awarded_price'))
        @php($salesProfit = collect($salesLedger)->sum('unit_profit'))
        <div x-show="reportTab === 'sales'" x-cloak>
            <div class="app-scroll-x">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-neutral-500 dark:text-neutral-400 uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-800">
                        <tr class="bg-neutral-50/60 dark:bg-neutral-800/30">
                            <x-report-sort-th column="order_number" label="Order" />
                            <x-report-sort-th column="brand_model" label="Item" />
                            <th class="py-3 px-4 font-semibold">Channel</th>
                            <x-report-sort-th column="awarded_price" label="Price" align="right" />
                            <x-report-sort-th column="unit_profit" label="Profit" align="right" />
                            <x-report-sort-th column="customer" label="Customer" />
                            <x-report-sort-th column="payment_method" label="Settlement" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60">
                        @forelse($salesLedger as $s)
                        <tr class="app-row hover:bg-neutral-50/70 dark:hover:bg-neutral-800/30">
                            <td class="py-3.5 px-4">
                                <span class="block font-mono font-semibold text-[#0071E3] dark:text-[#0A84FF] whitespace-nowrap">{{ $s['order_number'] }}</span>
                                <span class="text-[11px] text-neutral-500 whitespace-nowrap">{{ $s['date'] }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs text-neutral-500 whitespace-nowrap">{{ $s['sku'] }}</span>
                                    <x-cell :value="$s['brand_model']" class="font-semibold text-neutral-800 dark:text-neutral-200" />
                                </div>
                                <span class="mt-0.5 block font-mono text-[11px] text-neutral-500">{{ $s['size'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap"><span class="badge {{ $s['channel'] === 'Live Stream' ? 'badge-live' : 'badge-pos' }}">{{ $s['channel'] }}</span></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold"><x-money :value="$s['awarded_price']" /></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold {{ $s['unit_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                                <x-signed-money :value="$s['unit_profit']" />
                            </td>
                            <td class="py-3.5 px-4">
                                <x-cell :value="$s['customer']" class="text-neutral-700 dark:text-neutral-300" />
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="badge {{ strtolower($s['payment_method']) === 'gcash' ? 'badge-gcash' : 'badge-cash' }}">{{ $s['payment_method'] }}</span>
                                    @if($s['payment_ref'])
                                        <x-cell :value="$s['payment_ref']" class="font-mono text-[11px] text-neutral-500 dark:text-neutral-400" />
                                    @endif
                                </div>
                                <x-cell :value="$s['staff']" muted class="mt-0.5 text-[11px]" />
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7">
                                <div class="app-empty">
                                    <svg class="w-8 h-8 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    <span class="text-xs font-medium">No individual sales match the date range.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($salesLedger))
                    <tfoot class="border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30">
                        <tr>
                            <td colspan="3" class="py-3 px-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Totals — {{ count($salesLedger) }} {{ count($salesLedger) === 1 ? 'pair' : 'pairs' }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold"><x-money :value="$salesGross" /></td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $salesProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}"><x-signed-money :value="$salesProfit" /></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Expenses ledger --}}
        @php($expenseTotal = collect($expenseLedger)->sum('amount'))
        <div x-show="reportTab === 'expenses'" x-cloak>
            <div class="app-scroll-x">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-neutral-500 dark:text-neutral-400 uppercase tracking-wider border-b border-neutral-200 dark:border-neutral-800">
                        <tr class="bg-neutral-50/60 dark:bg-neutral-800/30">
                            <x-report-sort-th column="date" label="Date" />
                            <x-report-sort-th column="category" label="Category" />
                            <x-report-sort-th column="description" label="Description" />
                            <x-report-sort-th column="reference_no" label="Reference No" />
                            <x-report-sort-th column="batch" label="Batch" />
                            <x-report-sort-th column="amount" label="Amount" align="right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60">
                        @forelse($expenseLedger as $e)
                        <tr class="app-row hover:bg-neutral-50/70 dark:hover:bg-neutral-800/30">
                            <td class="py-3.5 px-4 font-mono text-neutral-600 dark:text-neutral-400">{{ $e['date'] }}</td>
                            <td class="py-3.5 px-4"><span class="badge badge-neutral">{{ $e['category'] }}</span></td>
                            <td class="py-3.5 px-4 text-neutral-800 dark:text-neutral-200">{{ $e['description'] }}</td>
                            <td class="py-3.5 px-4 font-mono text-neutral-500">{{ $e['reference_no'] ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-mono text-neutral-600 dark:text-neutral-400">{{ $e['batch'] }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-rose-500"><x-money :value="$e['amount']" /></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6">
                                <div class="app-empty">
                                    <svg class="w-8 h-8 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 9V7a4 4 0 00-8 0v2M5 9h14l1 12H4L5 9z"/></svg>
                                    <span class="text-xs font-medium">No individual expenses match the date range.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($expenseLedger))
                    <tfoot class="border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50/60 dark:bg-neutral-800/30">
                        <tr>
                            <td colspan="5" class="py-3 px-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-500">Total — {{ count($expenseLedger) }} {{ count($expenseLedger) === 1 ? 'entry' : 'entries' }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-500"><x-money :value="$expenseTotal" /></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    {{-- Export modal (shared component) --}}
    <x-export-report-modal />

</div>
@endsection
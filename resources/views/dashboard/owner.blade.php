@extends('layouts.app')

@section('title', 'Owner Executive Center')

@section('content')

@php
    $net = $metrics['net_operating_balance'];
    $netZero = abs($net) < 0.005;
    $netPositive = $net > 0;
    $netState = $netZero ? 'neutral' : ($netPositive ? 'positive' : 'negative');
    $netColor = $netZero
        ? 'text-neutral-900 dark:text-white'
        : ($netPositive
            ? 'text-emerald-600 dark:text-emerald-400'
            : 'text-amber-600 dark:text-amber-400');
    $heroBorderClass = $netZero
        ? 'border-neutral-200 dark:border-neutral-800'
        : ($netPositive
            ? 'border-emerald-200/70 dark:border-emerald-900/50'
            : 'border-amber-200/70 dark:border-amber-900/50');
    $heroPanelClass = $netZero
        ? 'bg-neutral-50 dark:bg-neutral-900/40 border-neutral-100 dark:border-neutral-800'
        : ($netPositive
            ? 'bg-emerald-50/70 dark:bg-emerald-950/20 border-emerald-100/80 dark:border-emerald-900/40'
            : 'bg-amber-50/70 dark:bg-amber-950/20 border-amber-100/80 dark:border-amber-900/40');
    $heroMotifClass = $netZero
        ? 'text-neutral-500/10 dark:text-neutral-300/10'
        : ($netPositive
            ? 'text-emerald-600/10 dark:text-emerald-300/10'
            : 'text-amber-600/10 dark:text-amber-300/10');
@endphp

<div class="space-y-8">

    {{-- ============================================================
         PAGE HEADER
    ============================================================= --}}
    <header class="app-card p-5 lg:p-6 space-y-4">

        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">

        <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                Owner Command Center
            </div>

            <h1 class="text-xl md:text-2xl font-bold tracking-tight text-[#1D1D1F] dark:text-white mt-0.5">
                Executive Overview
            </h1>
        </div>


        {{-- Header Actions --}}
        <div class="flex flex-wrap items-center gap-2 shrink-0">

            <a href="{{ route('reports.index') }}"
               title="Open financial and profitability reports"
               class="inline-flex items-center justify-center gap-2
                      min-h-10 px-4
                      rounded-xl
                      border border-neutral-200 dark:border-neutral-700
                      bg-white dark:bg-[#1C1C1E]
                      text-sm font-semibold
                      text-neutral-700 dark:text-neutral-200
                      hover:bg-neutral-50 dark:hover:bg-neutral-800
                      transition-colors
                      focus:outline-none
                      focus-visible:ring-2
                      focus-visible:ring-neutral-400/40
                      focus-visible:ring-offset-2
                      dark:focus-visible:ring-offset-[#1C1C1E]">

                <svg class="w-4 h-4"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2"/>
                </svg>

                Full Reports
            </a>


            <button type="button"
               @click="$store.exportModal.open = true"
               title="Customize and download a financial report"
               class="inline-flex items-center justify-center gap-2
                      min-h-10 px-4
                      rounded-xl
                      border border-neutral-200 dark:border-neutral-700
                      bg-white dark:bg-[#1C1C1E]
                      text-sm font-semibold
                      text-neutral-700 dark:text-neutral-200
                      hover:bg-neutral-50 dark:hover:bg-neutral-800
                      transition-colors
                      focus:outline-none
                      focus-visible:ring-2
                      focus-visible:ring-neutral-400/40
                      focus-visible:ring-offset-2
                      dark:focus-visible:ring-offset-[#1C1C1E]">

                <svg class="w-4 h-4 text-neutral-500 dark:text-neutral-400"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>

                Export Report
            </button>


            <a href="{{ route('staff.index') }}"
               title="Manage staff accounts and access"
               class="inline-flex items-center justify-center gap-2
                      min-h-10 px-4
                      rounded-xl
                      border border-neutral-200 dark:border-neutral-700
                      bg-white dark:bg-[#1C1C1E]
                      text-sm font-semibold
                      text-neutral-700 dark:text-neutral-200
                      hover:bg-neutral-50 dark:hover:bg-neutral-800
                      transition-colors
                      focus:outline-none
                      focus-visible:ring-2
                      focus-visible:ring-neutral-400/40
                      focus-visible:ring-offset-2
                      dark:focus-visible:ring-offset-[#1C1C1E]">

                <svg class="w-4 h-4 text-neutral-500 dark:text-neutral-400"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M17 20h5v-1a6 6 0 00-9-5.197M9 20H3v-1a6 6 0 0112 0v1m-3-9a4 4 0 100-8 4 4 0 000 8zm6 0a4 4 0 100-8 4 4 0 000 8z"/>
                </svg>

                Manage Staff
            </a>

        </div>{{-- /header actions --}}

        </div>{{-- /header top row --}}

        {{-- Date range (owner reporting period) --}}
        <div class="pt-4 border-t border-neutral-100 dark:border-neutral-800
                    flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

            <form method="GET" action="{{ route('dashboard') }}"
                  x-data="{ preset: @js($range->preset) }"
                  class="flex flex-wrap items-center gap-2">

                <label for="owner-period"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Period
                </label>

                <select id="owner-period" name="preset" x-model="preset"
                        @change="if (preset !== 'custom') $el.form.requestSubmit()"
                        class="app-select app-input-sm !w-auto font-semibold">
                    @foreach(\App\Support\DateRange::groupedPresets() as $groupLabel => $presets)
                        <optgroup label="{{ $groupLabel }}">
                            @foreach($presets as $key => $label)
                                <option value="{{ $key }}" @selected($range->preset === $key)>{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>

                @if($range->isBrowse())
                    <div class="inline-flex items-center gap-1">
                        <a href="{{ route('dashboard', ['preset' => $range->preset, 'anchor' => $range->previousBrowseAnchor()]) }}"
                           aria-label="Previous period"
                           title="Previous period"
                           class="app-btn app-btn-secondary app-btn-sm !px-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </a>

                        <span class="min-w-[8.5rem] px-2 text-center text-sm font-semibold text-neutral-900 dark:text-white whitespace-nowrap">
                            {{ $range->periodLabel() }}
                        </span>

                        @if($range->nextBrowseAnchor())
                            <a href="{{ route('dashboard', ['preset' => $range->preset, 'anchor' => $range->nextBrowseAnchor()]) }}"
                               aria-label="Next period"
                               title="Next period"
                               class="app-btn app-btn-secondary app-btn-sm !px-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        @else
                            <span aria-disabled="true"
                                  aria-label="Next period (at current period)"
                                  class="app-btn app-btn-secondary app-btn-sm !px-2 opacity-40 cursor-not-allowed">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                        @endif
                    </div>
                @endif

                <div x-show="preset === 'custom'" x-cloak class="flex flex-wrap items-center gap-2">
                    <input type="date" name="start_date"
                           value="{{ $range->startDate() }}"
                           :disabled="preset !== 'custom'"
                           aria-label="Start date"
                           autocomplete="off"
                           class="app-input app-input-sm !w-auto">

                    <span class="text-xs text-neutral-500">to</span>

                    <input type="date" name="end_date"
                           value="{{ $range->endDate() }}"
                           :disabled="preset !== 'custom'"
                           aria-label="End date"
                           autocomplete="off"
                           class="app-input app-input-sm !w-auto">

                    <button type="submit" class="app-btn app-btn-primary app-btn-sm">Apply</button>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                <span>
                    Showing
                    <strong class="font-semibold text-neutral-700 dark:text-neutral-200">{{ $range->presetLabel() }}</strong>
                    <span class="text-neutral-400 dark:text-neutral-600">·</span>
                    <span class="font-mono">{{ $range->rangeLabel() }}</span>
                </span>

                @if(! $range->isAll())
                    <a href="{{ route('dashboard') }}"
                       class="font-semibold text-[#0071E3] dark:text-[#0A84FF] hover:underline">
                        Reset
                    </a>
                @endif
            </div>

        </div>

    </header>


    {{-- ============================================================
         FINANCIAL OVERVIEW
    ============================================================= --}}
    <section aria-labelledby="financial-overview" data-tour="financial">

        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <h2 id="financial-overview"
                class="text-base font-semibold text-neutral-900 dark:text-white">
                Financial position
            </h2>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                {{ $range->isAll() ? 'All time' : $range->presetLabel().' · '.$range->rangeLabel() }}
            </p>
        </div>


        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">


            {{-- PRIMARY FINANCIAL CARD --}}
            <div class="xl:col-span-7
                        rounded-2xl
                        border {{ $heroBorderClass }}
                        bg-white dark:bg-[#1C1C1E]
                        shadow-sm
                        overflow-hidden
                        flex flex-col h-full">

                <div class="p-6 sm:p-7">

                    <div class="w-full grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_auto]
                                items-start gap-5">

                        <div class="min-w-0">
                            <p class="text-sm font-medium
                                      text-neutral-500 dark:text-neutral-400">
                                Net Store Balance
                            </p>

                            <p class="mt-2 max-w-sm
                                      text-sm leading-6
                                      text-neutral-600 dark:text-neutral-400">
                                What the shop keeps after paying for shoes and shop costs.
                                @if($netState === 'negative')
                                    Negative just means cash is tied up in unsold stock — not that sales lost money.
                                @endif
                            </p>
                        </div>

                        <div class="text-right">
                            <x-status-badge kind="balance" :dot="true"
                                            :value="$netState"
                                            class="shrink-0" />

                            <div class="mt-3
                                        text-3xl sm:text-4xl xl:text-5xl
                                        font-semibold tracking-tight
                                        tabular-nums whitespace-nowrap
                                        {{ $netColor }}">

                                {{ $net < 0 ? '−' : '' }}₱{{ number_format(abs($net), 2) }}

                            </div>
                        </div>

                    </div>

                </div>

                {{-- Decorative footer: purely visual, never carries data --}}
                <div class="relative flex-1 min-h-[56px] sm:min-h-[84px]
                            border-t overflow-hidden {{ $heroPanelClass }}"
                     aria-hidden="true">

                    <div class="absolute inset-0 {{ $heroMotifClass }}
                                bg-[radial-gradient(circle,currentColor_1.25px,transparent_1.25px)]
                                [background-size:18px_18px]"></div>

                    <svg class="absolute right-0 -bottom-6 h-[110px] w-auto
                                sm:-right-4 sm:-bottom-8 sm:h-[140%]
                                {{ $heroMotifClass }}"
                         viewBox="0 0 220 220" fill="none" aria-hidden="true" focusable="false">
                        <circle cx="110" cy="110" r="82" stroke="currentColor" stroke-width="2"/>
                        <circle cx="110" cy="110" r="64" stroke="currentColor" stroke-width="1.5" stroke-dasharray="4 6"/>
                        <text x="110" y="110" text-anchor="middle" dominant-baseline="central"
                              font-size="74" font-weight="700" fill="currentColor"
                              font-family="Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif">₱</text>
                    </svg>

                </div>

            </div>


            {{-- MONEY FLOW --}}
            <div class="xl:col-span-5
                        rounded-2xl
                        border border-neutral-200 dark:border-neutral-800
                        bg-white dark:bg-[#1C1C1E]
                        shadow-sm">

                <div class="p-6">

                    <div>
                        <h3 class="text-base font-semibold
                                   text-neutral-900 dark:text-white">
                            How the money moved
                        </h3>

                        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                            From collected sales to the net balance for the selected period.
                        </p>
                    </div>


                    <div class="mt-6 space-y-4">

                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm text-neutral-600 dark:text-neutral-400">
                                Sales collected
                            </span>

                            <span class="font-mono text-sm font-semibold
                                         text-neutral-900 dark:text-white">
                                <x-money :value="$metrics['total_revenue']" />
                            </span>
                        </div>


                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm text-neutral-600 dark:text-neutral-400">
                                Cost of shoes sold
                            </span>

                            <span class="font-mono tabular-nums text-sm
                                         text-neutral-500 dark:text-neutral-400">
                                −₱{{ number_format($metrics['total_cogs'], 2) }}
                            </span>
                        </div>


                        <div class="flex items-center justify-between gap-4
                                    pt-4
                                    border-t border-neutral-100 dark:border-neutral-800">

                            <span class="text-sm font-semibold
                                         text-neutral-800 dark:text-neutral-200">
                                Profit on sales
                            </span>

                            <span class="font-mono text-sm font-bold
                                         text-emerald-600 dark:text-emerald-400">
                                <x-money :value="$metrics['gross_profit']" />
                            </span>

                        </div>


                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm text-neutral-600 dark:text-neutral-400">
                                Shop expenses
                            </span>

                            <span class="font-mono tabular-nums text-sm
                                         text-neutral-500 dark:text-neutral-400">
                                −₱{{ number_format($metrics['total_expenses'], 2) }}
                            </span>
                        </div>


                        <div class="flex items-center justify-between gap-4
                                    pt-4
                                    border-t border-neutral-200 dark:border-neutral-700">

                            <span class="text-sm font-bold
                                         text-neutral-900 dark:text-white">
                                Net balance
                            </span>

                            <span class="font-mono text-base font-bold tabular-nums {{ $netColor }}">

                                {{ $net < 0 ? '−' : '' }}₱{{ number_format(abs($net), 2) }}

                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    {{-- ============================================================
         OPERATIONAL SNAPSHOT
    ============================================================= --}}
    <section aria-labelledby="operational-snapshot" data-tour="kpis">

        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">

            <h2 id="operational-snapshot"
                class="text-base font-semibold text-neutral-900 dark:text-white">
                Operational snapshot
            </h2>

            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Cash and GCash follow the selected period; reservations and stock are as of today.
            </p>

        </div>


        <div class="rounded-2xl
                    border border-neutral-200 dark:border-neutral-800
                    bg-white dark:bg-[#1C1C1E]
                    shadow-sm overflow-hidden">

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">


                {{-- CASH --}}
                <div class="p-5 border-b sm:border-r xl:border-b-0
                            border-neutral-100 dark:border-neutral-800">

                    <div class="flex items-center gap-2
                                text-neutral-500 dark:text-neutral-500">

                        <svg class="w-4 h-4"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>

                        <p class="text-[11px] font-semibold uppercase tracking-wider">
                            Cash in Drawer
                        </p>

                    </div>

                    <p class="mt-3 text-xl font-bold font-mono tabular-nums text-right
                              text-neutral-950 dark:text-white">
                        <x-money :value="$metrics['cash_total']" />
                    </p>

                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-500">
                        {{ $range->isAll() ? 'Physical cash collected' : 'Physical cash collected in period' }}
                    </p>

                </div>


                {{-- GCASH --}}
                <div class="p-5 border-b xl:border-b-0 xl:border-r
                            border-neutral-100 dark:border-neutral-800">

                    <div class="flex items-center gap-2
                                text-neutral-500 dark:text-neutral-500">

                        <svg class="w-4 h-4 text-[#0071E3] dark:text-[#0A84FF]"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>

                        <p class="text-[11px] font-semibold uppercase tracking-wider">
                            GCash Settled
                        </p>

                    </div>

                    <p class="mt-3 text-xl font-bold font-mono tabular-nums text-right
                              text-neutral-950 dark:text-white">
                        <x-money :value="$metrics['gcash_total']" />
                    </p>

                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-500">
                        {{ $range->isAll() ? 'Verified digital payments' : 'Verified digital payments in period' }}
                    </p>

                </div>


                {{-- RESERVATIONS --}}
                <a href="{{ route('orders.index') }}"
                   class="block p-5 border-b sm:border-b-0 sm:border-r
                          border-neutral-100 dark:border-neutral-800
                          hover:bg-neutral-50 dark:hover:bg-neutral-800/40
                          transition-colors">

                    <div class="flex items-center gap-2
                                text-neutral-500 dark:text-neutral-500">

                        <svg class="w-4 h-4 text-amber-500 dark:text-amber-400"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>

                        <p class="text-[11px] font-semibold uppercase tracking-wider">
                            Active Reservations
                        </p>

                    </div>

                    <p class="mt-3 text-xl font-bold font-mono tabular-nums text-right
                              text-neutral-950 dark:text-white">

                        {{ $metrics['reserved_inventory'] }}

                        <span class="text-sm font-semibold
                                     text-neutral-500 dark:text-neutral-400">
                            pairs
                        </span>

                    </p>

                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-500">
                        Awaiting payment · as of today
                    </p>

                </a>


                {{-- INVENTORY --}}
                <a href="{{ route('items.index') }}"
                   class="block p-5
                          border-neutral-100 dark:border-neutral-800
                          hover:bg-neutral-50 dark:hover:bg-neutral-800/40
                          transition-colors">

                    <div class="flex items-center gap-2
                                text-neutral-500 dark:text-neutral-500">

                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>

                        <p class="text-[11px] font-semibold uppercase tracking-wider">
                            Available Floor Stock
                        </p>

                    </div>

                    <p class="mt-3 text-xl font-bold font-mono tabular-nums text-right
                              text-neutral-950 dark:text-white">

                        {{ $metrics['available_inventory'] }}

                        <span class="text-sm font-semibold
                                     text-neutral-500 dark:text-neutral-400">
                            / {{ $metrics['total_inventory'] }} pairs
                        </span>

                    </p>

                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-500">
                        Ready to sell · as of today
                    </p>

                </a>

            </div>

        </div>

    </section>


    {{-- ============================================================
         BATCH PROFITABILITY
    ============================================================= --}}
    <section class="rounded-2xl
                    border border-neutral-200 dark:border-neutral-800
                    bg-white dark:bg-[#1C1C1E]
                    shadow-sm overflow-hidden" data-tour="profit">

        <div class="px-6 py-5
                    flex flex-col lg:flex-row
                    lg:items-center lg:justify-between
                    gap-4
                    border-b border-neutral-200 dark:border-neutral-800">

            <div>

                <h2 class="text-base font-semibold
                           text-neutral-900 dark:text-white">
                    Batch profitability
                </h2>

                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Top 5 batches by profit — lifetime figures, not affected by the date filter. The full list lives under Batches.
                </p>

            </div>


            <a href="{{ route('batches.index') }}"
               class="inline-flex items-center gap-1.5
                      text-sm font-semibold
                      text-[#0071E3] dark:text-[#0A84FF]
                      hover:underline">

                View all batches

                <svg class="w-4 h-4"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M9 5l7 7-7 7"/>
                </svg>

            </a>

        </div>

        @php
            $totalSales = collect($batchSummaries)->sum('realized_revenue');
            $totalProfit = collect($batchSummaries)->sum('order_profit_sum');
            $topBatches = collect($batchSummaries)->sortByDesc('order_profit_sum')->take(5)->values();
        @endphp

        {{-- Mobile totals (the table carries its own tfoot) --}}
        <div class="md:hidden flex flex-wrap items-center justify-between gap-3 px-5 lg:px-6 pb-2 text-xs">
                <span class="font-semibold uppercase tracking-wider text-neutral-500">All batches</span>
            <span class="flex items-center gap-4">
                <span class="text-neutral-500">Sales <strong class="font-mono text-neutral-900 dark:text-white"><x-money :value="$totalSales" /></strong></span>
                <span class="text-neutral-500">Profit <strong class="font-mono"><x-signed-money :value="$totalProfit" class="{{ $totalProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}" /></strong></span>
            </span>
        </div>

        {{-- Cards (phones) --}}
        <div class="app-list-cards p-5 lg:p-6 pt-0">
            @foreach($topBatches as $batch)
            <div class="app-card app-list-card app-card-hover flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('batches.show', $batch['batch_id']) }}" class="font-mono font-bold text-[#0071E3] dark:text-[#0A84FF] hover:underline">{{ $batch['batch_code'] }}</a>
                        <div class="mt-0.5 text-[11px] text-neutral-500">{{ $batch['date_acquired'] }} · {{ $batch['total_sacks'] }} sack(s)</div>
                    </div>
                    <div class="text-right shrink-0">
                        <x-signed-money :value="$batch['order_profit_sum']" class="font-mono font-bold {{ $batch['order_profit_sum'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}" />
                    </div>
                </div>
                <x-cell :value="$batch['supplier_name']" class="text-sm text-neutral-700 dark:text-neutral-300" />
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="badge badge-sold">{{ $batch['sold_pairs'] }} sold</span>
                    <span class="badge badge-reserved">{{ $batch['reserved_pairs'] }} reserved</span>
                    <span class="badge badge-available">{{ $batch['available_pairs'] }} available</span>
                </div>
                <div class="app-list-card-extra flex items-center justify-between text-sm"><span class="text-neutral-500">Sales</span><span class="font-mono font-semibold text-neutral-900 dark:text-white"><x-money :value="$batch['realized_revenue']" /></span></div>
                <div class="flex items-center justify-between text-sm"><span class="text-neutral-500">Batch outlay</span><span class="font-mono text-neutral-500"><x-money :value="$batch['total_cost']" /></span></div>
            </div>
            @endforeach
        </div>

        <div class="app-list-table"><div class="app-scroll-x">

            <table class="w-full min-w-[950px] text-left">

                <thead class="bg-neutral-50 dark:bg-neutral-900/50">

                    <tr class="border-b border-neutral-200 dark:border-neutral-800">

                        <th class="px-5 py-3.5
                                   text-xs font-semibold
                                   text-neutral-500 dark:text-neutral-400">
                            Batch
                        </th>

                        <th class="px-5 py-3.5
                                   text-xs font-semibold
                                   text-neutral-500 dark:text-neutral-400">
                            Supplier
                        </th>

                        <th class="px-5 py-3.5 text-right
                                   text-xs font-semibold
                                   text-neutral-500 dark:text-neutral-400">
                            Pairs
                        </th>

                        <th class="px-5 py-3.5 text-right
                                   text-xs font-semibold
                                   text-neutral-500 dark:text-neutral-400">
                            Batch Outlay
                        </th>

                        <th class="px-5 py-3.5 text-right
                                   text-xs font-semibold
                                   text-neutral-500 dark:text-neutral-400">
                            Sales
                        </th>

                        <th class="px-5 py-3.5 text-right
                                   text-xs font-semibold
                                   text-neutral-500 dark:text-neutral-400">
                            Order Profit
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">

                    @foreach($topBatches as $batch)

                    <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/30
                               transition-colors">

                        {{-- Batch --}}
                        <td class="px-5 py-4">

                            <a href="{{ route('batches.show', $batch['batch_id']) }}"
                               class="font-mono text-sm font-semibold
                                      text-[#0071E3] dark:text-[#0A84FF]
                                      hover:underline">

                                {{ $batch['batch_code'] }}

                            </a>

                            <span class="block mt-1 text-xs
                                         text-neutral-500 dark:text-neutral-500">
                                {{ $batch['date_acquired'] }}
                            </span>

                        </td>


                        {{-- Supplier --}}
                        <td class="px-5 py-4">

                            <span class="text-sm font-medium
                                         text-neutral-800 dark:text-neutral-200">
                                {{ $batch['supplier_name'] }}
                            </span>

                            <span class="block mt-1 text-xs
                                         text-neutral-500 dark:text-neutral-500">
                                {{ $batch['total_sacks'] }} sack(s)
                            </span>

                        </td>


                        {{-- Pairs --}}
                        <td class="px-5 py-4 text-right">

                            <div class="inline-flex items-center gap-2
                                        text-xs font-mono whitespace-nowrap">

                                <span class="font-semibold text-neutral-800 dark:text-neutral-200">
                                    {{ $batch['sold_pairs'] }} sold
                                </span>

                                <span class="text-neutral-300 dark:text-neutral-700">•</span>

                                <span class="text-amber-600 dark:text-amber-400">
                                    {{ $batch['reserved_pairs'] }} reserved
                                </span>

                                <span class="text-neutral-300 dark:text-neutral-700">•</span>

                                <span class="font-semibold text-emerald-600 dark:text-emerald-400">
                                    {{ $batch['available_pairs'] }} available
                                </span>

                            </div>

                        </td>


                        {{-- Cost --}}
                        <td class="px-5 py-4 text-right
                                   font-mono text-sm
                                   text-neutral-500 dark:text-neutral-500">

                            <x-money :value="$batch['total_cost']" />

                        </td>


                        {{-- Revenue --}}
                        <td class="px-5 py-4 text-right">

                            <span class="font-mono text-sm font-semibold
                                         text-neutral-900 dark:text-white">

                                <x-money :value="$batch['realized_revenue']" />

                            </span>

                        </td>


                        {{-- Profit --}}
                        <td class="px-5 py-4 text-right">

                            <x-signed-money :value="$batch['order_profit_sum']"
                                            class="font-mono text-base font-bold {{ $batch['order_profit_sum'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}" />

                        </td>

                    </tr>

                    @endforeach

                </tbody>


                <tfoot class="border-t border-neutral-200 dark:border-neutral-800
                              bg-neutral-50 dark:bg-neutral-900/50">

                    <tr>

                        <td colspan="4"
                            class="px-5 py-4 text-right
                                   text-[11px] font-semibold uppercase tracking-wide
                                   text-neutral-500">
                            All batches
                        </td>

                        <td class="px-5 py-4 text-right
                                   font-mono text-sm font-bold
                                   text-neutral-900 dark:text-white">
                            <x-money :value="$totalSales" />
                        </td>

                        <td class="px-5 py-4 text-right">
                            <x-signed-money :value="$totalProfit"
                                            class="font-mono text-base font-bold {{ $totalProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}" />
                        </td>

                    </tr>

                </tfoot>

            </table>

        </div></div>

    </section>


    {{-- ============================================================
         ACTIVITY
    ============================================================= --}}
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">


        {{-- RECENT SALES --}}
        <div data-tour="sales" class="rounded-2xl
                    border border-neutral-200 dark:border-neutral-800
                    bg-white dark:bg-[#1C1C1E]
                    shadow-sm overflow-hidden">

            <div class="px-6 py-5
                        flex items-center justify-between
                        border-b border-neutral-200 dark:border-neutral-800">

                <div>

                    <h2 class="text-base font-semibold
                               text-neutral-900 dark:text-white">
                        Recent settled sales
                    </h2>

                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                        {{ $range->isAll() ? 'Latest completed transactions.' : 'Latest completed transactions in the selected period.' }}
                    </p>

                </div>


                <a href="{{ route('orders.index') }}"
                   class="text-sm font-semibold
                          text-[#0071E3] dark:text-[#0A84FF]
                          hover:underline">

                    All orders

                </a>

            </div>


            <div class="p-5 grid grid-cols-1 gap-3">

                @forelse($recentTransactions as $tx)

                @php($isGcash = $tx->payment?->method === 'gcash')

                <div data-panel-url="{{ route('panels.show', ['type' => 'order', 'id' => $tx->id]) }}"
                     role="button"
                     tabindex="0"
                     class="group cursor-pointer rounded-xl
                            border border-neutral-200 dark:border-neutral-800
                            p-3
                            hover:border-neutral-300 dark:hover:border-neutral-700
                            hover:bg-neutral-50 dark:hover:bg-neutral-800/40
                            hover:shadow-sm
                            transition-all duration-150
                            focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0071E3]/40">

                    <div class="flex items-start gap-3">

                        {{-- Payment anchor --}}
                        <span class="w-9 h-9 shrink-0
                                     flex items-center justify-center
                                     rounded-lg
                                     {{ $isGcash
                                         ? 'bg-blue-50 text-[#0071E3] dark:bg-blue-950/40 dark:text-[#0A84FF]'
                                         : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400' }}">

                            @if($isGcash)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            @endif

                        </span>


                        <div class="min-w-0 flex-1">

                            <div class="flex items-start justify-between gap-3">

                                <div class="min-w-0">

                                    @php($txFirst = $tx->items->first())
                                    <p class="truncate text-sm font-semibold
                                              text-neutral-900 dark:text-white">
                                        {{ $txFirst?->brand }} {{ $txFirst?->model }}
                                        @if($tx->items->count() > 1)
                                            <span class="ml-1 text-xs font-medium text-neutral-500">+{{ $tx->items->count() - 1 }}</span>
                                        @endif
                                    </p>

                                    <p class="mt-0.5 font-mono text-xs
                                              text-[#0071E3] dark:text-[#0A84FF] truncate">
                                        {{ $tx->order_number }}
                                    </p>

                                </div>


                                <div class="shrink-0 text-right">
                                    <p class="font-mono text-base font-bold
                                              text-neutral-950 dark:text-white">
                                        <x-money :value="$tx->awarded_price" />
                                    </p>
                                    <x-status-badge kind="payment" :value="$tx->payment?->method ?? 'cash'" class="mt-1" />
                                </div>

                            </div>


                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5
                                        text-[11px] text-neutral-500 dark:text-neutral-400">

                                <span class="truncate">{{ $tx->customer->display_handle }}</span>

                                <span class="text-neutral-300 dark:text-neutral-700">•</span>

                                <span>{{ $tx->staff->name }}</span>

                                <span class="text-neutral-300 dark:text-neutral-700">•</span>

                                <span>{{ $tx->date_awarded->diffForHumans() }}</span>

                            </div>

                        </div>

                    </div>

                </div>

                @empty

                <div class="py-12 text-center">

                    <div class="mx-auto w-10 h-10
                                flex items-center justify-center
                                rounded-full
                                bg-neutral-100 dark:bg-neutral-800
                                text-neutral-500">

                        <svg class="w-5 h-5"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M9 14l6-6m0 0H9m6 0v6M5 5h14v14H5z"/>
                        </svg>

                    </div>

                    <p class="mt-3 text-sm font-medium
                              text-neutral-600 dark:text-neutral-300">
                        No settled transactions yet.
                    </p>

                    <p class="mt-1 text-xs text-neutral-500">
                        Completed sales will appear here.
                    </p>

                </div>

                @endforelse

            </div>

        </div>


        {{-- NEEDS ATTENTION --}}
        <div class="rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-[#1C1C1E] shadow-sm overflow-hidden" data-tour="attention">

            <div class="px-6 py-5 border-b border-neutral-200 dark:border-neutral-800 flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-neutral-900 dark:text-white">Needs attention</h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Pending work across deliveries, reservations, and stock — as of today, not affected by the date filter.</p>
                </div>
            </div>

            <div class="p-5 divide-y divide-neutral-100 dark:divide-neutral-800">

                {{-- Pending deliveries --}}
                <div class="py-4 first:pt-0">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Pending deliveries</h3>
                        </div>
                        <a href="{{ route('deliveries.index', ['status' => 'pending']) }}" class="text-[11px] font-semibold text-[#0071E3] dark:text-[#0A84FF] hover:underline">{{ $pendingDeliveriesCount }} open →</a>
                    </div>
                    <div class="space-y-2">
                        @forelse($pendingDeliveries as $d)
                        @if($d->order)
                        <div data-panel-url="{{ route('panels.show', ['type' => 'order', 'id' => $d->order->id]) }}"
                             role="button" tabindex="0"
                             class="group cursor-pointer flex items-center justify-between gap-3 rounded-xl bg-white dark:bg-[#1C1C1E] border border-neutral-200/70 dark:border-neutral-800 px-3.5 py-2.5 hover:border-sky-300 dark:hover:border-sky-900/60 hover:shadow-sm transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400/40">
                            <div class="min-w-0">
                                <div class="font-mono text-xs font-bold text-[#1D1D1F] dark:text-white truncate">{{ $d->order->order_number }}</div>
                                <div class="text-[11px] text-neutral-500 truncate">{{ $d->order->customer?->display_handle }}</div>
                            </div>
                            <span class="badge {{ $d->method === 'jnt_delivery' ? 'badge-jnt' : 'badge-pickup' }} shrink-0">{{ $d->method === 'jnt_delivery' ? 'J&T' : 'Pickup' }}</span>
                        </div>
                        @endif
                        @empty
                            <p class="text-xs text-neutral-500 px-1">Nothing pending — all caught up.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Reservations expiring (live countdown) --}}
                <div class="py-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Reservations expiring</h3>
                        </div>
                        <a href="{{ route('orders.index', ['status' => 'reserved']) }}" class="text-[11px] font-semibold text-[#0071E3] dark:text-[#0A84FF] hover:underline">{{ $expiringReservationsCount }} active →</a>
                    </div>
                    <div class="space-y-2">
                        @forelse($expiringReservations as $r)
                        @php($rFirst = $r->items->first())
                        <div @if($r->expires_at && $r->date_awarded)
                                 x-data="reservationCountdown({
                                     expiresAt: @js($r->expires_at->toIso8601String()),
                                     startedAt: @js($r->date_awarded->toIso8601String()),
                                     orderId: {{ $r->id }},
                                     releaseUrl: @js(route('orders.release', $r->id)),
                                     sku: @js($rFirst?->sku)
                                 })"
                                 x-show="!expired" x-transition.opacity.duration.300ms
                             @endif
                             class="rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/40 p-3 space-y-2">
                            <div data-panel-url="{{ route('panels.show', ['type' => 'order', 'id' => $r->id]) }}"
                                 role="button" tabindex="0"
                                 class="group cursor-pointer flex items-center justify-between gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/40">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-xs font-bold text-[#0071E3] dark:text-[#0A84FF] whitespace-nowrap">{{ $rFirst?->sku }}</span>
                                        <span class="text-neutral-400">•</span>
                                        <span class="font-mono text-[11px] text-neutral-600 dark:text-neutral-300 truncate">{{ $r->order_number }}</span>
                                    </div>
                                    <div class="text-[11px] text-neutral-500 truncate mt-0.5">{{ $r->customer?->display_handle }}</div>
                                </div>
                                <span class="font-mono text-sm font-bold text-neutral-900 dark:text-white shrink-0">₱{{ number_format($r->awarded_price, 2) }}</span>
                            </div>
                            @if($r->expires_at)
                            <x-reservation-countdown-bar hint="Auto-releases" />
                            @endif
                        </div>
                        @empty
                            <p class="text-xs text-neutral-500 px-1">No active reservations.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Stock pipeline --}}
                <div class="pt-4">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Stock pipeline</h3>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <a href="{{ route('items.index', ['triage' => 'washing']) }}" class="block rounded-xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-[#1C1C1E] p-3 hover:shadow-sm hover:-translate-y-0.5 transition-all">
                            <div class="flex items-center gap-1.5 text-[11px] text-neutral-500">
                                <span class="w-1.5 h-1.5 shrink-0 rounded-full bg-sky-400"></span>
                                Washing
                            </div>
                            <div class="mt-1 text-right font-mono text-xl font-bold tabular-nums text-sky-600 dark:text-sky-400">{{ $washingCount }}</div>
                        </a>
                        <a href="{{ route('items.index', ['triage' => 'under_repair']) }}" class="block rounded-xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-[#1C1C1E] p-3 hover:shadow-sm hover:-translate-y-0.5 transition-all">
                            <div class="flex items-center gap-1.5 text-[11px] text-neutral-500">
                                <span class="w-1.5 h-1.5 shrink-0 rounded-full bg-rose-400"></span>
                                Under repair
                            </div>
                            <div class="mt-1 text-right font-mono text-xl font-bold tabular-nums text-rose-600 dark:text-rose-400">{{ $repairCount }}</div>
                        </a>
                        <a href="{{ route('items.index', ['triage' => 'available']) }}" class="block rounded-xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-[#1C1C1E] p-3 hover:shadow-sm hover:-translate-y-0.5 transition-all">
                            <div class="flex items-center gap-1.5 text-[11px] text-neutral-500">
                                <span class="w-1.5 h-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                                Ready
                            </div>
                            <div class="mt-1 text-right font-mono text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $readyStock }}</div>
                        </a>
                    </div>
                </div>

            </div>
        </div>

    </section>


    {{-- ============================================================
         SECURITY & AUDIT (collapsible)
    ============================================================= --}}
    <section class="rounded-2xl
                    border border-neutral-200 dark:border-neutral-800
                    bg-white dark:bg-[#1C1C1E]
                    shadow-sm overflow-hidden"
             data-tour="audit"
             x-data="{ open: false, selectedId: null }">

        <div class="w-full px-6 py-4 flex items-center justify-between gap-4 transition-colors hover:bg-neutral-50 dark:hover:bg-neutral-800/40">

            <button type="button"
                    @click="open = !open"
                    :aria-expanded="open"
                    class="flex items-center gap-3 min-w-0 text-left flex-1">

                <span class="w-9 h-9 shrink-0
                             flex items-center justify-center
                             rounded-xl
                             bg-neutral-100 dark:bg-neutral-800
                             text-neutral-500 dark:text-neutral-400">

                    <svg class="w-5 h-5"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M12 3l7 4v5c0 4.418-3.582 8-7 9-3.418-1-7-4.582-7-9V7l7-4z"/>
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M9 12l2 2 4-4"/>
                    </svg>

                </span>

                <div class="min-w-0">

                    <h2 class="text-base font-semibold
                               text-neutral-900 dark:text-white">
                        Security &amp; Audit Log
                    </h2>

                    <p class="mt-0.5 text-xs
                              text-neutral-500 dark:text-neutral-500">
                        Sign-ins and system changes
                    </p>

                </div>

            </button>


            <div class="flex items-center gap-3 shrink-0">

                <a href="{{ route('audit.index') }}"
                   class="text-xs font-semibold whitespace-nowrap
                          text-[#0071E3] dark:text-[#0A84FF] hover:underline">
                    View full log
                </a>

                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="flex items-center gap-1.5
                               text-xs font-medium
                               text-neutral-500 dark:text-neutral-500
                               hover:text-neutral-700 dark:hover:text-neutral-300">

                    <span x-text="open ? 'Hide' : 'Show'">Show</span>

                    <svg class="w-4 h-4 transition-transform duration-200"
                         :class="open ? 'rotate-180' : ''"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M19 9l-7 7-7-7"/>
                    </svg>

                </button>

            </div>

        </div>


        <div x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="border-t border-neutral-200 dark:border-neutral-800">

            <div class="p-5 max-h-[420px] overflow-y-auto">

                <div class="relative">

                    <span class="absolute left-[3px] top-2 bottom-2 w-px
                                 bg-neutral-200 dark:bg-neutral-800"
                          aria-hidden="true"></span>

                    @forelse($recentAuditLogs as $log)

                    <div class="relative pl-6 py-3">

                        <span class="absolute left-0 top-3.5
                                     w-[7px] h-[7px] rounded-full
                                     ring-4 ring-white dark:ring-[#1C1C1E]
                                     {{ $log->category_dot_class }}"></span>

                        <div class="flex items-start justify-between gap-3">

                            <p class="text-sm leading-snug text-neutral-700 dark:text-neutral-200">
                                {{ $log->sentence }}
                            </p>

                            <span class="shrink-0 whitespace-nowrap text-xs text-neutral-500 dark:text-neutral-500">
                                {{ $log->created_at->diffForHumans() }}
                            </span>

                        </div>

                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-neutral-500">
                            <span>{{ $log->context_line }}</span>
                            <span class="text-neutral-300 dark:text-neutral-700">•</span>
                            <button type="button" data-panel-url="{{ route('panels.show', ['type' => 'audit', 'id' => $log->id]) }}"
                                    class="font-semibold text-[#0071E3] dark:text-[#0A84FF] hover:underline">
                                View details
                            </button>
                        </div>

                    </div>

                    @empty

                    <p class="py-8 text-center text-sm text-neutral-500">
                        No audit logs recorded yet.
                    </p>

                    @endforelse

                </div>

            </div>

        </div>

    </section>

    <x-export-report-modal />

</div>

@endsection
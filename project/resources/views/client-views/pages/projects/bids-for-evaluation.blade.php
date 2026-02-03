@extends('layouts.client')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('technical_evaluation')" />

    <div class="space-y-6">
        <!-- Project Info Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $project->title }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ translate('technical_evaluation') }}</p>
                </div>
                <a href="{{ route('client.projects.show', $project->id) }}"
                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                    {{ translate('back_to_project') }}
                </a>
            </div>
        </div>

        <!-- Bids List Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bids_for_evaluation') }}</h3>

            @if($bids->count() > 0)
                <div class="space-y-4">
                    @foreach($bids as $index => $bid)
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="mb-2 flex items-center gap-3">
                                    <span class="text-sm font-medium text-gray-800 dark:text-white/90">
                                        {{ translate('bid') }} #{{ $index + 1 }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                        @if($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_PENDING)
                                            bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-500
                                        @elseif($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_MATCHED)
                                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-500
                                        @else
                                            bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                                        @endif">
                                        {{ $bid->technical_status_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ translate('submitted_on') }}: {{ $bid->created_at->format('Y-m-d H:i') }}
                                </p>
                                @if($project->status >= \App\Models\Project::STATUS_READY_FOR_OPENING && $bid->bid_code)
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ translate('bid_code') }}: {{ $bid->bid_code }}
                                </p>
                                @endif



                            </div>
                            <div class="ml-4">
                                @if($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_PENDING)
                                <a href="{{ route('client.projects.bids.evaluate', $bid->id) }}"
                                    class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                                    {{ translate('view_for_evaluation') }}
                                </a>
                                @else
                                <a href="{{ route('client.projects.bids.evaluate', $bid->id) }}"
                                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                                    {{ translate('view_evaluation') }}
                                </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_bids_received') }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection


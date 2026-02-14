@extends('layouts.admin')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('project_details')" />

    <div class="space-y-6">
        <!-- Project Details Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $project->title }}</h2>
                <a href="{{ url()->previous() }}"
                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                    {{ translate('back') }}
                </a>
            </div>

            <div class="space-y-4">

                @if($project->client)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('client') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->client->company_name ?? $project->client->person_name ?? '-' }}</p>
                </div>
                @endif


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('status') }}
                    </label>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                        @if($project->status === \App\Models\Project::STATUS_ACTIVE)
                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-500
                        @elseif($project->status === \App\Models\Project::STATUS_TECHNICAL_EVALUATION)
                            bg-blue-100 text-blue-800 dark:bg-blue-500/15 dark:text-blue-500
                        @elseif($project->status === \App\Models\Project::STATUS_READY_FOR_OPENING)
                            bg-purple-100 text-purple-800 dark:bg-purple-500/15 dark:text-purple-500
                        @else
                            bg-gray-100 text-gray-800 dark:bg-gray-500/15 dark:text-gray-500
                        @endif">
                        {{ $project->status_label }}
                    </span>
                </div>



                @if($project->description)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('description') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->description }}</p>
                </div>
                @endif

                @if($project->major)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('major') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ translate($project->major) }}</p>
                </div>
                @endif

                @if($project->category)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('category') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ translate($project->category) }}</p>
                </div>
                @endif

                @if($project->sub_category)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('sub_category') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ translate($project->sub_category) }}</p>
                </div>
                @endif


                @if($project->deadline && $project->status == 1)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('deadline') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90 mb-2">{{ $project->deadline->format('Y-m-d H:i') }}</p>
                    <x-countdown-timer :deadline="$project->deadline" :compact="false" :showLabel="true" />
                </div>
                @endif


                @if($project->min_amount || $project->max_amount)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('amount') }}
                    </label>
                    <div class="flex items-center gap-2 text-sm text-gray-800 dark:text-white/90">
                        @if($project->min_amount && $project->max_amount)
                            <span>{{ number_format($project->min_amount, 2) }} - {{ number_format($project->max_amount, 2) }}</span>
                        @elseif($project->min_amount)
                            <span>{{ translate('min_amount') }}: {{ number_format($project->min_amount, 2) }}</span>
                        @elseif($project->max_amount)
                            <span>{{ translate('max_amount') }}: {{ number_format($project->max_amount, 2) }}</span>
                        @endif
                    </div>
                </div>
                @endif

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('created_at') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->created_at->format('Y-m-d H:i') }}</p>
                </div>

                @if(!empty($formattedConditions))
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('conditions') }}
                    </label>
                    @php
                        $isRTL = app()->getLocale() === 'ar';
                        $tableTextAlign = $isRTL ? 'text-right' : 'text-left';
                    @endphp
                    <div class="overflow-x-auto mt-2">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th scope="col" class="px-4 py-3 {{ $tableTextAlign }} text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        {{ translate('condition') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 {{ $tableTextAlign }} text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        {{ translate('condition_value') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 {{ $tableTextAlign }} text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        {{ translate('condition_description') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-900 dark:divide-gray-700">
                                @foreach($formattedConditions as $condition)
                                <tr>
                                    <td class="px-4 py-3 {{ $tableTextAlign }} text-sm font-medium text-gray-800 dark:text-white/90">
                                        {{ $condition['name'] }}
                                    </td>
                                    <td class="px-4 py-3 {{ $tableTextAlign }} text-sm text-gray-800 dark:text-white/90">
                                        {{ $condition['value'] }}
                                    </td>
                                    <td class="px-4 py-3 {{ $tableTextAlign }} text-sm text-gray-800 dark:text-white/90">
                                        {{ $condition['description'] }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif



            </div>
        </div>

        <!-- Attachments Card -->
        @if(isset($attachments) && $attachments && $attachments->count() > 0)
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('attachments') }}</h3>

            <div class="space-y-3">
                @foreach($attachments as $attachment)
                <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3">
                        <svg class="h-8 w-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                                {{ basename($attachment->file_path) }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ translate('uploaded_on') }}: {{ $attachment->created_at->format('Y-m-d H:i') }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank"
                        class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600">
                        {{ translate('download') }}
                    </a>
                </div>
                @endforeach
            </div>
        </div>
        @elseif(isset($attachments))
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_attachments') }}</p>
        </div>
        @endif

        <!-- Bids List Card (same behaviour as client: count only when not opened, full list when opened) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bids') }} ({{ $bids->count() }})</h3>

            @if($project->status != \App\Models\Project::STATUS_COMPLETED)
                <!-- Project not opened: show count only -->
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        {{ translate('total_bids') }}: <span class="font-semibold">{{ $bids->count() }}</span>
                    </p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        {{ translate('bid_details_will_be_available_after_opening') }}
                    </p>
                </div>
            @else
                <!-- Project opened: show full bids list with status and technical status -->
                @if($bids->count() > 0)
                    <div class="space-y-3">
                        @foreach($bids as $bid)
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="mb-2">
                                        <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                                            {{ $bid->contractor->company_name ?? $bid->contractor->person_name ?? 'N/A' }}
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ translate('submitted_on') }}: {{ $bid->created_at->format('Y-m-d H:i') }}
                                        </p>
                                    </div>
                                    @if($bid->technical_status != 0)
                                    <div>
                                        @if($bid->technical_status != \App\Models\Bid::TECHNICAL_STATUS_PENDING)
                                        <a href="{{ route('admin.projects.bids.details', $bid->id) }}"
                                           class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                                            {{ translate('showing') }}
                                        </a>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                        @if($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_PENDING)
                                            bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-500
                                        @elseif($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_MATCHED)
                                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-500
                                        @elseif($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_NOT_MATCHED)
                                            bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                                        @else
                                            bg-gray-100 text-gray-800 dark:bg-gray-500/15 dark:text-gray-500
                                        @endif">
                                        {{ $bid->technical_status_label }}
                                    </span>
                                </div>
                                <div class="ml-4 flex flex-col gap-2 items-end">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                        @if($bid->status == 1)
                                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-800
                                        @else
                                            bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                                        @endif">
                                        {{ $bid->status == 1 ? translate('winner') : translate('loser') }}
                                    </span>
                                    @if($bid->encrypted_file_path)
                                    <a href="{{ route('admin.projects.bids.download', $bid->id) }}"
                                       class="flex items-center justify-center rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-brand-600">
                                        {{ translate('download') }} {{ translate('bid_file') }}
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
            @endif
        </div>
    </div>
@endsection


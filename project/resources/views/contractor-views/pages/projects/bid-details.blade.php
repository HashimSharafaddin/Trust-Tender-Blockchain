@extends('layouts.contractor')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('bid_information')" />

    <div class="space-y-6">
        <!-- Project Info Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $project->title }}</h2>

                    @if($project->client)
                    <div class="mt-4">
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('client') }}
                        </label>
                        <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->client->company_name ?? $project->client->person_name ?? '-' }}</p>
                    </div>
                    @endif


                    <div class="mt-4">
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



                    @if($project->min_amount || $project->max_amount)
                    <div class="mt-4">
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

                </div>
                <a href="{{ route('contractor.projects.show', $project->id) }}"
                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                    {{ translate('back') }}
                </a>
            </div>
        </div>

        <!-- Bid Information Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bid_information') }}</h3>

            <div class="space-y-4">


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('submitted_on') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $bid->created_at->format('Y-m-d H:i') }}</p>
                </div>


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('current_status') }}
                    </label>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                        @if($bid->technical_status === \App\Models\Bid::STATUS_PENDING)
                            bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-500
                        @elseif($bid->technical_status === \App\Models\Bid::STATUS_WINNER)
                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-500
                        @else
                            bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                        @endif">
                        {{ $bid->bid_status_label }}
                    </span>
                </div>


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('technical_evaluation') }}
                    </label>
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



                @if($bid->amount)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('amount') }}
                    </label>
                    <div class="text-sm text-gray-800 dark:text-white/90 whitespace-pre-wrap">{{ $bid->amount }}</div>
                </div>
                @endif


                @if($bid->details)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('bid_details') }}
                    </label>
                    <div class="text-sm text-gray-800 dark:text-white/90 whitespace-pre-wrap">{{ $bid->details }}</div>
                </div>
                @endif


                @if($project->status >= \App\Models\Project::STATUS_COMPLETED && $bid->encrypted_file_path)
                <div>
                    <a href="{{ route('contractor.projects.bids.download', $bid->id) }}"
                       class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                        <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        {{ translate('bid_file') }} - {{ translate('download') }}
                    </a>
                </div>
                @endif

                @if(!empty($formattedConditions))
                <div class="mt-4 ">
                    <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bid_conditions') }}</h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                    {{ translate('condition') }}
                                </th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                    {{ translate('condition_value') }}
                                </th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                    {{ translate('condition_description') }}
                                </th>
                            </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-900 dark:divide-gray-700">
                            @foreach($formattedConditions as $condition)
                            <tr>
                                <td class="px-4 py-3 text-left text-sm font-medium text-gray-800 dark:text-white/90">
                                    {{ $condition['name'] }}
                                </td>
                                <td class="px-4 py-3 text-left text-sm text-gray-800 dark:text-white/90">
                                    {{ $condition['value'] }}
                                </td>
                                <td class="px-4 py-3 text-left text-sm text-gray-800 dark:text-white/90">
                                    {{ $condition['description'] }}
                                </td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @else
                <div class="mt-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_conditions_provided') }}</p>
                </div>
                @endif



            </div>



        </div>





@endsection


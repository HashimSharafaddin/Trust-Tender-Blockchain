@php
    $isRTL = app()->getLocale() === 'ar';
@endphp

<div class="rounded-2xl border border-gray-200 bg-white pt-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <!-- Header -->
    <div class="flex flex-col gap-2 px-5 mb-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
<!--            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('projects') }}</h3>-->
        </div>
    </div>

    <!-- Projects Grid -->
    <div class="px-1 pb-2">
        @if(isset($projects) && $projects->count() > 0)
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($projects as $project)
            <a href="{{ route('contractor.projects.show', $project->id) }}"
               class="group relative aspect-square rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 transition-transform hover:scale-105 hover:shadow-lg cursor-pointer">
                <!-- First Layer: Client Logo / App Logo -->
                <div class="absolute inset-0 flex items-center justify-center bg-gray-100 dark:bg-gray-800">
                    @if($project->client && $project->client->logo)
                        <img src="{{ asset('storage/' . $project->client->logo) }}"
                             alt="{{ $project->client->company_name ?? $project->client->person_name }}"
                             class="w-50 h-50 object-contain">
                    @else
                        <img src="{{ asset('/images/logo/logo-icon.png') }}"
                             alt="Logo"
                             class="w-50 h-50 object-contain opacity-50">
                    @endif
                </div>

                <!-- Second Layer: Colored Background with Opacity from Bottom -->
                <div class="absolute left-0 right-0 bottom-0 w-full bg-brand-500 dark:bg-brand-500 rounded-b-lg p-4 opacity-75">
                    <div class="space-y-2">
                        <!-- Project Title -->
                        <h2 class="text-black font-semibold text-sm leading-tight drop-shadow-sm" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            {{ $project->title }}
                        </h2>

                        <!-- Client -->
                        @if($project->client)
                        <h3 class="text-white font-semibold text-sm leading-tight drop-shadow-sm" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            {{ $project->client->company_name }}
                        </h3>
                        @endif

                        <!-- Major -->
                        @if($project->major)
                        <p class="text-white text-xs drop-shadow-sm">
                            <span class="font-semibold text-white">{{ translate('major') }}:</span> <span class="text-white/90">{{ translate($project->major) }}</span>
                        </p>
                        @endif

                        <!-- Deadline -->
                        @if($project->status != 10 && $project->deadline)
                        <div class="text-white text-xs drop-shadow-sm">
                            <p class="font-semibold text-white mb-1">{{ translate('deadline') }}: <span class="text-white/90">{{ $project->deadline->format('Y-m-d') }}</span></p>

                            @if($project->status != 3 )
                                <x-countdown-timer :deadline="$project->deadline" :compact="true" :showLabel="false" />
                            @endif

                        </div>
                        @endif

                        <!-- Status -->
                        <div class="flex items-center gap-1.5 pt-1">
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

                        @if($project->status >= \App\Models\Project::STATUS_TECHNICAL_EVALUATION &&
                            $project->status < \App\Models\Project::STATUS_COMPLETED &&
                            $project->bids)

                            <div class="flex items-center gap-1.5 pt-1">

                                 <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                            @if($project->bids[0]->technical_status === \App\Models\Bid::TECHNICAL_STATUS_PENDING)
                                                bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-500
                                            @elseif($project->bids[0]->technical_status === \App\Models\Bid::TECHNICAL_STATUS_MATCHED)
                                                bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-500
                                            @elseif($project->bids[0]->technical_status === \App\Models\Bid::TECHNICAL_STATUS_NOT_MATCHED)
                                                bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                                            @else
                                                bg-gray-100 text-gray-800 dark:bg-gray-500/15 dark:text-gray-500
                                            @endif">
                                            {{ $project->bids[0]->technical_status_label }}
                                 </span>

                            </div>

                        @endif



                        @if($project->status == 10 && $project->bids)

                        <div class="flex items-center gap-1.5 pt-1">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium

                                        @if($project->bids[0]->status == 1)
                                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-800
                                        @else
                                            bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                                        @endif">
                                        {{ $project->bids[0]->status == 1 ? translate('winner') : translate('loser')   }}
                                    </span>


                        </div>
                        @endif



                    </div>
                </div>
            </a>
            @endforeach
        </div>

        <!-- Pagination -->
        @if($projects->hasPages())
        <div class="mt-6 flex items-center justify-between border-t border-gray-200 dark:border-gray-700 pt-4">
            <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <span>{{ translate('showing') }}</span>
                <span class="font-medium">{{ $projects->firstItem() }}</span>
                <span>{{ translate('to') }}</span>
                <span class="font-medium">{{ $projects->lastItem() }}</span>
                <span>{{ translate('of') }}</span>
                <span class="font-medium">{{ $projects->total() }}</span>
                <span>{{ translate('results') }}</span>
            </div>

            <div class="flex items-center gap-2">
                <!-- Previous Button -->
                <a href="{{ $projects->previousPageUrl() }}"
                   class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition {{ !$projects->onFirstPage() ? '' : 'opacity-50 cursor-not-allowed pointer-events-none' }}">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    {{ translate('previous') }}
                </a>

                <!-- Page Numbers -->
                <div class="flex items-center gap-1">
                    @foreach($projects->getUrlRange(max(1, $projects->currentPage() - 2), min($projects->lastPage(), $projects->currentPage() + 2)) as $page => $url)
                        @if($page == $projects->currentPage())
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                </div>

                <!-- Next Button -->
                <a href="{{ $projects->nextPageUrl() }}"
                   class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition {{ $projects->hasMorePages() ? '' : 'opacity-50 cursor-not-allowed pointer-events-none' }}">
                    {{ translate('next') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>
        @endif
        @else
        <div class="py-12 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_projects_found') }}</p>
        </div>
        @endif
    </div>
</div>


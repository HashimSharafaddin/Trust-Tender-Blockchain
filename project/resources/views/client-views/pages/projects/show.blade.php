@extends('layouts.client')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('project_details')" />

    <div class="space-y-6">
        <!-- Project Details Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $project->title }}</h2>
                <div class="flex items-center gap-3">



                    @if($deadlinePassed && $project->status === \App\Models\Project::STATUS_ACTIVE)
                    <form action="{{ route('client.projects.start-technical-evaluation', $project->id) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                            class="flex items-center justify-center rounded-lg bg-green-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-green-600">
                            {{ translate('start_technical_evaluation') }}
                        </button>
                    </form>
                    @endif

                    @if($project->status === \App\Models\Project::STATUS_TECHNICAL_EVALUATION)
                    <a href="{{ route('client.projects.bids-for-evaluation', $project->id) }}"
                        class="flex items-center justify-center rounded-lg bg-blue-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-blue-600">
                        {{ translate('view_technical_evaluation') }}
                    </a>
                    @endif



                    @if($project->status == \App\Models\Project::STATUS_READY_FOR_OPENING)
                    <div x-data="{
                            chainDeadlineTs: @json($blockchainDeadlineTs),
                            chainNowTs: @json($blockchainNowTs),
                            openPageUrl: @js(url('client/projects/' . $project->id . '/open')),
                            _tick: null,
                            confirmOpen: false,
                            isOpening: false,
                            errorMessage: '',
                            init() {
                                if (this.chainDeadlineTs && this.chainNowTs) {
                                    this._tick = setInterval(() => { this.chainNowTs = this.chainNowTs + 1; }, 1000);
                                }
                            },
                            get canOpenOnChainTime() {
                                if (!this.chainDeadlineTs || !this.chainNowTs) return true;
                                return this.chainNowTs >= this.chainDeadlineTs;
                            },
                            formatRemaining() {
                                if (!this.chainDeadlineTs || !this.chainNowTs) return '';
                                let seconds = this.chainDeadlineTs - this.chainNowTs;
                                if (seconds < 0) seconds = 0;
                                const d = Math.floor(seconds / 86400);
                                seconds = seconds % 86400;
                                const h = Math.floor(seconds / 3600);
                                seconds = seconds % 3600;
                                const m = Math.floor(seconds / 60);
                                const s = seconds % 60;
                                const pad = (n) => String(n).padStart(2, '0');
                                return (d > 0 ? `${d}d ` : '') + `${pad(h)}:${pad(m)}:${pad(s)}`;
                            },
                            openProject() {
                                if (!this.canOpenOnChainTime) {
                                    this.errorMessage = '{{ translate('deadline_not_passed') }}';
                                    return;
                                }
                                this.errorMessage = '';
                                window.location.href = this.openPageUrl;
                            }
                        }" class="inline">
                        <button type="button"
                            @click="confirmOpen = true"
                            :disabled="!canOpenOnChainTime"
                            class="flex items-center justify-center rounded-lg bg-blue-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-blue-600 disabled:opacity-50">
                            {{ translate('open_tender') }}
                        </button>

                        <p x-show="!canOpenOnChainTime" x-cloak class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                            {{ translate('opens_in') }}: <span class="font-semibold" x-text="formatRemaining()"></span>
                        </p>

                        <!-- Confirmation Modal -->
                        <div x-show="confirmOpen"
                             x-cloak
                             class="fixed inset-0 z-[999999] flex items-center justify-center bg-black/50 backdrop-blur-sm">
                            <div class="max-w-md w-full mx-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
                                    {{ translate('confirmation') }}
                                </h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ translate('confirm_open_project') }}
                                </p>

                                <div class="mt-6 flex gap-3 justify-end">
                                    <button type="button"
                                            @click="confirmOpen = false"
                                            class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                                        {{ translate('cancel') }}
                                    </button>
                                    <button type="button"
                                            @click="confirmOpen = false; openProject()"
                                            class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                                        {{ translate('confirm') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Progress / Error Modal -->
                        <div x-show="isOpening || errorMessage"
                             x-cloak
                             class="fixed inset-0 z-[999999] flex items-center justify-center bg-black/50 backdrop-blur-sm">
                            <div class="rounded-2xl border border-gray-200 bg-white p-8 dark:border-gray-800 dark:bg-gray-900 max-w-md w-full mx-4">
                                <div class="text-center">
                                    <template x-if="isOpening">
                                        <div>
                                            <div class="mb-4">
                                                <svg class="animate-spin h-12 w-12 text-brand-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                            </div>
                                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
                                                {{ translate('opening_project') }}
                                            </h3>
                                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                                {{ translate('please_wait_do_not_close') }}
                                            </p>
                                        </div>
                                    </template>

                                    <template x-if="!isOpening && errorMessage">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
                                                {{ translate('error_occurred') }}
                                            </h3>
                                            <pre class="text-left whitespace-pre-wrap text-sm text-red-600 dark:text-red-400 bg-gray-50 dark:bg-gray-800 rounded-lg p-3 mb-4" x-text="errorMessage"></pre>
                                            <button type="button"
                                                    @click="errorMessage = ''"
                                                    class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                                                {{ translate('close') }}
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <a href="{{ route('client.projects.list') }}"
                        class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                        {{ translate('back') }}
                    </a>
                </div>
            </div>

            <div class="space-y-4">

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
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('description') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->description }}</p>
                </div>
                @endif

                @if($project->major)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('major') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ translate($project->major) }}</p>
                </div>
                @endif

                @if($project->category)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('category') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ translate($project->category) }}</p>
                </div>
                @endif

                @if($project->sub_category)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('sub_category') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ translate($project->sub_category) }}</p>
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


                @if($project->deadline)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('deadline') }}
                    </label>

                    <p class="text-sm text-gray-800 dark:text-white/90 mb-2">{{ $project->deadline->format('Y-m-d H:i') }}</p>


                    @if($project->status != 10 && $project->status != 3)


                    @if(!empty($blockchainDeadlineTs) && !empty($blockchainNowTs))
                        <div x-data="{
                                chainDeadlineTs: @json($blockchainDeadlineTs),
                                chainNowTs: @json($blockchainNowTs),
                                _tick: null,
                                init() {
                                    this._tick = setInterval(() => { this.chainNowTs = this.chainNowTs + 1; }, 1000);
                                },
                                formatRemaining() {
                                    let seconds = this.chainDeadlineTs - this.chainNowTs;
                                    if (seconds < 0) seconds = 0;
                                    const d = Math.floor(seconds / 86400);
                                    seconds = seconds % 86400;
                                    const h = Math.floor(seconds / 3600);
                                    seconds = seconds % 3600;
                                    const m = Math.floor(seconds / 60);
                                    const s = seconds % 60;
                                    const pad = (n) => String(n).padStart(2, '0');
                                    return (d > 0 ? `${d}d ` : '') + `${pad(h)}:${pad(m)}:${pad(s)}`;
                                }
                            }" class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                            <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                {{ translate('blockchain_deadline') }}: <span class="font-mono">{{ $blockchainDeadlineTs }}</span>
                            </p>
                            <p class="text-sm text-gray-800 dark:text-white/90">
                                {{ translate('opens_in') }}:
                                <span class="font-semibold" x-text="formatRemaining()"></span>
                            </p>
                        </div>
                    @else
                        <x-countdown-timer :deadline="$project->deadline" :compact="false" :showLabel="true" />
                    @endif


                    @endif
                </div>
                @endif


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('created_at') }}
                    </label>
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
        @if($attachments->count() > 0)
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
                    <a href="{{ route('client.projects.attachment.download', $attachment->id) }}"
                        class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600">
                        {{ translate('download') }}
                    </a>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_attachments') }}</p>
        </div>
        @endif

        <!-- Bids Information Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bids') }}</h3>

            @if(!$deadlinePassed)
                <!-- Before deadline: Show count only -->
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        {{ translate('total_bids') }}: <span class="font-semibold">{{ $bidCount }}</span>
                    </p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        {{ translate('bid_details_will_be_available_after_deadline') }}
                    </p>
                </div>
            @else
                <!-- After deadline: Show list of bids -->
                @if($bids && $bids->count() > 0)
                    <div class="space-y-3">
                        @foreach($bids as $bid)
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="mb-2">
                                        @if($project->status < \App\Models\Project::STATUS_COMPLETED)
                                            <!-- Hide contractor info until project is opened (status 3) -->
                                            <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                                                {{ translate('bid') }} #{{ $loop->iteration }}
                                            </p>
                                        @else
                                            <!-- Show contractor info after project is opened -->
                                            <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                                                @if($bid->relationLoaded('contractor') && $bid->contractor)
                                                    {{ $bid->contractor->company_name ?? $bid->contractor->person_name ?? 'N/A' }}
                                                @else
                                                    {{ translate('anonymous') }}
                                                @endif
                                            </p>
                                        @endif
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ translate('submitted_on') }}: {{ $bid->created_at->format('Y-m-d H:i') }}
                                        </p>

                                    </div>


                                    @if($bid->technical_status != 0  && $project->status == \App\Models\Project::STATUS_COMPLETED)
                                    <div class="ml-4">
                                        @if($bid->technical_status != \App\Models\Bid::TECHNICAL_STATUS_PENDING)
                                        <a href="{{ route('client.projects.bids.details', $bid->id) }}"
                                           class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                                            {{ translate('showing') }}
                                        </a>
                                        @endif
                                    </div>
                                    @endif


                                </div>
                                <div class="ml-4 flex flex-col gap-2 items-end">
                                    @if($project->status >= \App\Models\Project::STATUS_TECHNICAL_EVALUATION)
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
                                    @endif

                                </div>

                                @if( $project->status == \App\Models\Project::STATUS_COMPLETED)
                                <div class="ml-4 flex flex-col gap-2 items-end">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium

                                        @if($bid->status == 1)
                                            bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-800
                                        @else
                                            bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500
                                        @endif">
                                        {{ $bid->status == 1 ? translate('winner') : translate('loser')   }}
                                    </span>


                                </div>
                                @endif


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


@extends('layouts.client')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('bid_information')" />

    <div class="space-y-6">


        <!-- Bid Information Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">

            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $project->title }}</h2>
                </div>
                <a href="{{ route('client.projects.show', $project->id) }}"
                   class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                    {{ translate('back') }}
                </a>
            </div>

            <div class="space-y-4">


                @if($project->status >= \App\Models\Project::STATUS_COMPLETED)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('contractor') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $bid->contractor->company_name }}</p>
                </div>
                @endif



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



                @if($project->status >= \App\Models\Project::STATUS_COMPLETED && $bid->decrypted_file_path)
                <div>
                    <a href="{{ route('client.projects.bids.download', $bid->id) }}"
                       class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                        <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        {{ translate('bid_file') }} - {{ translate('download') }}
                    </a>
                </div>
                @endif


            </div>
        </div>


        <!-- Evaluation Actions Card -->
        @if($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_PENDING)
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('evaluation_actions') }}</h3>

            <div x-data="{
                    confirmOpen: false,
                    pendingStatus: null,
                    pendingLabel: '',
                    awaitingSigning: false,
                    isSubmitting: false,
                    errorMessage: '',
                    openConfirm(status, label) {
                        this.pendingStatus = status;
                        this.pendingLabel = label;
                        this.confirmOpen = true;
                        this.errorMessage = '';
                    },
                    async submit() {
                        if (!this.pendingStatus) return;
                        this.$refs.status.value = this.pendingStatus;
                        const form = this.$refs.form;
                        const Web3 = window.Web3Service;
                        const projectOnChainId = @json((int) ($project->on_chain_id ?? 0));
                        const bidderEvmAddress = @json($bid->contractor->evm_address ?? '');
                        const matched = this.pendingStatus === '{{ \App\Models\Bid::TECHNICAL_STATUS_MATCHED }}';
                        this.confirmOpen = false;
                        if (Web3 && projectOnChainId && bidderEvmAddress) {
                            this.awaitingSigning = true;
                            this.errorMessage = '';
                            try {
                                const { transactionHash } = await Web3.updateTechnicalEvaluation(projectOnChainId, bidderEvmAddress, matched);
                                this.awaitingSigning = false;
                                this.isSubmitting = true;
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'transaction_hash';
                                input.value = transactionHash;
                                form.appendChild(input);
                            } catch (e) {
                                this.errorMessage = (e && e.message) ? e.message : '{{ translate('error_occurred') }}';
                                this.awaitingSigning = false;
                                return;
                            }
                            this.isSubmitting = false;
                        }
                        form.submit();
                    }
                }">
            <form x-ref="form" action="{{ route('client.projects.bids.update-technical-status', $bid->id) }}" method="POST" class="space-y-4">
                @csrf
                <input x-ref="status" type="hidden" name="technical_status" value="">
                <p x-show="errorMessage" x-cloak class="text-sm text-red-600 dark:text-red-400" x-text="errorMessage"></p>
                <!-- Overlay: please sign first, then saving -->
                <div x-show="awaitingSigning || isSubmitting" x-cloak
                     class="fixed inset-0 z-[999998] flex items-center justify-center bg-black/50 backdrop-blur-sm">
                    <div class="rounded-2xl border border-gray-200 bg-white p-8 dark:border-gray-800 dark:bg-gray-900 max-w-md w-full mx-4 text-center">
                        <div class="mb-4" x-show="awaitingSigning">
                            <svg class="h-12 w-12 text-amber-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <div class="mb-4" x-show="isSubmitting">
                            <svg class="animate-spin h-12 w-12 text-brand-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2"
                            x-text="awaitingSigning ? '{{ translate('please_sign_in_wallet') }}' : '{{ translate('saving_project') }}'"></h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400" x-show="awaitingSigning">{{ translate('please_sign_in_wallet_desc') }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-400" x-show="isSubmitting">{{ translate('please_wait_do_not_close') }}</p>
                    </div>
                </div>
            </form>


        </div>
        @else
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    {{ translate('bid_already_evaluated') }}
                </p>
            </div>
        </div>
        @endif
    </div>
@endsection


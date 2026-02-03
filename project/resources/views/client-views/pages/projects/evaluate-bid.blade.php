@extends('layouts.client')

@push('scripts')
<script>
document.addEventListener('alpine:init', function() {
    Alpine.data('evaluateBidForm', function(initialConfig) {
        return {
            config: (initialConfig && typeof initialConfig === 'object') ? initialConfig : {},
            confirmOpen: false,
            pendingStatus: null,
            pendingLabel: '',
            awaitingSigning: false,
            isSubmitting: false,
            errorMessage: '',
            init() {
                var el = this.$el;
                var attr = el && el.getAttribute && el.getAttribute('data-evaluate-bid-config');
                if ((!this.config || Object.keys(this.config).length === 0) && attr) {
                    try {
                        this.config = JSON.parse(attr);
                    } catch (e) {
                        this.config = {};
                    }
                }
            },
            openConfirm(status, label) {
                this.pendingStatus = status;
                this.pendingLabel = label || '';
                this.confirmOpen = true;
                this.errorMessage = '';
            },
            submit: async function() {
                if (!this.pendingStatus) return;
                this.$refs.status.value = this.pendingStatus;
                var form = this.$refs.form;
                var Web3 = window.Web3Service;
                var projectOnChainId = this.config.projectOnChainId || 0;
                var bidderEvmAddress = this.config.bidderEvmAddress || '';
                var matched = String(this.pendingStatus) === String(this.config.matchedStatus || '1');
                this.confirmOpen = false;
                if (!Web3 || typeof Web3.updateTechnicalEvaluation !== 'function') {
                    for (var w = 0; w < 15; w++) {
                        await new Promise(function(r) { setTimeout(r, 200); });
                        if (window.Web3Service && typeof window.Web3Service.updateTechnicalEvaluation === 'function') {
                            Web3 = window.Web3Service;
                            break;
                        }
                    }
                }
                if (!Web3 || typeof Web3.updateTechnicalEvaluation !== 'function') {
                    this.errorMessage = this.config.msgWalletNotLoaded || this.config.msgPleaseSignInToProceed || 'Wallet service is not loaded. Please refresh the page and try again.';
                    return;
                }
                if (!projectOnChainId) {
                    this.errorMessage = this.config.msgProjectNotOnChain || 'This project is not yet on the blockchain.';
                    return;
                }
                if (!bidderEvmAddress) {
                    this.errorMessage = this.config.msgContractorWalletMissing || 'This bidder has not linked a wallet.';
                    return;
                }
                this.awaitingSigning = true;
                this.errorMessage = '';
                try {
                    var result = await Web3.updateTechnicalEvaluation(projectOnChainId, bidderEvmAddress, matched);
                    var transactionHash = result && result.transactionHash;
                    this.awaitingSigning = false;
                    this.isSubmitting = true;
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'transaction_hash';
                    input.value = transactionHash || '';
                    form.appendChild(input);
                    form.submit();
                } catch (e) {
                    this.errorMessage = (e && e.message) ? e.message : (this.config.msgError || 'An error occurred.');
                    this.awaitingSigning = false;
                }
            }
        };
    });
});
</script>
@endpush

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('evaluate_bid')" />

    <div class="space-y-6">
        <!-- Project Info Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $project->title }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ translate('bid_evaluation') }}</p>
                </div>
                <a href="{{ route('client.projects.bids-for-evaluation', $project->id) }}"
                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                    {{ translate('back_to_bids_list') }}
                </a>
            </div>
        </div>

        <!-- Bid Information Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bid_information') }}</h3>

            <div class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('current_status') }}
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

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('submitted_on') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $bid->created_at->format('Y-m-d H:i') }}</p>
                </div>

                @if($project->status >= \App\Models\Project::STATUS_READY_FOR_OPENING && $bid->bid_code)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('bid_code') }}
                    </label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $bid->bid_code }}</p>
                </div>
                @endif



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


                <!-- Conditions Card -->
                @if(!empty($formattedConditions))
                <div class="mt-4">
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



        <!-- Evaluation Actions Card -->
        @if($bid->technical_status === \App\Models\Bid::TECHNICAL_STATUS_PENDING)
        @php
            $evaluateBidConfig = [
                'projectOnChainId' => (int) ($project->on_chain_id ?? ($project->transaction_hash ? $project->id : 0)),
                'bidderEvmAddress' => $bid->contractor->evm_address ?? '',
                'matchedStatus' => (string) \App\Models\Bid::TECHNICAL_STATUS_MATCHED,
                'msgError' => translate('error_occurred'),
                'msgPleaseSign' => translate('please_sign_in_wallet'),
                'msgSaving' => translate('saving_project'),
                'msgPleaseSignDesc' => translate('please_sign_in_wallet_desc'),
                'msgPleaseWait' => translate('please_wait_do_not_close'),
                'msgPleaseSignInToProceed' => translate('please_sign_in_wallet_to_proceed'),
                'msgWalletNotLoaded' => translate('wallet_service_not_loaded'),
                'msgContractorWalletMissing' => translate('contractor_wallet_not_linked'),
                'msgProjectNotOnChain' => translate('project_not_on_chain'),
            ];
        @endphp
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]"
             data-evaluate-bid-config="{{ e(json_encode($evaluateBidConfig)) }}"
             x-data='evaluateBidForm(@json($evaluateBidConfig))'
             x-init="init()">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('evaluation_actions') }}</h3>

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
                            x-text="awaitingSigning ? config.msgPleaseSign : config.msgSaving"></h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400" x-show="awaitingSigning" x-text="config.msgPleaseSignDesc"></p>
                        <p class="text-sm text-gray-600 dark:text-gray-400" x-show="isSubmitting" x-text="config.msgPleaseWait"></p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <button type="button"
                        @click="openConfirm($event.currentTarget.dataset.status, $event.currentTarget.dataset.label)"
                        data-status="{{ \App\Models\Bid::TECHNICAL_STATUS_MATCHED }}"
                        data-label="{{ e(translate('matched_with_specifications')) }}"
                        :disabled="isSubmitting || awaitingSigning"
                        class="flex-1 flex items-center justify-center rounded-lg bg-green-500 px-6 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-green-600 disabled:opacity-50">
                        <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        {{ translate('matched_with_specifications') }}
                    </button>

                    <button type="button"
                        @click="openConfirm($event.currentTarget.dataset.status, $event.currentTarget.dataset.label)"
                        data-status="{{ \App\Models\Bid::TECHNICAL_STATUS_NOT_MATCHED }}"
                        data-label="{{ e(translate('not_matched')) }}"
                        :disabled="isSubmitting || awaitingSigning"
                        class="flex-1 flex items-center justify-center rounded-lg bg-red-500 px-6 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-red-600 disabled:opacity-50">
                        <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        {{ translate('not_matched') }}
                    </button>
                </div>
            </form>

            <!-- Confirmation Modal -->
            <div x-show="confirmOpen"
                 x-cloak
                 class="fixed inset-0 z-[999999] flex items-center justify-center bg-black/50 backdrop-blur-sm">
                <div class="max-w-md w-full mx-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
                        {{ translate('confirmation') }}
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ translate('confirm_change_technical_status') }}
                        <span class="font-medium" x-text="pendingLabel"></span>
                    </p>

                    <div class="mt-6 flex gap-3 justify-end">
                        <button type="button"
                                @click="confirmOpen = false; pendingStatus = null; pendingLabel = ''"
                                class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                            {{ translate('cancel') }}
                        </button>
                        <button type="button"
                                @click="submit()"
                                class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                            {{ translate('confirm') }}
                        </button>
                    </div>
                </div>
            </div>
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


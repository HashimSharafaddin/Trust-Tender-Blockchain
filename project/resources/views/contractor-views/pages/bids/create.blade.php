@extends('layouts.contractor')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('create_bid')" />

    <div class="space-y-6">
        <!-- Project Info Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('project_information') }}</h3>
            <div class="space-y-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('project_title') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->title }}</p>
                </div>
                @if($project->deadline)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('deadline') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90 mb-2">{{ $project->deadline->format('Y-m-d H:i') }}</p>
                    <x-countdown-timer :deadline="$project->deadline" :compact="false" :showLabel="true" />
                </div>
                @endif
            </div>
        </div>

        @php
            $createBidConfig = [
                'clientHasPublicKey' => $clientHasPublicKey ?? true,
                'redirectUrl' => route('contractor.projects.show', $project->id),
                'confirmTxUrl' => route('contractor.bids.confirm-blockchain-tx'),
                'msgCannotUpload' => translate('cannot_upload_file_without_client_public_key'),
                'msgPleaseSubmitWithoutFile' => translate('please_submit_bid_without_file_or_contact_client'),
                'msgPleaseFixErrors' => translate('please_fix_errors'),
                'msgErrorOccurred' => translate('error_occurred'),
                'msgPleaseSignInWallet' => translate('please_sign_in_wallet_to_proceed'),
                'msgSavingBid' => translate('saving_bid'),
                'msgPreparingBid' => translate('preparing_bid'),
                'msgPleaseWait' => translate('please_wait_do_not_close'),
                'msgPleaseSignDesc' => translate('please_sign_in_wallet_desc_bid'),
                'msgWalletNotLoaded' => translate('wallet_service_not_loaded'),
                'contractErrors' => [
                    '0xc1e29b85' => translate('error_amount_out_of_range'),
                    '0x5a9dd0b3' => translate('error_already_bid'),
                    '0x8f4a893d' => translate('error_bidding_closed'),
                    '0xcbd64af8' => translate('error_project_not_found'),
                    '0x73e9a45f' => translate('error_deadline_passed'),
                    '0x1e4fbdf7' => translate('error_zero_bid_hash'),
                    '0x7b6a089a' => translate('error_zero_technical_hash'),
                    '0x3c5a0875' => translate('error_max_bids_reached'),
                ],
            ];
        @endphp
        <!-- Bid Form Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]"
             data-create-bid-config="{{ e(json_encode($createBidConfig)) }}"
             x-data="createBidForm()"
             x-init="init()">
            <!-- Progress Overlay: preparing → please sign → saving -->
            <div x-show="isPreparing || awaitingSigning || isSubmitting"
                 x-cloak
                 class="fixed inset-0 z-[999999] flex items-center justify-center bg-black/50 backdrop-blur-sm">
                <div class="rounded-2xl border border-gray-200 bg-white p-8 dark:border-gray-800 dark:bg-gray-900 max-w-md w-full mx-4">
                    <div class="text-center">
                        <div class="mb-4" x-show="!awaitingSigning">
                            <svg class="animate-spin h-12 w-12 text-brand-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div class="mb-4" x-show="awaitingSigning">
                            <svg class="h-12 w-12 text-amber-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2"
                            x-text="awaitingSigning
                                ? (config.msgPleaseSignInWallet || 'Please sign in to your wallet (MetaMask) to proceed.')
                                : (isSubmitting
                                    ? (config.msgSavingBid || 'Saving bid...')
                                    : (config.msgPreparingBid || 'Preparing bid...'))"></h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4" x-show="!awaitingSigning"
                           x-text="config.msgPleaseWait || 'Please wait and do not close this page.'"></p>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4" x-show="awaitingSigning"
                           x-text="config.msgPleaseSignDesc || 'Your wallet will open. Approve the transaction to submit your bid.'"></p>
                        <template x-if="isSubmitting">
                            <div class="mt-2">
                                <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 mb-2">
                                    <div class="bg-brand-500 h-2.5 rounded-full transition-all duration-300" :style="'width: ' + uploadProgress + '%'"></div>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400" x-text="uploadProgress + '%'"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Confirmation Modal -->
            <div x-show="confirmOpen"
                 x-cloak
                 class="fixed inset-0 z-[999999] flex items-center justify-center bg-black/50 backdrop-blur-sm">
                <div class="max-w-md w-full mx-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
                        {{ translate('confirmation') }}
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ translate('confirm_submit_bid') }}
                    </p>

                    <div class="mt-6 flex gap-3 justify-end">
                        <button type="button"
                                @click="confirmOpen = false; pendingForm = null"
                                class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                            {{ translate('cancel') }}
                        </button>
                        <button type="button"
                                @click="confirmAndSubmit()"
                                class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                            {{ translate('confirm') }}
                        </button>
                    </div>
                </div>
            </div>

            <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('bid_details') }}</h3>

            <form method="POST" action="{{ route('contractor.bids.store') }}" enctype="multipart/form-data"
                data-conditions='@json($conditions ?? [])'
                @submit="submitForm($event)">
                @csrf
                <input type="hidden" name="project_id" value="{{ $project->id }}">
                <input type="hidden" name="conditions" :value="JSON.stringify(conditionsData.map(cond => ({name: cond.name, value: cond.field_type === 'dropdown_multi_select' ? cond.value : cond.value, description: cond.description})))">

                <div class="space-y-5">
                    <!-- Bid Details -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('bid_details') }}<span class="text-error-500">*</span>
                        </label>
                        <textarea
                            id="details"
                            name="details"
                            rows="8"
                            placeholder="{{ translate('enter_bid_details') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('details') border-error-500 @enderror"
                            required>{{ old('details') }}</textarea>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ translate('minimum_10_characters') }}
                        </p>
                        @error('details')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Amount -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('amount') }}
                        </label>
                        @if($project->min_amount && $project->max_amount)
                        <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                            {{ translate('allowed_range') }}: <span class="font-semibold text-brand-500">{{ number_format($project->min_amount) }}</span> - <span class="font-semibold text-brand-500">{{ number_format($project->max_amount) }}</span>
                        </p>
                        @endif
                        <input type="number"
                            id="amount"
                            name="amount"
                            value="{{ old('amount') }}"
                            step="1"
                            min="{{ $project->min_amount ?? 1 }}"
                            max="{{ $project->max_amount ?? '' }}"
                            placeholder="{{ translate('enter_amount') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('amount') border-error-500 @enderror" />
                        @error('amount')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Conditions -->
                    <div x-show="conditionsData.length > 0">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('conditions') }}<span class="text-error-500">*</span>
                        </label>

                        <!-- Conditions List -->
                        <div class="space-y-4">
                            <template x-for="(condition, index) in conditionsData" :key="index">
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                                    <div class="mb-3">
                                        <h4 class="font-medium text-gray-800 dark:text-white/90" x-text="condition.display_name || condition.name"></h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="condition.display_hint || condition.field_hint"></p>
                                    </div>

                                    <div class="flex gap-3 items-start">
                                        <!-- Condition Value Field -->
                                        <div class="flex-1">
                                            <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                                {{ translate('condition_value') }}<span class="text-error-500">*</span>
                                            </label>

                                            <!-- Input Field -->
                                            <template x-if="condition.field_type === 'input'">
                                                <input
                                                    :type="getInputType(condition.data_type)"
                                                    :step="getInputStep(condition.data_type)"
                                                    x-model="condition.value"
                                                    :placeholder="condition.field_hint"
                                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                                    required />
                                            </template>

                                            <!-- Dropdown Field -->
                                            <template x-if="condition.field_type === 'dropdown'">
                                                <select x-model="condition.value"
                                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 pr-10 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                                    required>
                                                    <option value="">{{ translate('select_condition') }}</option>
                                                    <template x-for="option in condition.options" :key="option.name">
                                                        <option :value="option.name" x-text="option.display_name || option.name"></option>
                                                    </template>
                                                </select>
                                            </template>

                                            <!-- Multi-Select Dropdown Field -->
                                            <template x-if="condition.field_type === 'dropdown_multi_select'">
                                                <div class="relative" @click.away="condition.multiSelectOpen = false">
                                                    <div @click="condition.multiSelectOpen = !condition.multiSelectOpen"
                                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 pr-10 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 cursor-pointer flex items-center justify-between">
                                                        <div class="flex flex-wrap gap-1 flex-1">
                                                            <template x-for="(val, valIndex) in condition.value" :key="valIndex">
                                                                <span class="inline-flex items-center gap-1 rounded bg-brand-100 px-2 py-0.5 text-xs text-brand-800 dark:bg-brand-900 dark:text-brand-200">
                                                                    <span x-text="getOptionDisplayName(condition, val)"></span>
                                                                    <button type="button" @click.stop="condition.value = condition.value.filter(v => v !== val)" class="hover:text-brand-900">
                                                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                                        </svg>
                                                                    </button>
                                                                </span>
                                                            </template>
                                                            <span x-show="condition.value.length === 0" class="text-gray-500 dark:text-gray-400">{{ translate('select_condition') }}</span>
                                                        </div>
                                                        <svg class="h-4 w-4 shrink-0 text-gray-500 dark:text-gray-400"
                                                            :class="condition.multiSelectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                    <div x-show="condition.multiSelectOpen"
                                                        x-cloak
                                                        class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
                                                        style="max-height: 12rem">
                                                        <div class="overflow-y-auto" style="max-height: 12rem">
                                                            <template x-for="option in condition.options" :key="option.name">
                                                                <div @click.stop="condition.value.includes(option.name) ? condition.value = condition.value.filter(v => v !== option.name) : condition.value.push(option.name)"
                                                                    class="cursor-pointer border-b border-gray-200 px-3 py-2 text-sm transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                                                    <div class="flex items-center gap-2">
                                                                        <input type="checkbox"
                                                                            :checked="condition.value.includes(option.name)"
                                                                            @change.stop
                                                                            class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700" />
                                                                        <span class="text-gray-800 dark:text-white/90" x-text="option.display_name || option.name"></span>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- Condition Description Field -->
                                        <div class="flex-1">
                                            <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                                {{ translate('condition_description') }}<span class="text-error-500">*</span>
                                            </label>
                                            <textarea x-model="condition.description"
                                                rows="2"
                                                :placeholder="'{{ translate('enter_condition_description') }}'"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                                required></textarea>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        @error('conditions')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Bid File -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('bid_file') }} ({{ translate('optional') }})
                        </label>

                        @if(!($clientHasPublicKey ?? true))
                            <!-- Warning when client doesn't have public key -->
                            <div class="mb-3 rounded-lg border border-yellow-400 bg-yellow-50 p-4 dark:border-yellow-500/30 dark:bg-yellow-500/15">
                                <div class="flex items-start gap-3">
                                    <svg class="h-5 w-5 shrink-0 text-yellow-600 dark:text-yellow-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-1">
                                            {{ translate('file_upload_not_available') }}
                                        </p>
                                        <p class="text-xs text-yellow-700 dark:text-yellow-300">
                                            {{ translate('please_submit_bid_without_file_or_contact_client') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <input
                            type="file"
                            id="bid_file"
                            name="bid_file"
                            accept=".pdf,.doc,.docx"
                            @if(!($clientHasPublicKey ?? true)) disabled @endif
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 @error('bid_file') border-error-500 @enderror @if(!($clientHasPublicKey ?? true)) opacity-50 cursor-not-allowed @endif" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ translate('file_allowed_formats') }}: PDF, DOC, DOCX ({{ translate('max_file_size') }}: 10MB)
                        </p>
                        @error('bid_file')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit"
                            class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex items-center justify-center rounded-lg px-6 py-3 text-sm font-medium text-white transition">
                            {{ translate('submit_bid') }}
                        </button>
                        <a href="{{ route('contractor.projects.show', $project->id) }}"
                            class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-6 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                            {{ translate('cancel') }}
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('createBidForm', () => ({
        config: {},
        isSubmitting: false,
        isPreparing: false,
        awaitingSigning: false,
        uploadProgress: 0,
        saveCompleted: false,
        confirmOpen: false,
        pendingForm: null,
        beforeUnloadHandler: null,
        conditionsData: [],
        getInputType(dataType) {
            if (dataType === 'decimal' || dataType === 'number') return 'number';
            if (dataType === 'date') return 'date';
            return 'text';
        },
        getInputStep(dataType) {
            if (dataType === 'decimal') return '0.01';
            if (dataType === 'number') return '1';
            return null;
        },
        getOptionDisplayName(condition, valueName) {
            if (!condition.options) return valueName;
            const option = condition.options.find(opt => opt.name === valueName);
            return option ? (option.display_name || option.name) : valueName;
        },
        init() {
            try {
                const configAttr = this.$el.getAttribute('data-create-bid-config');
                if (configAttr) this.config = JSON.parse(configAttr);
                if (!this.config || typeof this.config !== 'object') this.config = {};
                if (this.config.clientHasPublicKey !== false) this.config.clientHasPublicKey = true;
            } catch (e) {
                this.config = { clientHasPublicKey: true };
            }
            try {
                const conditionsAttr = this.$el.querySelector('form')?.getAttribute('data-conditions');
                if (conditionsAttr) this.conditionsData = JSON.parse(conditionsAttr);
            } catch (e) {
                this.conditionsData = [];
            }
            this.beforeUnloadHandler = (e) => {
                if (this.isSubmitting && !this.saveCompleted) {
                    e.preventDefault();
                    e.returnValue = '';
                    return '';
                }
            };
            window.addEventListener('beforeunload', this.beforeUnloadHandler);
        },
        requestSubmit(event) {
            event.preventDefault();
            if (this.isSubmitting) return;
            this.pendingForm = event.target;
            this.confirmOpen = true;
        },
        confirmAndSubmit() {
            this.confirmOpen = false;
            if (!this.pendingForm) return;
            this.actuallySubmit(this.pendingForm);
        },
        async actuallySubmit(form) {
            if (this.isSubmitting) return;
            const c = this.config;
            const fallback = (msg) => (msg && String(msg).trim()) ? String(msg).trim() : 'An error occurred.';
            const fileInput = form.querySelector('#bid_file');
            if (fileInput?.files?.length > 0 && c.clientHasPublicKey === false) {
                const parts = [c.msgCannotUpload, c.msgPleaseSubmitWithoutFile].filter(Boolean);
                const msg = parts.length ? parts.join('. ') : 'Cannot upload file. Please submit without a file or contact the client.';
                alert(fallback(msg));
                return;
            }
            for (let i = 0; i < this.conditionsData.length; i++) {
                const cond = this.conditionsData[i];
                if (cond.field_type === 'dropdown_multi_select') {
                    if (!cond.value || cond.value.length === 0) {
                        alert(fallback(c.msgPleaseFixErrors));
                        return;
                    }
                } else {
                    if (!cond.value || String(cond.value).trim() === '') {
                        alert(fallback(c.msgPleaseFixErrors));
                        return;
                    }
                }
                if (!cond.description || String(cond.description).trim() === '') {
                    alert(fallback(c.msgPleaseFixErrors));
                    return;
                }
            }
            this.isPreparing = true;
            this.uploadProgress = 0;
            const formData = new FormData(form);
            const conditionsArray = this.conditionsData.map(cond => ({
                name: cond.name,
                value: cond.field_type === 'dropdown_multi_select' ? cond.value : cond.value,
                description: cond.description
            }));
            formData.set('conditions', JSON.stringify(conditionsArray));
            try {
                const xhr = new XMLHttpRequest();
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) this.uploadProgress = Math.round((e.loaded / e.total) * 100);
                });
                xhr.addEventListener('load', async () => {
                    if (xhr.status === 200 || xhr.status === 201) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                if (response.needs_blockchain_signature && response.project_on_chain_id != null) {
                                    this.isPreparing = false;
                                    this.awaitingSigning = true;
                                    const Web3 = window.Web3Service;
                                    if (!Web3 || typeof Web3.submitBid !== 'function') {
                                        alert(fallback(c.msgWalletNotLoaded) || 'Wallet service not loaded. Please refresh the page and ensure MetaMask is installed.');
                                        this.awaitingSigning = false;
                                        return;
                                    }
                                    try {
                                        const { transactionHash } = await Web3.submitBid(
                                            response.project_on_chain_id,
                                            response.bid_hash,
                                            response.technical_hash,
                                            response.amount
                                        );
                                        this.awaitingSigning = false;
                                        this.isSubmitting = true;
                                        this.uploadProgress = 50;
                                        const cf = new FormData(form);
                                        cf.set('conditions', JSON.stringify(this.conditionsData.map(cond => ({ name: cond.name, value: cond.field_type === 'dropdown_multi_select' ? cond.value : cond.value, description: cond.description }))));
                                        cf.append('transaction_hash', transactionHash);
                                        cf.append('temp_key', response.temp_key || '');
                                        const confirmRes = await fetch(form.action, {
                                            method: 'POST',
                                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                                            body: cf
                                        });
                                        const confirmData = await confirmRes.json().catch(() => ({}));
                                        this.saveCompleted = true;
                                        this.isSubmitting = false;
                                        if (this.beforeUnloadHandler) window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                                        if (confirmRes.ok && confirmData.success) {
                                            setTimeout(() => { window.location.href = confirmData.redirect || response.redirect || c.redirectUrl || ''; }, 100);
                                            return;
                                        }
                                        this.isSubmitting = false;
                                        this.uploadProgress = 0;
                                        alert(fallback(confirmData.message || c.msgErrorOccurred));
                                    } catch (txErr) {
                                        let errMsg = c.msgErrorOccurred;
                                        if (txErr) {
                                            const errStr = (txErr.message || txErr.reason || txErr.errorMessage || String(txErr)).trim();
                                            if (c.contractErrors) {
                                                for (const [selector, msg] of Object.entries(c.contractErrors)) {
                                                    if (errStr.includes(selector)) {
                                                        errMsg = msg;
                                                        break;
                                                    }
                                                }
                                            }
                                            if (errMsg === c.msgErrorOccurred && errStr) {
                                                if (errStr.toLowerCase().includes('user rejected') || errStr.toLowerCase().includes('user denied') || errStr.toLowerCase().includes('rejected')) {
                                                    errMsg = '{{ translate("transaction_rejected_by_user") }}';
                                                } else if (errStr.toLowerCase().includes('insufficient funds') || errStr.toLowerCase().includes('insufficient balance')) {
                                                    errMsg = '{{ translate("insufficient_funds") }}';
                                                } else if (errStr.toLowerCase().includes('wrong network') || errStr.toLowerCase().includes('switch') || errStr.toLowerCase().includes('network')) {
                                                    errMsg = errStr;
                                                } else if (errStr.length > 0 && errStr.length < 200) {
                                                    errMsg = errStr;
                                                }
                                            }
                                        }
                                        alert(fallback(errMsg));
                                        this.awaitingSigning = false;
                                    }
                                    return;
                                }
                                this.isPreparing = false;
                                this.saveCompleted = true;
                                this.isSubmitting = false;
                                if (this.beforeUnloadHandler) window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                                setTimeout(() => { window.location.href = response.redirect || c.redirectUrl || ''; }, 100);
                            } else {
                                alert(fallback(response.message || c.msgErrorOccurred));
                                this.isPreparing = false;
                                this.uploadProgress = 0;
                            }
                        } catch (e) {
                            this.saveCompleted = true;
                            this.isPreparing = false;
                            this.isSubmitting = false;
                            if (this.beforeUnloadHandler) window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                            setTimeout(() => { window.location.href = c.redirectUrl || ''; }, 100);
                        }
                    } else if (xhr.status === 422) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            let errorMsg = '';
                            if (response.errors && typeof response.errors === 'object') {
                                const lines = [];
                                Object.keys(response.errors).forEach((field) => {
                                    const msgs = Array.isArray(response.errors[field]) ? response.errors[field] : [response.errors[field]];
                                    msgs.forEach((m) => lines.push(typeof m === 'string' ? m : field + ': ' + String(m)));
                                });
                                errorMsg = lines.join('\n');
                            }
                            if (!errorMsg && response.message) errorMsg = response.message;
                            if (!errorMsg) errorMsg = c.msgPleaseFixErrors;
                            alert(fallback(errorMsg));
                        } catch (e) {
                            alert(fallback(c.msgPleaseFixErrors));
                        }
                        this.isPreparing = false;
                        this.uploadProgress = 0;
                    } else {
                        let errMsg = c.msgErrorOccurred;
                        try {
                            const body = JSON.parse(xhr.responseText);
                            if (body && body.message) errMsg = body.message;
                            else if (body && body.errors && body.errors.error) {
                                const err = body.errors.error;
                                errMsg = Array.isArray(err) ? err[0] : err;
                            }
                        } catch (_) {}
                        alert(fallback(errMsg));
                        this.isPreparing = false;
                        this.uploadProgress = 0;
                    }
                });
                xhr.addEventListener('error', () => {
                    alert(fallback(c.msgErrorOccurred));
                    this.isPreparing = false;
                    this.uploadProgress = 0;
                });
                xhr.addEventListener('abort', () => {
                    this.isPreparing = false;
                    this.uploadProgress = 0;
                });
                xhr.open('POST', form.action);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.send(formData);
            } catch (error) {
                console.error('Error:', error);
                alert(fallback(c.msgErrorOccurred));
                this.isPreparing = false;
                this.uploadProgress = 0;
            }
        },
        submitForm(event) {
            event.preventDefault();
            this.requestSubmit(event);
        }
    }));
});
</script>
@endpush
@endsection


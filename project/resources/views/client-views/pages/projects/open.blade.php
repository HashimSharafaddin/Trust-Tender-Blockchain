@extends('layouts.client')

@push('scripts')
<script>
document.addEventListener('alpine:init', function() {
    Alpine.data('openProjectForm', function(initialConfig) {
        return {
            config: (initialConfig && typeof initialConfig === 'object') ? initialConfig : {},
            chainDeadlineTs: null,
            chainNowTs: null,
            projectTitle: '',
            projectDescription: '',
            projectAttachmentUrls: [],
            web3ScriptUrl: null,
            projectOnChainId: 0,
            _tick: null,
            confirmOpen: true,
            isOpening: false,
            awaitingSigning: false,
            isSaving: false,
            errorMessage: '',
            init() {
                var el = this.$el;
                var attr = el && el.getAttribute && el.getAttribute('data-open-project-config');
                if ((!this.config || Object.keys(this.config).length === 0) && attr) {
                    try {
                        this.config = JSON.parse(attr);
                    } catch (e) {
                        this.config = {};
                    }
                }
                this.chainDeadlineTs = this.config.chainDeadlineTs || null;
                this.chainNowTs = this.config.chainNowTs || null;
                this.projectTitle = this.config.projectTitle || '';
                this.projectDescription = this.config.projectDescription || '';
                this.projectAttachmentUrls = Array.isArray(this.config.projectAttachmentUrls) ? this.config.projectAttachmentUrls : [];
                this.web3ScriptUrl = this.config.web3ScriptUrl || null;
                this.projectOnChainId = this.config.projectOnChainId || 0;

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
            async openProject() {
                if (this.isOpening) return;
                if (!this.canOpenOnChainTime) {
                    this.errorMessage = '{{ translate('deadline_not_passed') }}';
                    return;
                }
                let Web3 = window.Web3Service;
                // Check for the combined function (new) - single transaction
                if (!Web3 || typeof Web3.openProjectAndSelectWinner !== 'function') {
                    for (let w = 0; w < 15; w++) {
                        await new Promise((r) => setTimeout(r, 200));
                        if (window.Web3Service && typeof window.Web3Service.openProjectAndSelectWinner === 'function') {
                            Web3 = window.Web3Service;
                            break;
                        }
                    }
                }
                if ((!Web3 || typeof Web3.openProjectAndSelectWinner !== 'function') && this.web3ScriptUrl) {
                    try {
                        await new Promise((resolve, reject) => {
                            const s = document.createElement('script');
                            s.type = 'module';
                            s.src = this.web3ScriptUrl;
                            s.onload = () => setTimeout(resolve, 150);
                            s.onerror = reject;
                            document.head.appendChild(s);
                        });
                        if (window.Web3Service && typeof window.Web3Service.openProjectAndSelectWinner === 'function') {
                            Web3 = window.Web3Service;
                        }
                    } catch (e) {}
                }
                if (!Web3 || typeof Web3.openProjectAndSelectWinner !== 'function') {
                    this.errorMessage = '{{ translate('wallet_service_not_loaded') }}';
                    return;
                }
                this.isOpening = true;
                this.awaitingSigning = true;
                this.isSaving = false;
                this.errorMessage = '';

                const projectOnChainId = this.projectOnChainId || 0;
                const form = this.$refs.form;

                try {
                    const projectInfoHash = await Web3.hashProjectInfo(
                        this.projectTitle,
                        this.projectDescription,
                        this.projectAttachmentUrls
                    );
                    // Single transaction: open project AND select winner
                    const result = await Web3.openProjectAndSelectWinner(projectOnChainId, projectInfoHash);
                    this.awaitingSigning = false;
                    this.isSaving = true;
                    const formData = new FormData(form);
                    // Send single transaction hash (combined open + select winner)
                    formData.append('transaction_hash', result.transactionHash);

                    const resp = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        body: formData
                    });
                    const isJson = (resp.headers.get('content-type') || '').includes('application/json');
                    const payload = isJson ? await resp.json() : null;

                    if (resp.ok && payload && payload.success) {
                        window.location.href = payload.redirect || '{{ route('client.projects.show', $project->id) }}';
                        return;
                    }
                    if (payload && (payload.message || payload.errors)) {
                        let msg = payload.message || '{{ translate('error_occurred') }}';
                        if (payload.errors) {
                            const lines = [msg];
                            Object.keys(payload.errors).forEach((field) => {
                                const msgs = Array.isArray(payload.errors[field]) ? payload.errors[field] : [payload.errors[field]];
                                msgs.forEach((m) => lines.push(`${field}: ${m}`));
                            });
                            msg = lines.join('\n');
                        }
                        this.errorMessage = msg;
                    } else {
                        this.errorMessage = '{{ translate('error_occurred') }}';
                    }
                } catch (e) {
                    this.errorMessage = (e && e.message) ? e.message : '{{ translate('error_occurred') }}';
                } finally {
                    this.awaitingSigning = false;
                    this.isSaving = false;
                    this.isOpening = false;
                }
            }
        };
    });
});
</script>
@endpush

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('open_tender')" />

        @php
            $web3ScriptUrl = null;
            if (class_exists(\Illuminate\Support\Facades\Vite::class)) {
                try {
                    $web3ScriptUrl = \Illuminate\Support\Facades\Vite::asset('resources/js/web3-global.js');
                } catch (\Throwable $e) {
                    $web3ScriptUrl = null;
                }
            }
            $openProjectConfig = [
                'chainDeadlineTs' => $blockchainDeadlineTs ?? null,
                'chainNowTs' => $blockchainNowTs ?? null,
                'projectTitle' => $project->title ?? '',
                'projectDescription' => $project->description ?? '',
                'projectAttachmentUrls' => $projectAttachmentUrls ?? [],
                'web3ScriptUrl' => $web3ScriptUrl,
                'projectOnChainId' => (int) ($project->on_chain_id ?: $project->id),
            ];
        @endphp

        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]"
             data-open-project-config="{{ e(json_encode($openProjectConfig)) }}"
             x-data='openProjectForm(@json($openProjectConfig))'
             x-init="init()">

        <p class="text-sm text-gray-700 dark:text-gray-300">
            {{ translate('please_wait_do_not_close') }}
        </p>

        <div x-show="chainDeadlineTs && chainNowTs" x-cloak class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
            <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ translate('blockchain_deadline') }}: <span class="font-mono" x-text="chainDeadlineTs"></span>
            </p>
            <p class="text-sm text-gray-800 dark:text-white/90">
                {{ translate('opens_in') }}: <span class="font-semibold" x-text="formatRemaining()"></span>
            </p>
        </div>

        <form x-ref="form"
              action="{{ route('client.projects.open', $project->id) }}"
              method="POST"
              class="mt-4"
              @submit.prevent="confirmOpen = true">
            @csrf
            <button type="submit"
                :disabled="!canOpenOnChainTime"
                class="flex items-center justify-center rounded-lg bg-blue-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-blue-600">
                {{ translate('open_tender') }}
            </button>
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
                    {{ translate('confirm_open_project') }}
                </p>

                <div class="mt-6 flex gap-3 justify-end">
                    <a href="{{ route('client.projects.show', $project->id) }}"
                       class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                        {{ translate('cancel') }}
                    </a>
                    <button type="button"
                            @click="confirmOpen = false; openProject()"
                            class="flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                        {{ translate('confirm') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Progress / Error Modal: please sign first, then completing -->
        <div x-show="isOpening || errorMessage"
             x-cloak
             class="fixed inset-0 z-[999999] flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="rounded-2xl border border-gray-200 bg-white p-8 dark:border-gray-800 dark:bg-gray-900 max-w-md w-full mx-4">
                <div class="text-center">
                    <template x-if="isOpening">
                        <div>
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
                                x-text="awaitingSigning ? '{{ translate('please_sign_in_wallet') }}' : (isSaving ? '{{ translate('completing') }}' : '{{ translate('opening_project') }}')"></h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400" x-show="awaitingSigning">{{ translate('please_sign_in_wallet_desc') }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400" x-show="!awaitingSigning">{{ translate('please_wait_do_not_close') }}</p>
                        </div>
                    </template>

                    <template x-if="!isOpening && errorMessage">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
                                {{ translate('error_occurred') }}
                            </h3>
                            <pre class="text-left whitespace-pre-wrap text-sm text-red-600 dark:text-red-400 bg-gray-50 dark:bg-gray-800 rounded-lg p-3 mb-4" x-text="errorMessage"></pre>
                            <div class="flex gap-3">
                                <a href="{{ route('client.projects.show', $project->id) }}"
                                   class="flex-1 flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                                    {{ translate('back') }}
                                </a>
                                <button type="button"
                                        @click="errorMessage = ''; confirmOpen = true"
                                        class="flex-1 flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                                    {{ translate('try_again') }}
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection


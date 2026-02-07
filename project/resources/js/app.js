// Load Web3Service first so it is available before Alpine/components that need it (e.g. open tender page)
import './web3-global.js';

import './bootstrap';
import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';

// flatpickr
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;
window.flatpickr = flatpickr;

// Store for registration: wrong network / duplicate wallet – used to disable Register button
Alpine.store('registrationWallet', {
    wrongNetwork: false,
    expectedNetworkName: '',
    duplicateWallet: false,
    duplicateMessage: '',
});

// Wallet connect for registration (Client & Contractor) – Connect Wallet + network validation + duplicate check
Alpine.data('walletConnect', () => ({
    connected: false,
    address: '',
    connecting: false,
    networkError: null,
    configUrl: '/api/blockchain-config',
    checkWalletUrl: '/api/check-wallet',
    get shortAddress() {
        if (!this.address) return '';
        return this.address.slice(0, 6) + '...' + this.address.slice(-4);
    },
    init() {
        const fromDataAttr = (this.$el && this.$el.dataset && this.$el.dataset.walletType) || '';
        const form = this.$el && this.$el.closest ? this.$el.closest('form') : null;
        const formId = (form && form.id) ? form.id : '';
        const formAction = (form && form.action) ? form.action : '';
        if (formId.includes('contractor') || (typeof formAction === 'string' && formAction.includes('contractor'))) {
            this.walletType = 'contractor';
        } else if (fromDataAttr === 'contractor' || fromDataAttr === 'client') {
            this.walletType = fromDataAttr;
        } else {
            this.walletType = fromDataAttr || 'client';
        }
        const store = Alpine.store('registrationWallet');
        if (store) {
            store.wrongNetwork = false;
            store.duplicateWallet = false;
            store.duplicateMessage = '';
        }
        if (window.ethereum) {
            window.ethereum.on('chainChanged', () => {
                if (this.connected && this.address) this.revalidateNetwork();
            });
        }
    },
    async revalidateNetwork() {
        const Web3 = window.Web3Service;
        if (!Web3) return;
        try {
            const cfg = await Web3.getBlockchainConfig(this.configUrl);
            if (!cfg || !cfg.enabled) return;
            const check = await Web3.validateNetwork(cfg);
            const store = Alpine.store('registrationWallet');
            const warningText = 'Warning: Your wallet is connected to the wrong network. Please switch to ' + (cfg.networkName || 'the required network') + ' to proceed.';
            if (!check.ok) {
                this.networkError = warningText;
                if (store) {
                    store.wrongNetwork = true;
                    store.expectedNetworkName = cfg.networkName || '';
                }
            } else {
                this.networkError = null;
                if (store) store.wrongNetwork = false;
            }
        } catch (e) {
            this.networkError = null;
            if (Alpine.store('registrationWallet')) Alpine.store('registrationWallet').wrongNetwork = false;
        }
    },
    async checkDuplicateWallet(addr) {
        if (!addr || typeof addr !== 'string') return;
        const store = Alpine.store('registrationWallet');
        if (store) {
            store.duplicateWallet = false;
            store.duplicateMessage = '';
        }
        try {
            const type = this.walletType || 'client';
            const url = this.checkWalletUrl + '?address=' + encodeURIComponent(addr) + '&type=' + encodeURIComponent(type);
            const res = await fetch(url);
            const data = await res.json().catch(() => ({}));
            if (data.available === false && data.message) {
                if (store) {
                    store.duplicateWallet = true;
                    store.duplicateMessage = data.message;
                }
            }
        } catch (e) {
            if (store) {
                store.duplicateWallet = false;
                store.duplicateMessage = '';
            }
        }
    },
    async connect() {
        const Web3 = window.Web3Service;
        if (!Web3) {
            alert('Web3 is not loaded. Please refresh the page.');
            return;
        }
        this.connecting = true;
        this.networkError = null;
        const store = Alpine.store('registrationWallet');
        if (store) {
            store.wrongNetwork = false;
            store.duplicateWallet = false;
            store.duplicateMessage = '';
        }
        try {
            const cfg = await Web3.getBlockchainConfig(this.configUrl);
            if (!cfg || !cfg.enabled) {
                alert('Blockchain is disabled.');
                return;
            }
            const addr = await Web3.connectWallet();
            this.address = addr;
            this.connected = true;
            const input = this.$el.querySelector('input[name="evm_address"]') || document.getElementById('evm_address');
            if (input) input.value = addr;
            const check = await Web3.validateNetwork(cfg);
            const warningText = 'Warning: Your wallet is connected to the wrong network. Please switch to ' + (cfg.networkName || 'the required network') + ' to proceed.';
            if (!check.ok) {
                this.networkError = warningText;
                if (store) {
                    store.wrongNetwork = true;
                    store.expectedNetworkName = cfg.networkName || '';
                }
            } else {
                this.networkError = null;
                if (store) store.wrongNetwork = false;
            }
            await this.checkDuplicateWallet(addr);
        } catch (e) {
            alert(e.message || 'Failed to connect wallet');
        } finally {
            this.connecting = false;
        }
    },
}));

Alpine.data('projectForm', () => ({
    isSubmitting: false,
    isPreparing: false,
    awaitingSigning: false,
    uploadProgress: 0,
    selectedFiles: [],
    saveCompleted: false,
    beforeUnloadHandler: null,
    conditionsData: [],
    addedConditions: [],
    conditionSearchOpen: false,
    conditionSearchQuery: '',
    availableConditions: [],
    majorsData: [],
    categoriesData: [],
    selectedMajor: '',
    selectedCategory: '',
    selectedSubCategory: '',
    hydrateFromPayload(payload) {
        if (!payload || typeof payload !== 'object') return;
        this.conditionsData = Array.isArray(payload.conditions) ? payload.conditions : [];
        this.majorsData = Array.isArray(payload.majors) ? payload.majors : [];
        this.categoriesData = Array.isArray(payload.categories) ? payload.categories : [];
        this.selectedMajor = payload.selectedMajor || this.selectedMajor || '';
        this.selectedCategory = payload.selectedCategory || this.selectedCategory || '';
        this.selectedSubCategory = payload.selectedSubCategory || this.selectedSubCategory || '';
    },
    loadInitialData() {
        let payload = null;
        const dataAttr = this.$el && this.$el.dataset ? this.$el.dataset.projectForm : null;
        if (dataAttr) {
            try {
                payload = JSON.parse(dataAttr);
            } catch (e) {
                payload = null;
            }
        }
        if (!payload && window.projectFormData) {
            payload = window.projectFormData;
        }
        if (payload) {
            this.hydrateFromPayload(payload);
        }
    },
    majorSearchOpen: false,
    majorSearchQuery: '',
    categorySearchOpen: false,
    categorySearchQuery: '',
    subCategorySearchOpen: false,
    subCategorySearchQuery: '',
    availableMajors: [],
    availableCategories: [],
    availableSubCategories: [],
    updateAvailableConditions() {
        if (!this.selectedMajor) {
            this.availableConditions = [];
            return;
        }
        const addedNames = this.addedConditions.map(c => c.name);
        const query = this.conditionSearchQuery.toLowerCase();
        this.availableConditions = this.conditionsData.filter(c =>
            c.major === this.selectedMajor &&
            !addedNames.includes(c.name) &&
            (query === '' ||
                (c.display_name && c.display_name.toLowerCase().includes(query)) ||
                (c.name && c.name.toLowerCase().includes(query)) ||
                (c.display_hint && c.display_hint.toLowerCase().includes(query)) ||
                (c.field_hint && c.field_hint.toLowerCase().includes(query)))
        );
    },
    addCondition(condition) {
        if (!this.selectedMajor) {
            alert(window.projectFormTranslations?.pleaseSelectMajorFirst || 'Please select major first.');
            return;
        }
        if (this.addedConditions.some(c => c.name === condition.name)) {
            alert(window.projectFormTranslations?.conditionAlreadyAdded || 'Condition already added.');
            return;
        }
        const newCondition = {
            ...condition,
            value: condition.field_type === 'dropdown_multi_select' ? [] : '',
            description: '',
            multiSelectOpen: false
        };
        this.addedConditions.push(newCondition);
        this.conditionSearchQuery = '';
        this.conditionSearchOpen = false;
        this.updateAvailableConditions();
    },
    removeCondition(index) {
        this.addedConditions.splice(index, 1);
        this.updateAvailableConditions();
    },
    getInputType(dataType) {
        if (dataType === 'decimal' || dataType === 'number') {
            return 'number';
        } else if (dataType === 'date') {
            return 'date';
        }
        return 'text';
    },
    getInputStep(dataType) {
        if (dataType === 'decimal') {
            return '0.01';
        } else if (dataType === 'number') {
            return '1';
        }
        return null;
    },
    getOptionDisplayName(condition, valueName) {
        if (!condition.options) return valueName;
        const option = condition.options.find(opt => opt.name === valueName);
        return option ? (option.display_name || option.name) : valueName;
    },
    updateAvailableMajors() {
        const query = this.majorSearchQuery.toLowerCase();
        this.availableMajors = this.majorsData.filter(major =>
            query === '' ||
            (major.display_name && major.display_name.toLowerCase().includes(query)) ||
            (major.name && major.name.toLowerCase().includes(query))
        );
    },
    updateAvailableCategories() {
        if (!this.selectedMajor) {
            this.availableCategories = [];
            this.availableSubCategories = [];
            this.selectedCategory = '';
            this.selectedSubCategory = '';
            return;
        }
        const query = this.categorySearchQuery.toLowerCase();
        const filtered = this.categoriesData.filter(cat => cat.major === this.selectedMajor);
        this.availableCategories = filtered.filter(cat =>
            query === '' ||
            (cat.display_name && cat.display_name.toLowerCase().includes(query)) ||
            (cat.name && cat.name.toLowerCase().includes(query))
        );
        if (this.selectedCategory) {
            const currentCategory = this.categoriesData.find(cat => cat.name === this.selectedCategory);
            if (!currentCategory || currentCategory.major !== this.selectedMajor) {
                this.selectedCategory = '';
                this.selectedSubCategory = '';
                this.updateAvailableSubCategories();
            }
        }
    },
    updateAvailableSubCategories() {
        if (!this.selectedCategory) {
            this.availableSubCategories = [];
            this.selectedSubCategory = '';
            return;
        }
        const query = this.subCategorySearchQuery.toLowerCase();
        const category = this.categoriesData.find(cat => cat.name === this.selectedCategory);
        if (category && category.sub_cat) {
            this.availableSubCategories = category.sub_cat.filter(subCat =>
                query === '' ||
                (subCat.display_name && subCat.display_name.toLowerCase().includes(query)) ||
                (subCat.name && subCat.name.toLowerCase().includes(query))
            );
        } else {
            this.availableSubCategories = [];
        }
    },
    selectMajor(major) {
        this.selectedMajor = major.name;
        this.majorSearchQuery = '';
        this.majorSearchOpen = false;
        this.updateAvailableCategories();
    },
    selectCategory(category) {
        this.selectedCategory = category.name;
        this.categorySearchQuery = '';
        this.categorySearchOpen = false;
        this.selectedSubCategory = '';
        this.updateAvailableSubCategories();
    },
    selectSubCategory(subCategory) {
        this.selectedSubCategory = subCategory.name;
        this.subCategorySearchQuery = '';
        this.subCategorySearchOpen = false;
    },
    getSelectedMajorDisplayName() {
        if (!this.selectedMajor) return '';
        const major = this.majorsData.find(m => m.name === this.selectedMajor);
        return major ? (major.display_name || major.name) : this.selectedMajor;
    },
    getSelectedCategoryDisplayName() {
        if (!this.selectedCategory) return '';
        const category = this.categoriesData.find(c => c.name === this.selectedCategory);
        return category ? (category.display_name || category.name) : this.selectedCategory;
    },
    getSelectedSubCategoryDisplayName() {
        if (!this.selectedSubCategory || !this.selectedCategory) return '';
        const category = this.categoriesData.find(c => c.name === this.selectedCategory);
        if (category && category.sub_cat) {
            const subCat = category.sub_cat.find(sc => sc.name === this.selectedSubCategory);
            return subCat ? (subCat.display_name || subCat.name) : this.selectedSubCategory;
        }
        return this.selectedSubCategory;
    },
    init() {
        this.loadInitialData();
        window.addEventListener('project-form-data-ready', () => {
            if (window.projectFormData) {
                this.hydrateFromPayload(window.projectFormData);
                this.updateAvailableMajors();
                this.updateAvailableCategories();
                this.updateAvailableSubCategories();
                this.updateAvailableConditions();
            }
        });
        this.beforeUnloadHandler = (e) => {
            if (this.isSubmitting && !this.saveCompleted) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        };
        window.addEventListener('beforeunload', this.beforeUnloadHandler);

        this.updateAvailableConditions();
        this.updateAvailableMajors();
        if (this.selectedMajor) {
            this.updateAvailableCategories();
            this.updateAvailableConditions();
        }
        if (this.selectedCategory) {
            this.updateAvailableSubCategories();
        }
        this.$watch('majorSearchQuery', () => this.updateAvailableMajors());
        this.$watch('categorySearchQuery', () => this.updateAvailableCategories());
        this.$watch('subCategorySearchQuery', () => this.updateAvailableSubCategories());
        this.$watch('selectedMajor', () => {
            this.updateAvailableCategories();
            this.updateAvailableConditions();
        });
        this.$watch('selectedCategory', () => this.updateAvailableSubCategories());
    },
    handleFileSelect(event) {
        const files = Array.from(event.target.files);
        files.forEach(file => {
            const exists = this.selectedFiles.some(f => f.name === file.name && f.size === file.size);
            if (!exists) {
                this.selectedFiles.push(file);
            }
        });
        this.updateFileInput();
    },
    updateFileInput() {
        const input = document.getElementById('attachments');
        if (!input) return;
        const dt = new DataTransfer();
        this.selectedFiles.forEach(file => dt.items.add(file));
        input.files = dt.files;
    },
    removeFile(index) {
        this.selectedFiles.splice(index, 1);
        this.updateFileInput();
    },
    async submitForm(event) {
        event.preventDefault();
        if (this.isSubmitting) return;

        if (this.addedConditions.length < 3) {
            alert(window.projectFormTranslations?.minimumThreeConditions || 'Minimum three conditions required.');
            return;
        }

        for (let i = 0; i < this.addedConditions.length; i++) {
            const cond = this.addedConditions[i];
            if (cond.field_type === 'dropdown_multi_select') {
                if (!cond.value || cond.value.length === 0) {
                    alert(window.projectFormTranslations?.pleaseFixErrors || 'Please fix errors.');
                    return;
                }
            } else {
                if (!cond.value || cond.value.trim() === '') {
                    alert(window.projectFormTranslations?.pleaseFixErrors || 'Please fix errors.');
                    return;
                }
            }
            if (!cond.description || cond.description.trim() === '') {
                alert(window.projectFormTranslations?.pleaseFixErrors || 'Please fix errors.');
                return;
            }
        }

        this.isPreparing = true;
        this.uploadProgress = 0;

        const form = event.target;
        // First request must go to prepare (form action is prepare so first XHR always hits it)
        const prepareUrl = (form.action || '').trim() || window.projectFormRoutes?.prepare;
        const storeUrl = (form.dataset && form.dataset.storeUrl) || window.projectFormRoutes?.store || (form.action || '').replace(/\/prepare\/?$/, '/store');

        const buildFormData = () => {
            const fd = new FormData(form);
            const conditionsArray = this.addedConditions.map(cond => ({
                name: cond.name,
                value: cond.field_type === 'dropdown_multi_select' ? cond.value : cond.value,
                description: cond.description
            }));
            fd.set('conditions', JSON.stringify(conditionsArray));
            fd.set('condition_fields', JSON.stringify(this.addedConditions.map(cond => cond.name)));
            fd.delete('attachments[]');
            if (this.selectedFiles.length > 0) {
                this.selectedFiles.forEach(file => fd.append('attachments[]', file));
            } else {
                const fileInput = document.getElementById('attachments');
                if (fileInput && fileInput.files.length > 0) {
                    for (let i = 0; i < fileInput.files.length; i++) {
                        fd.append('attachments[]', fileInput.files[i]);
                    }
                }
            }
            return fd;
        };

        const formData = buildFormData();

        try {
            const xhr = new XMLHttpRequest();

            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable) {
                    this.uploadProgress = Math.round((e.loaded / e.total) * 100);
                }
            });

            xhr.addEventListener('load', async () => {
                if (xhr.status === 200 || xhr.status === 201) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            if (response.needs_blockchain_signature && response.project_id != null) {
                                this.isPreparing = false;
                                this.awaitingSigning = true;
                                const Web3 = window.Web3Service;
                                if (!Web3) {
                                    alert('Please sign in to your wallet (MetaMask) to proceed.');
                                    this.awaitingSigning = false;
                                    return;
                                }
                                try {
                                    const title = (form.querySelector('input[name=\"title\"]') || {}).value || '';
                                    const description = (form.querySelector('textarea[name=\"description\"]') || {}).value || '';
                                    const attachmentUrls = Array.isArray(response.attachment_urls) ? response.attachment_urls : [];
                                    const projectInfoHash = await Web3.hashProjectInfo(title, description, attachmentUrls);
                                    const { transactionHash } = await Web3.createProject(
                                        response.project_id,
                                        response.client_evm_address,
                                        response.deadline_ts,
                                        response.min_amount,
                                        response.max_amount,
                                        projectInfoHash,
                                    );
                                    this.awaitingSigning = false;
                                    this.isSubmitting = true;
                                    this.uploadProgress = 0;
                                    const storeFormData = buildFormData();
                                    storeFormData.append('project_id', String(response.project_id));
                                    storeFormData.append('transaction_hash', transactionHash);
                                    storeFormData.append('project_info_hash', projectInfoHash);
                                    if (response.attachment_temp_key) {
                                        storeFormData.append('attachment_temp_key', response.attachment_temp_key);
                                    }
                                    const storeUrlForConfirm = (window.projectFormRoutes && window.projectFormRoutes.store) || (form.dataset && form.dataset.storeUrl) || (form.action || '').replace(/\/prepare\/?$/, '/store');
                                    if (!storeUrlForConfirm || storeUrlForConfirm.indexOf('/store') === -1) {
                                        this.isSubmitting = false;
                                        alert(window.projectFormTranslations?.errorOccurred || 'Error: store URL not configured.');
                                        return;
                                    }
                                    const storeXhr = new XMLHttpRequest();
                                    storeXhr.upload.addEventListener('progress', (e) => {
                                        if (e.lengthComputable) {
                                            this.uploadProgress = Math.round((e.loaded / e.total) * 100);
                                        }
                                    });
                                    storeXhr.addEventListener('load', () => {
                                        this.isSubmitting = false;
                                        if (storeXhr.status === 200 || storeXhr.status === 201) {
                                            try {
                                                const storeRes = JSON.parse(storeXhr.responseText);
                                                if (storeRes.needs_blockchain_signature) {
                                                    alert(window.projectFormTranslations?.errorOccurred || 'Error: request was sent to the wrong endpoint. Please try again.');
                                                    return;
                                                }
                                                this.saveCompleted = true;
                                                if (this.beforeUnloadHandler) {
                                                    window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                                                }
                                                setTimeout(() => {
                                                    window.location.href = storeRes.redirect || response.redirect || window.projectFormRoutes?.projectsList;
                                                }, 100);
                                            } catch (e2) {
                                                alert(window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                                            }
                                        } else {
                                            try {
                                                const errRes = JSON.parse(storeXhr.responseText);
                                                alert(errRes.message || window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                                            } catch (e2) {
                                                alert(window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                                            }
                                        }
                                    });
                                    storeXhr.addEventListener('error', () => {
                                        this.isSubmitting = false;
                                        alert(window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                                    });
                                    storeXhr.open('POST', storeUrlForConfirm);
                                    storeXhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                                    storeXhr.send(storeFormData);
                                } catch (txErr) {
                                    alert(txErr.message || window.projectFormTranslations?.errorOccurred || 'Blockchain transaction failed.');
                                    this.awaitingSigning = false;
                                }
                                return;
                            }
                            this.isPreparing = false;
                            this.saveCompleted = true;
                            this.isSubmitting = false;
                            if (this.beforeUnloadHandler) {
                                window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                            }
                            setTimeout(() => {
                                window.location.href = response.redirect || window.projectFormRoutes?.projectsList;
                            }, 100);
                        } else {
                            alert(response.message || window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                            this.isPreparing = false;
                            this.uploadProgress = 0;
                        }
                    } catch (e) {
                        this.saveCompleted = true;
                        this.isPreparing = false;
                        this.isSubmitting = false;
                        if (this.beforeUnloadHandler) {
                            window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                        }
                        setTimeout(() => {
                            window.location.href = window.projectFormRoutes?.projectsList;
                        }, 100);
                    }
                } else if (xhr.status === 422) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.errors) {
                            let errorMsg = window.projectFormTranslations?.pleaseFixErrors || 'Please fix errors.';
                            if (response.message) {
                                errorMsg = response.message;
                            }

                            const lines = [errorMsg];
                            Object.keys(response.errors).forEach((field) => {
                                const msgs = Array.isArray(response.errors[field]) ? response.errors[field] : [response.errors[field]];
                                msgs.forEach((m) => lines.push(`${field}: ${m}`));
                            });

                            alert(lines.join("\n"));
                        }
                    } catch (e) {
                        alert(window.projectFormTranslations?.pleaseFixErrors || 'Please fix errors.');
                    }
                    this.isPreparing = false;
                    this.uploadProgress = 0;
                } else {
                    alert(window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                    this.isPreparing = false;
                    this.uploadProgress = 0;
                }
            });

            xhr.addEventListener('error', () => {
                alert(window.projectFormTranslations?.errorOccurred || 'Error occurred.');
                this.isPreparing = false;
                this.uploadProgress = 0;
            });

            xhr.addEventListener('abort', () => {
                this.isPreparing = false;
                this.uploadProgress = 0;
            });

            xhr.open('POST', prepareUrl);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.send(formData);
        } catch (error) {
            console.error('Error:', error);
            alert(window.projectFormTranslations?.errorOccurred || 'Error occurred.');
            this.isPreparing = false;
            this.uploadProgress = 0;
        }
    }
}));

Alpine.start();

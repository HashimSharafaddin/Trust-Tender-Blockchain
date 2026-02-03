@extends('layouts.client')

@push('scripts')
    <script>
        window.projectFormData = {
            conditions: @json($conditions ?? []),
            majors: @json($majors ?? []),
            categories: @json($categories ?? []),
            selectedMajor: '{{ old('major') ?? '' }}',
            selectedCategory: '{{ old('category') ?? '' }}',
            selectedSubCategory: '{{ old('sub_category') ?? '' }}'
        };
        window.projectFormTranslations = {
            pleaseSelectMajorFirst: {{ json_encode(translate('please_select_major_first')) }},
            conditionAlreadyAdded: {{ json_encode(translate('condition_already_added')) }},
            minimumThreeConditions: {{ json_encode(translate('minimum_three_conditions_required')) }},
            pleaseFixErrors: {{ json_encode(translate('please_fix_errors')) }},
            errorOccurred: {{ json_encode(translate('error_occurred')) }}
        };
        window.projectFormRoutes = {
            projectsList: {{ json_encode(route('client.projects.list')) }},
            prepare: {{ json_encode(route('client.projects.prepare')) }},
            store: {{ json_encode(route('client.projects.store')) }}
        };
        document.dispatchEvent(new CustomEvent('project-form-data-ready'));
    </script>
@endpush

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('create_project')" />
    
    @php
        $projectFormPayload = [
            'conditions' => $conditions ?? [],
            'majors' => $majors ?? [],
            'categories' => $categories ?? [],
            'selectedMajor' => old('major') ?? '',
            'selectedCategory' => old('category') ?? '',
            'selectedSubCategory' => old('sub_category') ?? '',
        ];
    @endphp
    <div class="space-y-6"
         x-data="projectForm()"
         data-project-form='@json($projectFormPayload)'>
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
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
                            x-text="awaitingSigning ? '{{ translate('please_sign_in_wallet') ?? 'Please sign the transaction in your wallet' }}' : (isSubmitting ? '{{ translate('saving_project') }}' : '{{ translate('preparing_project') ?? 'Preparing project...' }}')"></h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4" x-show="!awaitingSigning"
                            x-text="isSubmitting ? '{{ translate('please_wait_do_not_close') }}' : '{{ translate('please_wait_do_not_close') }}'"></p>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4" x-show="awaitingSigning">
                            {{ translate('please_sign_in_wallet_desc') ?? 'Your wallet (e.g. MetaMask) will open. Approve the transaction to register the project on the blockchain.' }}
                        </p>
                        <!-- Progress Bar (only when saving) -->
                        <template x-if="isSubmitting">
                            <div class="mt-2">
                                <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 mb-2">
                                    <div class="bg-brand-500 h-2.5 rounded-full transition-all duration-300" 
                                         :style="'width: ' + uploadProgress + '%'"></div>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400" x-text="uploadProgress + '%'"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('client.projects.prepare') }}" enctype="multipart/form-data" data-store-url="{{ route('client.projects.store') }}" @submit="submitForm($event)">
                @csrf
                
                <div class="space-y-5">
                    <!-- Title -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('project_title') }}<span class="text-error-500">*</span>
                        </label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" 
                            placeholder="{{ translate('enter_project_title') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('title') border-error-500 @enderror" 
                            required />
                        @error('title')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('description') }}
                        </label>
                        <textarea id="description" name="description" rows="4" 
                            placeholder="{{ translate('enter_description') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Major -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('major') }}
                        </label>
                        <div class="relative" @click.away="majorSearchOpen = false">
                            <div @click="if (addedConditions.length === 0) { majorSearchOpen = !majorSearchOpen; if (!majorSearchOpen && selectedMajor) majorSearchQuery = ''; }"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 cursor-pointer flex items-center justify-between"
                                :class="addedConditions.length > 0 ? 'opacity-50 cursor-not-allowed' : ''">
                                <input type="text" 
                                    x-model="majorSearchQuery"
                                    @input="updateAvailableMajors()"
                                    @click.stop="if (addedConditions.length === 0) { majorSearchOpen = true; if (selectedMajor) majorSearchQuery = ''; }"
                                    :placeholder="selectedMajor && !majorSearchOpen ? getSelectedMajorDisplayName() : '{{ translate('select_major') }}'"
                                    :value="selectedMajor && !majorSearchOpen ? getSelectedMajorDisplayName() : majorSearchQuery"
                                    @focus="if (addedConditions.length === 0) { majorSearchOpen = true; if (selectedMajor) majorSearchQuery = ''; }"
                                    class="w-full bg-transparent border-0 outline-0 focus:outline-0 cursor-pointer"
                                    :readonly="addedConditions.length > 0"
                                />
                                <input type="hidden" name="major" :value="selectedMajor" />
                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400"
                                    :class="majorSearchOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                            <div x-show="majorSearchOpen && addedConditions.length === 0" 
                                x-cloak
                                class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
                                style="max-height: 16rem">
                                <div class="overflow-y-auto" style="max-height: 16rem">
                                    <template x-for="major in availableMajors" :key="major.name">
                                        <div @click="selectMajor(major)"
                                            class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                            <div class="font-medium text-gray-800 dark:text-white/90" x-text="major.display_name || major.name"></div>
                                        </div>
                                    </template>
                                    <div x-show="availableMajors.length === 0" class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        {{ translate('no_majors_available') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @error('major')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                        <p x-show="addedConditions.length > 0" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ translate('cannot_change_major_with_conditions') }}
                        </p>
                    </div>

                    <!-- Category -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('category') }}
                        </label>
                        <div class="relative" @click.away="categorySearchOpen = false">
                            <div @click="if (selectedMajor) { categorySearchOpen = !categorySearchOpen; }"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 cursor-pointer flex items-center justify-between"
                                :class="!selectedMajor ? 'opacity-50 cursor-not-allowed' : ''">
                                <input type="text" 
                                    x-model="categorySearchQuery"
                                    @input="updateAvailableCategories()"
                                    @click.stop="if (selectedMajor) { categorySearchOpen = true; }"
                                    @focus="if (selectedMajor) { categorySearchOpen = true; }"
                                    :placeholder="selectedCategory ? getSelectedCategoryDisplayName() : '{{ translate('select_category') }}'"
                                    :value="selectedCategory ? getSelectedCategoryDisplayName() : ''"
                                    class="w-full bg-transparent border-0 outline-0 focus:outline-0 cursor-pointer"
                                    :readonly="!selectedMajor"
                                />
                                <input type="hidden" name="category" :value="selectedCategory" />
                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400"
                                    :class="categorySearchOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                            <div x-show="categorySearchOpen && selectedMajor" 
                                x-cloak
                                class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
                                style="max-height: 16rem">
                                <div class="overflow-y-auto" style="max-height: 16rem">
                                    <template x-for="category in availableCategories" :key="category.name">
                                        <div @click="selectCategory(category)"
                                            class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                            <div class="font-medium text-gray-800 dark:text-white/90" x-text="category.display_name || category.name"></div>
                                        </div>
                                    </template>
                                    <div x-show="availableCategories.length === 0" class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        {{ translate('no_categories_available') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @error('category')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Sub Category -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('sub_category') }}
                        </label>
                        <div class="relative" @click.away="subCategorySearchOpen = false">
                            <div @click="if (selectedCategory) { subCategorySearchOpen = !subCategorySearchOpen; }"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 cursor-pointer flex items-center justify-between"
                                :class="!selectedCategory ? 'opacity-50 cursor-not-allowed' : ''">
                                <input type="text" 
                                    x-model="subCategorySearchQuery"
                                    @input="updateAvailableSubCategories()"
                                    @click.stop="if (selectedCategory) { subCategorySearchOpen = true; }"
                                    @focus="if (selectedCategory) { subCategorySearchOpen = true; }"
                                    :placeholder="selectedSubCategory ? getSelectedSubCategoryDisplayName() : '{{ translate('select_sub_category') }}'"
                                    :value="selectedSubCategory ? getSelectedSubCategoryDisplayName() : ''"
                                    class="w-full bg-transparent border-0 outline-0 focus:outline-0 cursor-pointer"
                                    :readonly="!selectedCategory"
                                />
                                <input type="hidden" name="sub_category" :value="selectedSubCategory" />
                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400"
                                    :class="subCategorySearchOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                            <div x-show="subCategorySearchOpen && selectedCategory" 
                                x-cloak
                                class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
                                style="max-height: 16rem">
                                <div class="overflow-y-auto" style="max-height: 16rem">
                                    <template x-for="subCategory in availableSubCategories" :key="subCategory.name">
                                        <div @click="selectSubCategory(subCategory)"
                                            class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                            <div class="font-medium text-gray-800 dark:text-white/90" x-text="subCategory.display_name || subCategory.name"></div>
                                        </div>
                                    </template>
                                    <div x-show="availableSubCategories.length === 0" class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        {{ translate('no_sub_categories_available') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @error('sub_category')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Min Amount -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('min_amount') }}
                        </label>
                        <input type="number" id="min_amount" name="min_amount" value="{{ old('min_amount') }}" 
                            step="0.01" min="0.01"
                            placeholder="{{ translate('enter_min_amount') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                        @error('min_amount')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Max Amount -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('max_amount') }}
                        </label>
                        <input type="number" id="max_amount" name="max_amount" value="{{ old('max_amount') }}" 
                            step="0.01" min="0.01"
                            placeholder="{{ translate('enter_max_amount') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                        @error('max_amount')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Deadline -->
                    <div>
                        @php
                            $minDate = \Carbon\Carbon::now()->addDay()->format('Y-m-d');
                        @endphp
                        <x-form.date-picker 
                            id="deadline" 
                            name="deadline"
                            :label="translate('deadline')"
                            :placeholder="translate('select_deadline')"
                            :defaultDate="old('deadline')"
                            dateFormat="Y-m-d"
                            :minDate="$minDate"
                        />
                        @error('deadline')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Conditions -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('conditions') }}<span class="text-error-500">*</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">({{ translate('minimum_three_conditions_required') }})</span>
                        </label>
                        
                        <!-- Condition Selector Dropdown -->
                        <div class="relative mb-4" @click.away="conditionSearchOpen = false">
                            <div @click="conditionSearchOpen = !conditionSearchOpen"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 cursor-pointer flex items-center justify-between"
                                :class="!selectedMajor ? 'opacity-50 cursor-not-allowed' : ''">
                                <input type="text" 
                                    x-model="conditionSearchQuery"
                                    @input="updateAvailableConditions()"
                                    @click.stop
                                    :placeholder="!selectedMajor ? '{{ translate('please_select_major_first') }}' : '{{ translate('select_condition') }}'"
                                    class="w-full bg-transparent border-0 outline-0 focus:outline-0"
                                    :readonly="!selectedMajor"
                                />
                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400"
                                    :class="conditionSearchOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                            
                            <!-- Dropdown Options -->
                            <div x-show="conditionSearchOpen && selectedMajor" 
                                x-cloak
                                class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
                                style="max-height: 16rem">
                                <div class="overflow-y-auto" style="max-height: 16rem">
                                    <template x-for="condition in availableConditions" :key="condition.name">
                                        <div @click="addCondition(condition)"
                                            class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                            <div class="font-medium text-gray-800 dark:text-white/90" x-text="condition.display_name || condition.name"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="condition.display_hint || condition.field_hint"></div>
                                        </div>
                                    </template>
                                    <div x-show="availableConditions.length === 0" class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                        {{ translate('no_conditions_available') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p x-show="!selectedMajor" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ translate('please_select_major_to_add_conditions') }}
                        </p>
                        
                        <!-- Added Conditions List -->
                        <div class="space-y-4" x-show="addedConditions.length > 0" x-cloak>
                            <template x-for="(condition, index) in addedConditions" :key="index">
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                                    <div class="mb-3 flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800 dark:text-white/90" x-text="condition.display_name || condition.name"></h4>
                                            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="condition.display_hint || condition.field_hint"></p>
                                        </div>
                                        <button type="button" 
                                            @click="removeCondition(index)"
                                            class="text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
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
                                                    :name="'condition_value_' + index"
                                                    :placeholder="condition.field_hint"
                                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                                    required />
                                            </template>
                                            
                                            <!-- Dropdown Field -->
                                            <template x-if="condition.field_type === 'dropdown'">
                                                <select x-model="condition.value"
                                                    :name="'condition_value_' + index"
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
                                                    <input type="hidden" :name="'condition_value_' + index" :value="condition.value.join(',')" />
                                                </div>
                                            </template>
                                        </div>
                                        
                                        <!-- Condition Description Field -->
                                        <div class="flex-1">
                                            <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                                {{ translate('condition_description') }}<span class="text-error-500">*</span>
                                            </label>
                                            <textarea x-model="condition.description"
                                                :name="'condition_description_' + index"
                                                rows="2"
                                                :placeholder="'{{ translate('enter_condition_description') }}'"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                                required></textarea>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        <div x-show="addedConditions.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                            {{ translate('no_conditions_added') }}
                        </div>
                        
                        @error('conditions')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                        @error('condition_fields')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Attachments -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('attachments') }}
                        </label>
                        <input type="file" id="attachments" name="attachments[]" 
                            multiple
                            @change="handleFileSelect($event)"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ translate('file_allowed_formats') }}: {{ translate('all_file_types') }} ({{ translate('max_file_size') }}: 10MB {{ translate('per_file') }})
                        </p>
                        
                        <!-- Selected Files Preview -->
                        <div x-show="selectedFiles.length > 0" class="mt-3 space-y-2" x-cloak>
                            <template x-for="(file, index) in selectedFiles" :key="index">
                                <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                                    <div class="flex items-center gap-3 flex-1 min-w-0">
                                        <svg class="h-5 w-5 text-gray-500 dark:text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate" x-text="file.name"></p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="(file.size / 1024 / 1024).toFixed(2) + ' MB'"></p>
                                        </div>
                                    </div>
                                    <button type="button" 
                                            @click="removeFile(index)"
                                            class="ml-3 text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 flex-shrink-0">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                        
                        @error('attachments.*')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit"
                                :disabled="isSubmitting"
                                class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center rounded-lg px-6 py-3 text-sm font-medium text-white transition">
                            <span x-show="!isSubmitting">{{ translate('create_project') }}</span>
                            <span x-show="isSubmitting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ translate('saving') }}...
                            </span>
                        </button>
                        <a href="{{ route('client.projects.list') }}"
                           :class="{'pointer-events-none opacity-50': isSubmitting}"
                           class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-6 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                            {{ translate('cancel') }}
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection


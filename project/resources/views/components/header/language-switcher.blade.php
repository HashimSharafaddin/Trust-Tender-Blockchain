<div class="relative" x-data="{
    dropdownOpen: false,
    toggleDropdown() {
        this.dropdownOpen = !this.dropdownOpen;
    },
    closeDropdown() {
        this.dropdownOpen = false;
    }
}" @click.away="closeDropdown()">
    <!-- Language Button -->
    <button
        class="relative flex items-center justify-center text-gray-500 transition-colors bg-white border border-gray-200 rounded-full hover:text-dark-900 h-11 w-11 hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
        @click.prevent="toggleDropdown()"
        type="button"
        aria-label="Change Language"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"></path>
        </svg>
    </button>

    <!-- Dropdown Start -->
    <div
        x-show="dropdownOpen"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute right-0 mt-2 flex w-40 flex-col rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-800 dark:bg-gray-800 z-50"
        style="display: none;"
    >
        <a
            href="{{ route('locale.switch', 'en') }}"
            class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-gray-700 rounded-t-lg hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700 {{ app()->getLocale() === 'en' ? 'bg-gray-50 dark:bg-gray-700' : '' }}"
            @click="closeDropdown()"
        >
            <span class="text-sm">🇬🇧</span>
            <span>{{ translate('english') }}</span>
            @if(app()->getLocale() === 'en')
                <svg class="w-4 h-4 ml-auto text-brand-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
            @endif
        </a>
        <a
            href="{{ route('locale.switch', 'ar') }}"
            class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-gray-700 rounded-b-lg hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700 {{ app()->getLocale() === 'ar' ? 'bg-gray-50 dark:bg-gray-700' : '' }}"
            @click="closeDropdown()"
        >
            <span class="text-sm">🇸🇦</span>
            <span>{{ translate('arabic') }}</span>
            @if(app()->getLocale() === 'ar')
                <svg class="w-4 h-4 ml-auto text-brand-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
            @endif
        </a>
    </div>
    <!-- Dropdown End -->
</div>


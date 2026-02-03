@extends('layouts.client')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('my_projects')" />
    <div class="space-y-6" x-data="{ filtersOpen: {{ (request('major') || request('category') || request('status')) ? 'true' : 'false' }} }">
        <!-- Filter Toggle Button -->
        <div class="flex justify-end">
            <button @click="filtersOpen = !filtersOpen" 
                    class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition">
                <svg class="h-5 w-5 transition-transform" :class="filtersOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
                {{ translate('filter') }}
            </button>
        </div>

        <!-- Filters -->
        <div x-show="filtersOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2"
             class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800"
             style="display: none;">
            <form method="GET" action="{{ route('client.projects.list') }}" class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <!-- Major Filter -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('major') }}
                    </label>
                    <select name="major" 
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 focus:border-brand-300 focus:ring-2 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">{{ translate('all_majors') }}</option>
                        @foreach($majors ?? [] as $major)
                            <option value="{{ $major['name'] }}" {{ (request('major') == $major['name']) ? 'selected' : '' }}>
                                {{ $major['display_name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Category Filter -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('category') }}
                    </label>
                    <select name="category" 
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 focus:border-brand-300 focus:ring-2 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">{{ translate('all_categories') }}</option>
                        @foreach($categories ?? [] as $category)
                            <option value="{{ $category['name'] }}" {{ (request('category') == $category['name']) ? 'selected' : '' }}>
                                {{ $category['display_name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter (Client only) -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        {{ translate('status') }}
                    </label>
                    <select name="status" 
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 focus:border-brand-300 focus:ring-2 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">{{ translate('all_statuses') }}</option>
                        <option value="{{ \App\Models\Project::STATUS_ACTIVE }}" {{ (request('status') == (string) \App\Models\Project::STATUS_ACTIVE) ? 'selected' : '' }}>{{ translate('active') }}</option>
                        <option value="{{ \App\Models\Project::STATUS_TECHNICAL_EVALUATION }}" {{ (request('status') == (string) \App\Models\Project::STATUS_TECHNICAL_EVALUATION) ? 'selected' : '' }}>{{ translate('technical_evaluation') }}</option>
                        <option value="{{ \App\Models\Project::STATUS_READY_FOR_OPENING }}" {{ (request('status') == (string) \App\Models\Project::STATUS_READY_FOR_OPENING) ? 'selected' : '' }}>{{ translate('ready_for_opening') }}</option>
                        <option value="{{ \App\Models\Project::STATUS_COMPLETED }}" {{ (request('status') == (string) \App\Models\Project::STATUS_COMPLETED) ? 'selected' : '' }}>{{ translate('completed') }}</option>
                    </select>
                </div>

                <!-- Filter Buttons -->
                <div class="flex items-end gap-2">
                    <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-medium transition flex-1">
                        {{ translate('filter') }}
                    </button>
                    @if(request('major') || request('category') || request('status'))
                        <a href="{{ route('client.projects.list') }}" class="border border-gray-300 text-gray-700 px-6 py-2 rounded-lg text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                            {{ translate('clear') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @include('client-views.pages.projects.view._table')
    </div>
@endsection

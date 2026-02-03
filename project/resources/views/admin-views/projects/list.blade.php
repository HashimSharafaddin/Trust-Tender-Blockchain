@extends('layouts.admin')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
        $textAlign = $isRTL ? 'text-right' : 'text-left';
    @endphp
    <x-common.page-breadcrumb :pageTitle="translate('projects')" />
    
    <div class="space-y-6" x-data="{ filtersOpen: {{ (request('major') || request('category') || $search) ? 'true' : 'false' }} }">
        <!-- Search Bar (Always Visible) -->
        <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
            <form method="GET" action="{{ route('admin.projects.list') }}" class="flex gap-3">
                <div class="flex-1">
                    <input type="text" 
                           name="search" 
                           value="{{ $search }}" 
                           placeholder="{{ translate('search_projects') }}..."
                           class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:ring-2 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                </div>
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-medium transition">
                    {{ translate('search') }}
                </button>
                <button type="button" @click="filtersOpen = !filtersOpen" 
                        class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition">
                    <svg class="h-5 w-5 transition-transform" :class="filtersOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                    {{ translate('filter') }}
                </button>
                @if($search)
                <a href="{{ route('admin.projects.list') }}" class="border border-gray-300 text-gray-700 px-6 py-2 rounded-lg text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                    {{ translate('clear') }}
                </a>
                @endif
            </form>
        </div>

        <!-- Filters (Collapsible) -->
        <div x-show="filtersOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 transform -translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 transform translate-y-0"
             x-transition:leave-end="opacity-0 transform -translate-y-2"
             class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800"
             style="display: none;">
            <form method="GET" action="{{ route('admin.projects.list') }}" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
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

                    <!-- Filter Buttons -->
                    <div class="flex items-end gap-2">
                        <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-medium transition flex-1">
                            {{ translate('filter') }}
                        </button>
                        @if(request('major') || request('category'))
                            <a href="{{ route('admin.projects.list', ['search' => $search]) }}" class="border border-gray-300 text-gray-700 px-6 py-2 rounded-lg text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                                {{ translate('clear') }}
                            </a>
                        @endif
                    </div>
                </div>
                <!-- Preserve search input -->
                @if($search)
                    <input type="hidden" name="search" value="{{ $search }}">
                @endif
            </form>
        </div>

        <!-- Projects Table -->
        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('id') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('title') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('client') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('major') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('deadline') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('bids') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('status') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projects as $project)
                            <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $project->id }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-900 dark:text-white">{{ $project->title }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $project->client->company_name ?? $project->client->person_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $project->major ? translate($project->major) : '-' }}</td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    <div class="space-y-1">
                                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ $project->deadline ? $project->deadline->format('Y-m-d') : '-' }}</div>
                                        @if($project->deadline)
                                        <x-countdown-timer :deadline="$project->deadline" :compact="true" :showLabel="false" />
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $project->bids->count() }}</td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $project->status ? 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-500' : 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-500' }}">
                                        {{ $project->status ? translate('active') : translate('inactive') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    <a href="{{ route('admin.projects.show', $project->id) }}" 
                                       class="text-brand-500 hover:text-brand-600 dark:text-brand-400 text-sm font-medium">
                                        {{ translate('view') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    {{ translate('no_projects_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

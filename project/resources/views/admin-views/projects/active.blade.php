@extends('layouts.admin')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
        $textAlign = $isRTL ? 'text-right' : 'text-left';
    @endphp
    <x-common.page-breadcrumb :pageTitle="translate('running_projects')" />
    
    <div class="space-y-6">
        <!-- Search Form -->
        <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
            <form method="GET" action="{{ route('admin.projects.active') }}" class="flex gap-3">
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
                @if($search)
                <a href="{{ route('admin.projects.active') }}" class="border border-gray-300 text-gray-700 px-6 py-2 rounded-lg text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                    {{ translate('clear') }}
                </a>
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
                                    <a href="{{ route('admin.projects.show', $project->id) }}" 
                                       class="text-brand-500 hover:text-brand-600 dark:text-brand-400 text-sm font-medium">
                                        {{ translate('view') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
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


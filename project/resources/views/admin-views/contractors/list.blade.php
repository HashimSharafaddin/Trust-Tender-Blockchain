@extends('layouts.admin')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
        $textAlign = $isRTL ? 'text-right' : 'text-left';
    @endphp
    <x-common.page-breadcrumb :pageTitle="translate('contractors_list')" />

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-100 p-4 text-green-800 dark:bg-green-900 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <a href="{{ route('admin.contractors.pending') }}" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">
                    {{ translate('view_pending_approvals') }} ({{ \App\Models\Contractor::where('verification_status', 0)->count() }})
                </a>
            </div>
        </div>

        <!-- Search Form -->
        <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
            <form method="GET" action="{{ route('admin.contractors.list') }}" class="flex gap-3">
                <div class="flex-1">
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="{{ translate('search_contractors') }}..."
                           class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:ring-2 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                </div>
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-medium transition">
                    {{ translate('search') }}
                </button>
                @if($search)
                <a href="{{ route('admin.contractors.list') }}" class="border border-gray-300 text-gray-700 px-6 py-2 rounded-lg text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                    {{ translate('clear') }}
                </a>
                @endif
            </form>
        </div>

        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('id') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('email') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('person_name') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('company') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('status') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('verified') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($contractors as $contractor)
                            <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $contractor->id }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-900 dark:text-white">{{ $contractor->email }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $contractor->person_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $contractor->company_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    @if($contractor->verification_status == 1)
                                        <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-200">
                                            {{ translate('approved') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                            {{ translate('pending') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">
                                    {{ $contractor->verified_at ? $contractor->verified_at->format('Y-m-d') : translate('not_verified') }}
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    <a href="{{ route('admin.contractors.show', $contractor->id) }}"
                                       class="text-brand-500 hover:text-brand-600 dark:text-brand-400 text-sm font-medium">
                                        {{ translate('view_details') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    {{ translate('no_contractors_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

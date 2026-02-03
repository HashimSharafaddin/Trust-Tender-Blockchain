@extends('layouts.app')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
        $textAlign = $isRTL ? 'text-right' : 'text-left';
    @endphp
    <x-common.page-breadcrumb :pageTitle="translate('pending_approvals')" />
    
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-100 p-4 text-green-800 dark:bg-green-900 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <a href="{{ route('admin.contractors.list') }}" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">
                    {{ $isRTL ? '→' : '←' }} {{ translate('back') }} {{ translate('to') }} {{ translate('contractors') }}
                </a>
            </div>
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
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('created_at') }}</th>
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
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $contractor->created_at->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    <a href="{{ route('admin.contractors.show', $contractor->id) }}" 
                                       class="text-brand-500 hover:text-brand-600 dark:text-brand-400 text-sm font-medium">
                                        {{ translate('review_approve') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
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

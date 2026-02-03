@extends('layouts.admin')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
    @endphp
    <x-common.page-breadcrumb :pageTitle=" translate('view_details')" />

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-100 p-4 text-green-800 dark:bg-green-900 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.contractors.list') }}" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">
                {{ $isRTL ? '→' : '←' }} {{ translate('back') }} {{ translate('to') }} {{ translate('contractors_list') }}
            </a>
        </div>

        <!-- Contractor Information -->
        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{{ translate('account_information') }}</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('email') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->email }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('person_name') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->person_name ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('company_name') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->company_name ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('license_number') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->license_number ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('phone_number') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->phone_number ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('mobile_number') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->mobile_number ?? 'N/A' }}</p>
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('address') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->address ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('status') }}</label>
                    <p class="mt-1">
                        @if($contractor->verification_status == 1)
                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-200">
                                {{ translate('approved') }}
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                {{ translate('pending') }}
                            </span>
                        @endif
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ translate('created_at') }}</label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $contractor->created_at->format('Y-m-d H:i') }}</p>
                </div>
            </div>
        </div>

        <!-- Documents -->
        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{{ translate('attachments') }}</h2>
            @if($documents->count() > 0)
                <div class="space-y-4">
                    @foreach($documents as $document)
                        <div class="flex items-center justify-between rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ ucfirst($document->type) }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $document->file_path }}</p>
                            </div>
                            <a href="{{ route('admin.contractors.document.view', $document->id) }}"
                               target="_blank"
                               class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">
                                {{ translate('view') }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_attachments') }}</p>
            @endif
        </div>

        <!-- Projects Section -->
        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{{ translate('projects') }}</h2>
            @if($projects->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('project_title') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('client') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('major') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('category') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('deadline') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('amount') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('status') }}</th>
                                <th class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($projects as $project)
                                @php
                                    $contractorBid = $project->bids->first();
                                @endphp
                                <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm text-gray-900 dark:text-white">{{ $project->title }}</td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm text-gray-600 dark:text-gray-400">{{ $project->client->company_name ?? $project->client->person_name ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm text-gray-600 dark:text-gray-400">{{ $project->major ? translate($project->major) : 'N/A' }}</td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm text-gray-600 dark:text-gray-400">{{ $project->category ? translate($project->category) : 'N/A' }}</td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }}">
                                        <div class="space-y-1">
                                            <div class="text-sm text-gray-600 dark:text-gray-400">{{ $project->deadline ? $project->deadline->format('Y-m-d') : 'N/A' }}</div>
                                            @if($project->deadline)
                                            <x-countdown-timer :deadline="$project->deadline" :compact="true" :showLabel="false" />
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-sm text-gray-600 dark:text-gray-400">
                                        {{ $contractorBid && $contractorBid->amount ? number_format($contractorBid->amount, 2) : 'N/A' }}
                                    </td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }}">
                                        @if($project->status == 1)
                                            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-200">
                                                {{ translate(project->status) }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800 dark:bg-red-900 dark:text-red-200">
                                                {{ translate('inactive') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 {{ $isRTL ? 'text-right' : 'text-left' }}">
                                        <a href="{{ route('admin.projects.show', $project->id) }}"
                                           class="text-brand-500 hover:text-brand-600 dark:text-brand-400 text-sm font-medium">
                                            {{ translate('view_details') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_projects_found') }}</p>
            @endif
        </div>

        <!-- Approval Action -->
        @if($contractor->verification_status == 0)
            <div class="rounded-lg bg-yellow-50 p-6 dark:bg-yellow-900/20">
                <form method="POST" action="{{ route('admin.contractors.approve', $contractor->id) }}" onsubmit="return confirm('{{ translate('approve') }} {{ translate('contractors') }}?');">
                    @csrf
                    <p class="mb-4 text-sm text-gray-700 dark:text-gray-300">
                        {{ translate('contractor_pending_message_admin') }}
                    </p>
                    <button type="submit"
                            class="rounded-lg bg-green-500 px-6 py-2 text-sm font-medium text-white hover:bg-green-600">
                        {{ translate('approve') }}
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection

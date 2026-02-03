@extends('layouts.app')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
        $textAlign = $isRTL ? 'text-right' : 'text-left';
    @endphp
    <x-common.page-breadcrumb :pageTitle="translate('admins')" />
    
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-100 p-4 text-green-800 dark:bg-green-900 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif
    
    @if(session('error'))
        <div class="mb-4 rounded-lg bg-red-100 p-4 text-red-800 dark:bg-red-900 dark:text-red-200">
            {{ session('error') }}
        </div>
    @endif

    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white">{{ translate('admins') }}</h2>
            </div>
            <div>
                <a href="{{ route('admin.admins.create') }}" class="bg-brand-500 hover:bg-brand-600 text-white px-4 py-2 rounded-lg transition-colors">
                    {{ translate('create_admin') }}
                </a>
            </div>
        </div>
        
        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('id') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('name') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('email') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('phone') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('role') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('status') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('created_at') }}</th>
                            <th class="px-4 py-3 {{ $textAlign }} text-sm font-semibold text-gray-700 dark:text-gray-300">{{ translate('created_by') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admins as $admin)
                            <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $admin->id }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-900 dark:text-white">
                                    {{ $admin->name }}
                                    @if($admin->super_admin)
                                        <span class="{{ $isRTL ? 'mr-2' : 'ml-2' }} inline-flex items-center rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                                            {{ translate('super_admin') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-900 dark:text-white">{{ $admin->email }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">{{ $admin->phone ?? 'N/A' }}</td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">
                                    {{ $admin->role->name ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }}">
                                    <form method="POST" action="{{ route('admin.admins.update-status', $admin->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $admin->status ? 0 : 1 }}">
                                        <button type="submit" 
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium transition-colors {{ $admin->status ? 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900 dark:text-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200 dark:bg-red-900 dark:text-red-200' }}"
                                            @if($admin->super_admin && $admin->status) 
                                            disabled
                                            title="{{ translate('cannot_disable_super_admin') }}"
                                            @endif>
                                            {{ $admin->status ? translate('active') : translate('inactive') }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">
                                    {{ $admin->created_at->format('Y-m-d') }}
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">
                                    {{ $admin->createdBy->name ?? translate('system') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    {{ translate('no_admins_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

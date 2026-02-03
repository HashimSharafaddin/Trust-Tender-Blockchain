@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('edit_admin_role')" />
    
    @if($errors->any())
        <div class="mb-4 rounded-lg bg-red-100 p-4 text-red-800 dark:bg-red-900 dark:text-red-200">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-6">
        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <form method="POST" action="{{ route('admin.admin-roles.update', $role->id) }}">
                @csrf
                @method('PUT')
                
                <div class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('name') }}<span class="text-error-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $role->name) }}" required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('name') border-error-500 @enderror" />
                        @error('name')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('status') }}<span class="text-error-500">*</span>
                        </label>
                        <select name="status" required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 @error('status') border-error-500 @enderror">
                            <option value="1" {{ old('status', $role->status) == 1 ? 'selected' : '' }}>{{ translate('active') }}</option>
                            <option value="0" {{ old('status', $role->status) == 0 ? 'selected' : '' }}>{{ translate('inactive') }}</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <div class="flex gap-4 pt-4">
                        <button type="submit" class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex items-center justify-center rounded-lg px-4 py-3 text-sm font-medium text-white transition">
                            {{ translate('update') }}
                        </button>
                        <a href="{{ route('admin.admin-roles.list') }}" class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 flex items-center justify-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300 transition">
                            {{ translate('cancel') }}
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

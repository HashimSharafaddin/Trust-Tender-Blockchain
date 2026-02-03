@extends('layouts.admin')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('profile')" />
    
    <div class="space-y-6">
        @if(session('success'))
        <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4 dark:bg-green-900/20">
            <p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
        </div>
        @endif

        <!-- Profile Info Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('account_information') }}</h3>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('name') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $admin->name }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('email') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $admin->email }}</p>
                </div>

                @if($admin->phone)
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('phone') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $admin->phone }}</p>
                </div>
                @endif

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('role') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">
                        {{ $admin->super_admin ? translate('super_admin') : ($admin->role ? $admin->role->name : translate('no_role')) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('change_password') }}</h3>
            </div>

            <form method="POST" action="{{ route('admin.profile.update-password') }}">
                @csrf
                <div class="space-y-5">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('current_password') }}<span class="text-error-500">*</span>
                        </label>
                        <input type="password" name="current_password" id="current_password" required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('current_password') border-error-500 @enderror" />
                        @error('current_password')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('new_password') }}<span class="text-error-500">*</span>
                        </label>
                        <input type="password" name="password" id="password" required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('password') border-error-500 @enderror" />
                        @error('password')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('confirm_password') }}<span class="text-error-500">*</span>
                        </label>
                        <input type="password" name="password_confirmation" id="password_confirmation" required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    </div>

                    <div class="pt-4">
                        <button type="submit"
                            class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex items-center justify-center rounded-lg px-6 py-3 text-sm font-medium text-white transition">
                            {{ translate('update_password') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection


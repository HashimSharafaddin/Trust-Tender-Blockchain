@extends('layouts.contractor')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('profile')" />

    <div class="space-y-6">
        @if(session('success'))
        <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4 dark:bg-green-900/20">
            <p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
        </div>
        @endif

        <!-- Personal Information Section -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('personal_information') }}</h3>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('person_name') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->person_name }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('email') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->email }}</p>
                </div>


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('mobile_number') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->mobile_number ?? '-' }}</p>
                </div>



            </div>
        </div>

        <!-- Business Information Section -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('business_information') }}</h3>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('company_name') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->company_name ?? '-' }}</p>
                </div>


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('phone_number') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->phone_number ?? '-' }}</p>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('address') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->address ?? '-' }}</p>
                </div>


                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('license_number') }}</label>
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ $contractor->license_number ?? '-' }}</p>
                </div>


            </div>
        </div>

        <!-- Logo Section -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('logo') }}</h3>
            </div>

            <form method="POST" action="{{ route('contractor.profile.update-logo') }}" enctype="multipart/form-data">
                @csrf
                <div class="space-y-4">
                    @if($contractor->logo)
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('current_logo') }}</label>
                        <img src="{{ asset('storage/' . $contractor->logo) }}" alt="Logo" class="h-32 w-32 rounded-lg object-cover border border-gray-200 dark:border-gray-700" />
                    </div>
                    @endif

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('upload_new_logo') }}<span class="text-error-500">*</span>
                        </label>
                        <input type="file" name="logo" id="logo" accept="image/jpeg,image/png,image/jpg,image/gif" required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 @error('logo') border-error-500 @enderror" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ translate('file_allowed') }}</p>
                        @error('logo')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-4">
                        <button type="submit"
                            class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex items-center justify-center rounded-lg px-6 py-3 text-sm font-medium text-white transition">
                            {{ translate('update_logo') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Change Password Section -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('change_password') }}</h3>
            </div>

            <form method="POST" action="{{ route('contractor.profile.update-password') }}">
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


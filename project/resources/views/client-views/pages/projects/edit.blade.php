@extends('layouts.client')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('extend_deadline')" />
    
    <div class="space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('extend_deadline') }}</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ translate('extend_deadline_description') }}</p>
            </div>

            <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                <div class="space-y-2">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('project_title') }}</label>
                        <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->title }}</p>
                    </div>
                    @if($project->deadline)
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-400">{{ translate('current_deadline') }}</label>
                        <p class="text-sm text-gray-800 dark:text-white/90">{{ $project->deadline->format('Y-m-d') }}</p>
                    </div>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('client.projects.update', $project->id) }}">
                @csrf
                @method('PUT')
                
                <div class="space-y-5">
                    <!-- New Deadline -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            {{ translate('new_deadline') }}<span class="text-error-500">*</span>
                        </label>
                        @php
                            $now = \Carbon\Carbon::now();
                            $currentDeadline = $project->deadline ? \Carbon\Carbon::parse($project->deadline) : $now;
                            // minDate should be the day after the later of: current deadline or today
                            $minDate = $currentDeadline->gt($now) 
                                ? $currentDeadline->copy()->addDay()->format('Y-m-d')
                                : $now->copy()->addDay()->format('Y-m-d');
                        @endphp
                        <x-form.date-picker 
                            id="deadline" 
                            name="deadline"
                            :label="null"
                            :placeholder="translate('select_new_deadline')"
                            :defaultDate="old('deadline', $project->deadline ? $project->deadline->format('Y-m-d') : null)"
                            dateFormat="Y-m-d"
                            :minDate="$minDate"
                        />
                        @error('deadline')
                            <p class="mt-1 text-sm text-error-500">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ translate('new_deadline_help_text') }}
                        </p>
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit"
                            class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex items-center justify-center rounded-lg px-6 py-3 text-sm font-medium text-white transition">
                            {{ translate('extend_deadline') }}
                        </button>
                        <a href="{{ route('client.projects.show', $project->id) }}"
                            class="flex items-center justify-center rounded-lg border border-gray-300 bg-white px-6 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-white/[0.03]">
                            {{ translate('cancel') }}
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection


@php
    $isRTL = app()->getLocale() === 'ar';
    $textAlign = $isRTL ? 'text-right' : 'text-left';
    $textStart = $isRTL ? 'text-right' : 'text-left';
@endphp
<div class="rounded-2xl border border-gray-200 bg-white pt-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <!-- Header -->
    <div class="flex flex-col gap-2 px-5 mb-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('my_projects') }}</h3>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <a href="{{ route('client.projects.create') }}"
                class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium text-white transition">
                {{ translate('create_project') }}
            </a>
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-hidden">
        <div class="max-w-full px-5 overflow-x-auto">
            @if(isset($projects) && $projects->count() > 0)
            <table class="min-w-full">
                <thead>
                    <tr class="border-gray-200 border-y dark:border-gray-700">
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('title') }}</th>
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('major') }}</th>
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('deadline') }}</th>
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('status') }}</th>
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('created_at') }}</th>
                        <th scope="col" class="relative px-4 py-3 capitalize">
                            <span class="sr-only">{{ translate('actions') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($projects as $project)
                    <tr>
                        <td class="py-4 {{ $textAlign }} whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $project->title }}</div>
                        </td>
                        <td class="px-4 py-4 {{ $textAlign }} whitespace-nowrap">
                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $project->major ? translate($project->major) : '-' }}</div>
                        </td>
                        <td class="px-4 py-4 {{ $textAlign }}">
                            <div class="space-y-1">
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ $project->deadline ? $project->deadline->format('Y-m-d') : '-' }}
                                </div>
                                @if($project->deadline && $project->status ==1)
                                <x-countdown-timer :deadline="$project->deadline" :compact="true" :showLabel="false" />
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4 {{ $textAlign }} whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                @if($project->status === \App\Models\Project::STATUS_ACTIVE)
                                    bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-500
                                @elseif($project->status === \App\Models\Project::STATUS_TECHNICAL_EVALUATION)
                                    bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-500
                                @elseif($project->status === \App\Models\Project::STATUS_READY_FOR_OPENING)
                                    bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-500
                                @else
                                    bg-gray-50 text-gray-600 dark:bg-gray-500/15 dark:text-gray-500
                                @endif">
                                {{ $project->status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-4 {{ $textAlign }} whitespace-nowrap">
                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $project->created_at->format('Y-m-d') }}</div>
                        </td>

                        <td class="px-4 py-3 {{ $textAlign }}">
                            <a href="{{ route('client.projects.show', $project->id) }}"
                               class="text-brand-500 hover:text-brand-600 dark:text-brand-400 text-sm font-medium">
                                {{ translate('view') }}
                            </a>
                        </td>


                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <div class="py-12 text-center">
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ translate('no_projects_found') }}</p>
            </div>
            @endif
        </div>
    </div>
</div>

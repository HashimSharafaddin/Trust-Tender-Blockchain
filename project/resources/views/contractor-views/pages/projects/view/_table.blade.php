@php
    $isRTL = app()->getLocale() === 'ar';
    $textAlign = $isRTL ? 'text-right' : 'text-left';
    $textStart = $isRTL ? 'text-right' : 'text-left';
@endphp
<div class="rounded-2xl border border-gray-200 bg-white pt-4 dark:border-gray-800 dark:bg-white/[0.03]">
    <!-- Header -->
    <div class="flex flex-col gap-2 px-5 mb-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ translate('projects') }}</h3>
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
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('category') }}</th>
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('deadline') }}</th>
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('status') }}</th>
                        @if(isset($showWonStatus) && $showWonStatus)
                        <th scope="col" class="px-4 py-3 font-normal text-gray-500 {{ $textStart }} text-theme-sm dark:text-gray-400">{{ translate('result') }}</th>
                        @endif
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
                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $project->category ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-4 {{ $textAlign }}">
                            <div class="space-y-1">
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ $project->deadline ? $project->deadline->format('Y-m-d') : '-' }}
                                </div>
                                @if($project->deadline)
                                <x-countdown-timer :deadline="$project->deadline" :compact="true" :showLabel="false" />
                                @endif
                            </div>
                        </td>

                        <td class="px-4 py-4 {{ $textAlign }} whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $project->status ? 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-500' : 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-500' }}">
                                {{ $project->status ? translate('active') : translate('inactive') }}
                            </span>
                        </td>

                        @if(isset($showWonStatus) && $showWonStatus)
                        <td class="px-4 py-4 {{ $textAlign }} whitespace-nowrap">
                            @if(isset($project->won))
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $project->won ? 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-500' : 'bg-gray-50 text-gray-600 dark:bg-gray-500/15 dark:text-gray-500' }}">
                                    {{ $project->won ? translate('won') : translate('lost') }}
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-50 text-gray-600 dark:bg-gray-500/15 dark:text-gray-500">
                                    {{ translate('pending') }}
                                </span>
                            @endif
                        </td>
                        @endif

                        <td class="px-4 py-4 {{ $textAlign }} whitespace-nowrap">
                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $project->created_at->format('Y-m-d') }}</div>
                        </td>


                        <td class="px-4 py-3 {{ $textAlign }}">
                            <a href="{{ route('contractor.projects.show', $project->id) }}"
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


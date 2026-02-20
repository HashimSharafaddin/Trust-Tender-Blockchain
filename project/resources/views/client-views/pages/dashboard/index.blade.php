@extends('layouts.client')

@section('content')

@php
    $isRTL = app()->getLocale() === 'ar';
    $textAlign = $isRTL ? 'text-right' : 'text-left';
@endphp


  @auth('client')
    @if(auth('client')->user()->verification_status == 0)
      <!-- Pending Approval Message -->
      <div class="mb-6 rounded-lg border-yellow-400 bg-yellow-50 p-4 dark:bg-yellow-900/20 {{ $isRTL ? 'border-r-4' : 'border-l-4' }}">
        <div class="flex">
          <div class="flex-shrink-0">
            <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
          </div>
          <div class="{{ $isRTL ? 'mr-3' : 'ml-3' }} {{ $textAlign }}">
            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
              Account Pending Approval
            </h3>
            <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-300">
              <p>Your account is currently pending admin approval. You will be able to access all features once your account has been verified. Please wait for admin approval.</p>
            </div>
          </div>
        </div>
      </div>
    @endif
  @endauth

  @auth('client')
    @if(auth('client')->user()->verification_status == 1)
<div class="dashboard-theme grid grid-cols-12 gap-4 md:gap-6">

    {{-- Projects widget --}}
    <div class="col-span-12 xl:col-span-5">

              <div class="rounded-2xl border border-gray-200 bg-gray-100 dark:border-gray-800 dark:bg-white/[0.03]">
                  <div class="shadow-default rounded-2xl bg-white px-5 pb-11 pt-5 dark:bg-gray-900 sm:px-6 sm:pt-6">
                      <div class="flex justify-between">
                          <div>
                              <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                                  {{ translate('projects') }}
                              </h3>
                          </div>
                          <!-- Dropdown Menu -->
                          <div class="mt-4 flex justify-end">
                              <a href="{{ route('client.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                          </div>

                          <!-- End Dropdown Menu -->

                      </div>
                      <p class="mb-1 text-center text-theme-xs text-gray-500 dark:text-gray-400 sm:text-sm">
                          {{ translate('pending') }}
                      </p>

                      <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                          {{ number_format($projectsPendingCount) }}
                      </p>

                  </div>

                  <div class="flex items-center justify-center gap-5 px-6 py-3.5 sm:gap-8 sm:py-5">

                      <div>
                          <p class="mb-1 text-center text-theme-xs text-gray-500 dark:text-gray-400 sm:text-sm">
                              {{ translate('technical_evaluation') }}
                          </p>
                          <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                              {{ number_format($projectsOpeningCount) }}
                          </p>
                      </div>

                      <div class="h-7 w-px bg-gray-200 dark:bg-gray-800"></div>

                      <div>
                          <p class="mb-1 text-center text-theme-xs text-gray-500 dark:text-gray-400 sm:text-sm">
                              {{ translate('ready_for_opening') }}
                          </p>
                          <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                              {{ number_format($projectsReadyCount) }}
                          </p>
                      </div>

                      <div class="h-7 w-px bg-gray-200 dark:bg-gray-800"></div>


                      <div>
                          <p class="mb-1 text-center text-theme-xs text-gray-500 dark:text-gray-400 sm:text-sm">
                              {{ translate('completed') }}
                          </p>
                          <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                              {{ number_format($projectsCompletedCount) }}
                          </p>
                      </div>
                  </div>
              </div>


          </div>



    {{-- in technical evaluation --}}

    <div class="col-span-12 space-y-6 xl:col-span-7">
        {{-- in technical evaluation --}}
        <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('technical_evaluation') }}</h3>
            </div>
            <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                @forelse($openingProjects as $project)
                <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800">
                    <div class="min-w-0 {{ $textAlign }}">
                        <a href="{{ route('client.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                            {{ $project->title }}
                        </a>
                    </div>

                    <div class="ml-4 shrink-0 {{ $isRTL ? 'ml-0 mr-4' : '' }}">
                        <span class="rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-100 dark:bg-amber-950/40 dark:text-amber-200 dark:ring-amber-900/40">
                            {{ translate('technical_evaluation') }}
                        </span>
                    </div>
                </li>
                @empty
                <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                @endforelse
            </ul>
        </div>
    </div>




    {{-- Nearest deadlines && in technical evaluation projects --}}
    <div class="col-span-12 space-y-6 xl:col-span-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">

            {{-- Ready to open projects --}}
            <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('ready_projects') }}</h3>

                </div>
                <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                    @forelse($readyToOpenProjects as $project)
                    <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800">
                        <div class="min-w-0 {{ $textAlign }}">
                            <a href="{{ route('client.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                {{ $project->title }}
                            </a>
                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $project->deadline?->format('Y-m-d H:i') }}</div>
                        </div>

                        <div class="ml-4 shrink-0 {{ $isRTL ? 'ml-0 mr-4' : '' }}">
                          <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                            {{ translate('ready_for_opening') }}
                        </span>
                        </div>
                    </li>
                    @empty
                    <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                    @endforelse
                </ul>
            </div>


            {{-- Nearest deadlines --}}
            <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('nearest_deadlines') }}</h3>
                </div>
                <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                    @forelse($nearestDeadlineProjects as $project)
                    <li class="bg-gray-100 rounded-xl mt-2 dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800 ">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 {{ $textAlign }}">
                                <a href="{{ route('client.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                    {{ $project->title }}
                                </a>
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $project->deadline?->format('Y-m-d H:i') }}</div>
                            </div>
                            <div class="shrink-0">
                                <x-countdown-timer :deadline="$project->deadline" compact="true" :showLabel="false" />
                            </div>
                        </div>
                    </li>
                    @empty
                    <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                    @endforelse
                </ul>
            </div>

        </div>
    </div>


    {{-- Latest projects  bids && Completed projects--}}
    <div class="col-span-12 space-y-6 xl:col-span-6">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">


            {{-- Latest projects --}}
            <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('latest_projects') }}</h3>
                    <a href="{{ route('client.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                </div>
                <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                    @forelse($latestProjects as $project)
                    <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800">
                        <div class="min-w-0 {{ $textAlign }}">
                            <a href="{{ route('client.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                {{ $project->title }}
                            </a>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">

                                @if(!empty($project->major))
                                <span class="rounded-full bg-gray-50 px-2 py-1 text-[11px] font-medium text-gray-700 ring-1 ring-gray-100 dark:bg-gray-900 dark:text-gray-300 dark:ring-gray-800 ">
                                      {{ translate($project->major) }}
                                </span>
                                @endif
                                <span>{{ $project->created_at?->diffForHumans() }}</span>

                            </div>
                        </div>


                        <div class="ml-4 flex shrink-0 items-center gap-2 {{ $isRTL ? 'ml-0 mr-4' : '' }}">
                            <span class="rounded-full bg-violet-50 px-2 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-100 dark:bg-violet-950/40 dark:text-violet-200 dark:ring-violet-900/40">
                                {{ number_format($project->bids_count) }}
                            </span>
                        </div>

                    </li>
                    @empty
                    <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                    @endforelse
                </ul>
            </div>


            {{-- Completed projects --}}
            <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('complete_projects') }}</h3>
                    <a href="{{ route('client.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                </div>
                <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                    @forelse($completedProjects as $project)
                    <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800">
                        <div class="min-w-0 {{ $textAlign }}">
                            <a href="{{ route('client.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                {{ $project->title }}
                            </a>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                @if(!empty($project->major))
                                <span class="rounded-full bg-gray-50 px-2 py-1 text-[11px] font-medium text-gray-700 ring-1 ring-gray-100 dark:bg-gray-900 dark:text-gray-300 dark:ring-gray-800 ">
                                      {{ translate($project->major) }}
                                  </span>
                                @endif

                                <span>{{ $project->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>

                        <span class="rounded-full bg-sky-50 px-2 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-100 dark:bg-sky-950/40 dark:text-sky-200 dark:ring-sky-900/40">

                                                        {{  $project->winner_bid->contractor->company_name  }}

                        </span>


                    </li>
                    @empty
                    <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                    @endforelse
                </ul>
            </div>



        </div>

    </div>



    {{-- Top contractors --}}
    <div class="col-span-12 space-y-6 xl:col-span-7">
        <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('top_contractors') }}</h3>
            </div>
            <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                @forelse($topContractors as $contractor)
                <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100  px-4 py-3 shadow-sm dark:border-gray-800">
                    <div class="min-w-0 {{ $textAlign }}">
                        <span class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                            {{ $contractor->company_name ?: ($contractor->person_name ?: $contractor->email) }}
                        </span>
                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $contractor->person_name }}</div>
                    </div>
                    <div class="ml-4 flex shrink-0 items-center gap-2 {{ $isRTL ? 'ml-0 mr-4' : '' }}">
                <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-200 dark:ring-emerald-900/40">
                  {{ number_format($contractor->won_projects_count) }}
                </span>
                    </div>
                </li>
                @empty
                <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                @endforelse
            </ul>

        </div>
    </div>



    {{-- Top majors --}}

    <div class="col-span-12 xl:col-span-5">
        <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('top_majors') }}</h3>

            </div>
            <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                @forelse($topMajors as $row)
                <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100  px-4 py-3 shadow-sm dark:border-gray-800">
                    <div class="min-w-0 {{ $textAlign }}">
                        <div class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ translate($row->major) }}</div>
                    </div>
                    <span class="rounded-full bg-sky-50 px-2 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-100 dark:bg-sky-950/40 dark:text-sky-200 dark:ring-sky-900/40">
                {{ number_format($row->projects_count) }}
              </span>
                </li>
                @empty
                <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                @endforelse
            </ul>
        </div>
    </div>






</div>
    @endif
  @endauth
@endsection

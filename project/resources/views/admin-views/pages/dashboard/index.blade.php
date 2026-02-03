@extends('layouts.admin')

@section('content')
  @php
    $isRTL = app()->getLocale() === 'ar';
    $textAlign = $isRTL ? 'text-right' : 'text-left';
  @endphp

  <div class="grid grid-cols-12 gap-4 md:gap-6">

      {{-- Clients & Contractors --}}
      <div class="col-span-12 space-y-6 xl:col-span-7">


          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">
              <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] md:p-6">
                  <div class="flex items-center justify-center w-12 h-12 bg-gray-100 rounded-xl dark:bg-gray-800">
                      <svg class="fill-gray-800 dark:fill-white/90" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">

                          <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M8.80443 5.60156C7.59109 5.60156 6.60749 6.58517 6.60749 7.79851C6.60749 9.01185 7.59109 9.99545 8.80443 9.99545C10.0178 9.99545 11.0014 9.01185 11.0014 7.79851C11.0014 6.58517 10.0178 5.60156 8.80443 5.60156ZM5.10749 7.79851C5.10749 5.75674 6.76267 4.10156 8.80443 4.10156C10.8462 4.10156 12.5014 5.75674 12.5014 7.79851C12.5014 9.84027 10.8462 11.4955 8.80443 11.4955C6.76267 11.4955 5.10749 9.84027 5.10749 7.79851ZM4.86252 15.3208C4.08769 16.0881 3.70377 17.0608 3.51705 17.8611C3.48384 18.0034 3.5211 18.1175 3.60712 18.2112C3.70161 18.3141 3.86659 18.3987 4.07591 18.3987H13.4249C13.6343 18.3987 13.7992 18.3141 13.8937 18.2112C13.9797 18.1175 14.017 18.0034 13.9838 17.8611C13.7971 17.0608 13.4132 16.0881 12.6383 15.3208C11.8821 14.572 10.6899 13.955 8.75042 13.955C6.81096 13.955 5.61877 14.572 4.86252 15.3208ZM3.8071 14.2549C4.87163 13.2009 6.45602 12.455 8.75042 12.455C11.0448 12.455 12.6292 13.2009 13.6937 14.2549C14.7397 15.2906 15.2207 16.5607 15.4446 17.5202C15.7658 18.8971 14.6071 19.8987 13.4249 19.8987H4.07591C2.89369 19.8987 1.73504 18.8971 2.05628 17.5202C2.28015 16.5607 2.76117 15.2906 3.8071 14.2549ZM15.3042 11.4955C14.4702 11.4955 13.7006 11.2193 13.0821 10.7533C13.3742 10.3314 13.6054 9.86419 13.7632 9.36432C14.1597 9.75463 14.7039 9.99545 15.3042 9.99545C16.5176 9.99545 17.5012 9.01185 17.5012 7.79851C17.5012 6.58517 16.5176 5.60156 15.3042 5.60156C14.7039 5.60156 14.1597 5.84239 13.7632 6.23271C13.6054 5.73284 13.3741 5.26561 13.082 4.84371C13.7006 4.37777 14.4702 4.10156 15.3042 4.10156C17.346 4.10156 19.0012 5.75674 19.0012 7.79851C19.0012 9.84027 17.346 11.4955 15.3042 11.4955ZM19.9248 19.8987H16.3901C16.7014 19.4736 16.9159 18.969 16.9827 18.3987H19.9248C20.1341 18.3987 20.2991 18.3141 20.3936 18.2112C20.4796 18.1175 20.5169 18.0034 20.4837 17.861C20.2969 17.0607 19.913 16.088 19.1382 15.3208C18.4047 14.5945 17.261 13.9921 15.4231 13.9566C15.2232 13.6945 14.9995 13.437 14.7491 13.1891C14.5144 12.9566 14.262 12.7384 13.9916 12.5362C14.3853 12.4831 14.8044 12.4549 15.2503 12.4549C17.5447 12.4549 19.1291 13.2008 20.1936 14.2549C21.2395 15.2906 21.7206 16.5607 21.9444 17.5202C22.2657 18.8971 21.107 19.8987 19.9248 19.8987Z"
                              fill=""
                          />
                      </svg>
                  </div>

                  <div class="flex items-end justify-between mt-5">
                      <div>
                          <span class="text-sm text-gray-500 dark:text-gray-400">{{ translate('clients') }}</span>
                          <h4 class="mt-2 font-bold text-gray-800 text-title-sm dark:text-white/90">{{ number_format($clientsCount) }}</h4>
                      </div>

                      <span class="flex items-center gap-1 rounded-full bg-success-50 py-0.5 px-2.5 text-sm font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500">
                          <span class="text-sm text-gray-500 dark:text-gray-400">{{ translate('pending') }} : </span>
                          {{ number_format($pendingClientsCount) }}
                      </span>
                  </div>

                  <div class="mt-4 flex justify-end">
                      <a href="{{ route('admin.clients.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
              </div>



              {{-- Contractors widget --}}

              <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] md:p-6">
                  <div class="flex items-center justify-center w-12 h-12 bg-gray-100 rounded-xl dark:bg-gray-800">

                      <svg class="fill-gray-800 dark:fill-white/90" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">

                          <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M8.80443 5.60156C7.59109 5.60156 6.60749 6.58517 6.60749 7.79851C6.60749 9.01185 7.59109 9.99545 8.80443 9.99545C10.0178 9.99545 11.0014 9.01185 11.0014 7.79851C11.0014 6.58517 10.0178 5.60156 8.80443 5.60156ZM5.10749 7.79851C5.10749 5.75674 6.76267 4.10156 8.80443 4.10156C10.8462 4.10156 12.5014 5.75674 12.5014 7.79851C12.5014 9.84027 10.8462 11.4955 8.80443 11.4955C6.76267 11.4955 5.10749 9.84027 5.10749 7.79851ZM4.86252 15.3208C4.08769 16.0881 3.70377 17.0608 3.51705 17.8611C3.48384 18.0034 3.5211 18.1175 3.60712 18.2112C3.70161 18.3141 3.86659 18.3987 4.07591 18.3987H13.4249C13.6343 18.3987 13.7992 18.3141 13.8937 18.2112C13.9797 18.1175 14.017 18.0034 13.9838 17.8611C13.7971 17.0608 13.4132 16.0881 12.6383 15.3208C11.8821 14.572 10.6899 13.955 8.75042 13.955C6.81096 13.955 5.61877 14.572 4.86252 15.3208ZM3.8071 14.2549C4.87163 13.2009 6.45602 12.455 8.75042 12.455C11.0448 12.455 12.6292 13.2009 13.6937 14.2549C14.7397 15.2906 15.2207 16.5607 15.4446 17.5202C15.7658 18.8971 14.6071 19.8987 13.4249 19.8987H4.07591C2.89369 19.8987 1.73504 18.8971 2.05628 17.5202C2.28015 16.5607 2.76117 15.2906 3.8071 14.2549ZM15.3042 11.4955C14.4702 11.4955 13.7006 11.2193 13.0821 10.7533C13.3742 10.3314 13.6054 9.86419 13.7632 9.36432C14.1597 9.75463 14.7039 9.99545 15.3042 9.99545C16.5176 9.99545 17.5012 9.01185 17.5012 7.79851C17.5012 6.58517 16.5176 5.60156 15.3042 5.60156C14.7039 5.60156 14.1597 5.84239 13.7632 6.23271C13.6054 5.73284 13.3741 5.26561 13.082 4.84371C13.7006 4.37777 14.4702 4.10156 15.3042 4.10156C17.346 4.10156 19.0012 5.75674 19.0012 7.79851C19.0012 9.84027 17.346 11.4955 15.3042 11.4955ZM19.9248 19.8987H16.3901C16.7014 19.4736 16.9159 18.969 16.9827 18.3987H19.9248C20.1341 18.3987 20.2991 18.3141 20.3936 18.2112C20.4796 18.1175 20.5169 18.0034 20.4837 17.861C20.2969 17.0607 19.913 16.088 19.1382 15.3208C18.4047 14.5945 17.261 13.9921 15.4231 13.9566C15.2232 13.6945 14.9995 13.437 14.7491 13.1891C14.5144 12.9566 14.262 12.7384 13.9916 12.5362C14.3853 12.4831 14.8044 12.4549 15.2503 12.4549C17.5447 12.4549 19.1291 13.2008 20.1936 14.2549C21.2395 15.2906 21.7206 16.5607 21.9444 17.5202C22.2657 18.8971 21.107 19.8987 19.9248 19.8987Z"
                              fill=""
                          />
                      </svg>

                  </div>

                  <div class="flex items-end justify-between mt-5">
                      <div>
                          <span class="text-sm text-gray-500 dark:text-gray-400">{{ translate('contractors') }}</span>
                          <h4 class="mt-2 font-bold text-gray-800 text-title-sm dark:text-white/90">{{ number_format($contractorsCount) }}</h4>
                      </div>

                      <span class="flex items-center gap-1 rounded-full bg-success-50 py-0.5 px-2.5 text-sm font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500">
                          <span class="text-sm text-gray-500 dark:text-gray-400">{{ translate('pending') }} : </span>
                          {{ number_format($pendingContractorsCount) }}
                      </span>


                  </div>
                  <div class="mt-4 flex justify-end">
                      <a href="{{ route('admin.contractors.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
              </div>
          </div>

      </div>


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
                          <a href="{{ route('admin.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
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
                          {{ translate('ready') }}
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



      {{-- Top clients & contractors --}}
      <div class="col-span-12 space-y-6 xl:col-span-8">

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">

              {{-- Top clients --}}
              <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                      <div class="mb-4 flex items-center justify-between">
                          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('top_clients') }}</h3>
                          <a href="{{ route('admin.clients.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                      </div>
                      <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                          @forelse($topClients as $client)

                          <li class="flex items-center mt-2 justify-between  border border-gray-100 bg-gray-100 rounded-xl dark:bg-gray-800 px-4 py-3 shadow-sm dark:border-gray-800">
                              <div class="min-w-0 {{ $textAlign }}">
                                  <a href="{{ route('admin.clients.show', $client->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                      {{ $client->company_name ?: ($client->person_name ?: $client->email) }}
                                  </a>
                                  <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $client->person_name }}</div>
                              </div>
                              <div class="ml-4 flex shrink-0 items-center gap-2 {{ $isRTL ? 'ml-0 mr-4' : '' }}">
                                  <span class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-200 dark:ring-indigo-900/40">
                                      {{ number_format($client->projects_count) }}
                                  </span>
                              </div>
                          </li>
                          @empty
                          <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                          @endforelse
                      </ul>
                  </div>

              {{-- Top contractors --}}
              <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                  <div class="mb-4 flex items-center justify-between">
                      <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('top_contractors') }}</h3>
                      <a href="{{ route('admin.contractors.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
                  <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                      @forelse($topContractors as $contractor)
                      <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100  px-4 py-3 shadow-sm dark:border-gray-800">
                          <div class="min-w-0 {{ $textAlign }}">
                              <a href="{{ route('admin.contractors.show', $contractor->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                  {{ $contractor->company_name ?: ($contractor->person_name ?: $contractor->email) }}
                              </a>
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
                  <p class="mt-4 text-xs text-gray-500 dark:text-gray-400 {{ $textAlign }}">
                      {{ translate('note') }}: {{ translate('won_projects_based_on_bids') ?? 'Won projects count is based on bids with status = 1.' }}
                  </p>
              </div>


          </div>



      </div>




      {{-- Top projects by bids && Latest projects --}}
      <div class="col-span-12 space-y-6 xl:col-span-8">

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">

              {{-- Top projects by bids --}}
              <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                  <div class="mb-4 flex items-center justify-between">
                      <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('top_projects_by_bids') }}</h3>
                      <a href="{{ route('admin.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
                  <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                      @forelse($topProjectsByBids as $project)
                      <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100  px-4 py-3 shadow-sm dark:border-gray-800">
                          <div class="min-w-0 {{ $textAlign }}">
                              <a href="{{ route('admin.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                  {{ $project->title }}
                              </a>
                              <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                  {{ $project->client?->company_name ?: $project->client?->person_name ?: $project->client?->email }}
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

              {{-- Latest projects --}}
              <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                  <div class="mb-4 flex items-center justify-between">
                      <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('latest_projects') }}</h3>
                      <a href="{{ route('admin.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
                  <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                      @forelse($latestProjects as $project)
                      <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800">
                          <div class="min-w-0 {{ $textAlign }}">
                              <a href="{{ route('admin.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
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
                          <div class="ml-4 shrink-0 text-xs text-gray-500 dark:text-gray-400 {{ $isRTL ? 'ml-0 mr-4 text-right' : '' }}">
                              {{ $project->client?->company_name ?: $project->client?->person_name ?: '' }}
                          </div>
                      </li>
                      @empty
                      <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                      @endforelse
                  </ul>
              </div>
          </div>

      </div>



      {{-- Nearest deadlines && Ready to open projects --}}
      <div class="col-span-12 space-y-6 xl:col-span-8">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6">
              {{-- Nearest deadlines --}}
              <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                  <div class="mb-4 flex items-center justify-between">
                      <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('nearest_deadlines') }}</h3>
                      <a href="{{ route('admin.projects.active') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
                  <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                      @forelse($nearestDeadlineProjects as $project)
                      <li class="bg-gray-100 rounded-xl mt-2 dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800 ">
                          <div class="flex items-start justify-between gap-3">
                              <div class="min-w-0 {{ $textAlign }}">
                                  <a href="{{ route('admin.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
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

              {{-- Ready to open projects --}}
              <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
                  <div class="mb-4 flex items-center justify-between">
                      <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('ready_projects') }}</h3>
                      <a href="{{ route('admin.projects.ready') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
                  </div>
                  <ul class="flex-1 overflow-y-auto custom-scrollbar space-y-3 pr-1">
                      @forelse($readyToOpenProjects as $project)
                      <li class="flex items-center mt-2 justify-between bg-gray-100 rounded-xl dark:bg-gray-800 border border-gray-100 px-4 py-3 shadow-sm dark:border-gray-800">
                          <div class="min-w-0 {{ $textAlign }}">
                              <a href="{{ route('admin.projects.show', $project->id) }}" class="block truncate text-sm font-semibold text-gray-900 hover:underline dark:text-white">
                                  {{ $project->title }}
                              </a>
                              <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $project->deadline?->format('Y-m-d H:i') }}</div>
                          </div>
                          <div class="ml-4 shrink-0 {{ $isRTL ? 'ml-0 mr-4' : '' }}">
                              <span class="rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-100 dark:bg-amber-950/40 dark:text-amber-200 dark:ring-amber-900/40">
                                  {{ translate('ready_for_opening') }}
                              </span>
                          </div>
                      </li>
                      @empty
                      <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ translate('no_data') }}</li>
                      @endforelse
                  </ul>
              </div>
          </div>

      </div>


      {{-- Top majors --}}
      <div class="col-span-12 lg:col-span-4">
      <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
        <div class="mb-4 flex items-center justify-between">
          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('top_majors') }}</h3>
          <a href="{{ route('admin.projects.list') }}" class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">{{ translate('view_all') }}</a>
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



    {{-- Projects creation movement chart --}}
    <div class="col-span-12 lg:col-span-8">
      <div class="h-full min-h-[420px] rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 flex flex-col">
        <div class="mb-4 flex items-center justify-between">
          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ translate('projects_creation_movement') }}</h3>
        </div>
        <div class="custom-scrollbar max-w-full flex-1 overflow-x-auto">
          <div id="adminProjectsCreatedChart" class="min-w-[700px]"></div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const el = document.querySelector('#adminProjectsCreatedChart');
    if (!el || typeof window.ApexCharts === 'undefined') return;

    const labels = @json($projectsCreatedLabels ?? []);
    const series = @json($projectsCreatedSeries ?? []);

    const options = {
      chart: {
        type: 'line',
        height: 320,
        toolbar: { show: false },
        zoom: { enabled: false },
        foreColor: document.documentElement.classList.contains('dark') ? '#9CA3AF' : '#6B7280'
      },
      stroke: { curve: 'smooth', width: 3 },
      markers: { size: 0 },
      grid: {
        borderColor: document.documentElement.classList.contains('dark') ? '#1F2937' : '#E5E7EB',
        strokeDashArray: 4
      },
      series: [{ name: 'Projects', data: series }],
      xaxis: {
        categories: labels,
        labels: { rotate: -45, style: { fontSize: '12px' } }
      },
      yaxis: {
        min: 0,
        forceNiceScale: true
      },
      colors: ['#6366F1'],
      tooltip: { theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
    };

    const chart = new ApexCharts(el, options);
    chart.render();
  });
</script>
@endpush













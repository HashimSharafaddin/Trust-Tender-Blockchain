@extends('layouts.contractor')

@section('content')
    @php
        $isRTL = app()->getLocale() === 'ar';
        $textAlign = $isRTL ? 'text-right' : 'text-left';
    @endphp
    <x-common.page-breadcrumb :pageTitle="translate('alerts')" />

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
        @if($notifications->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-800">
                            <th class="{{ $textAlign }} px-4 py-3 text-theme-sm font-semibold text-gray-800 dark:text-white/90">{{ translate('notification') }}</th>
                            <th class="{{ $textAlign }} px-4 py-3 text-theme-sm font-semibold text-gray-800 dark:text-white/90">{{ translate('date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($notifications as $notification)
                            @php
                                $data = $notification->data ?? [];
                                $type = $data['type'] ?? 'default';
                                $title = translate(\App\Helpers\NotificationHelper::getTitleKey($type));
                                $description = \App\Helpers\NotificationHelper::formatDescription($type, $data);
                                $createdAt = $notification->created_at->format('Y-m-d H:i:s');
                                $routeUrl = \App\Helpers\NotificationHelper::getRouteUrl($type, $data, $notification);
                            @endphp
                            <tr class="border-b border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer" onclick="window.location.href='{{ $routeUrl }}'">
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-900 dark:text-white">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-gray-800 dark:text-white/90 mb-1">
                                            {{ $title }}
                                        </span>
                                        <span class="text-gray-600 dark:text-gray-400 text-xs">
                                            {{ $description }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 {{ $textAlign }} text-sm text-gray-600 dark:text-gray-400">
                                    {{ $createdAt }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $notifications->links() }}
            </div>
        @else
            <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                {{ translate('no_notifications') }}
            </div>
        @endif
    </div>
@endsection


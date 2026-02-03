@extends('layouts.contractor')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('projects_list')" />
    <div class="space-y-6">
        <div class="rounded-lg bg-white p-6 dark:bg-gray-900">
            <p class="text-gray-700 dark:text-gray-400">{{ translate('projects_list') }}</p>
        </div>
    </div>
@endsection








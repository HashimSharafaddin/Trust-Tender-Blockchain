@extends('layouts.contractor')

@section('content')
    <x-common.page-breadcrumb :pageTitle="translate('completed_projects')" />
    
    <div class="space-y-6">
        @include('contractor-views.pages.projects._filters')
        @include('contractor-views.pages.projects.view._grid', ['projects' => $projects])
    </div>
@endsection


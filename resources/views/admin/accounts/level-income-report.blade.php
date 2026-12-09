@extends('layouts.admin')

@section('title', 'Level Income Report — ' . config('app.name'))
@section('page-title', 'Level Income Report')
@section('page-subtitle', 'Dashboard › Accounts › Level Income Report')

@section('content')
    @include('admin.accounts.partials.income-report-body', [
        'title' => 'Level Income Report',
        'routeName' => 'admin.accounts.level-income-report',
        'tableId' => 'level-income-report-table',
    ])
@endsection

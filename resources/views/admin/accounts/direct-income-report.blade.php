@extends('layouts.admin')

@section('title', 'Direct Income Report — ' . config('app.name'))
@section('page-title', 'Direct Income Report')
@section('page-subtitle', 'Dashboard › Accounts › Direct Income Report')

@section('content')
    @include('admin.accounts.partials.income-report-body', [
        'title' => 'Direct Income Report',
        'routeName' => 'admin.accounts.direct-income-report',
        'tableId' => 'direct-income-report-table',
    ])
@endsection

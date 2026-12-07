@extends('layouts.app')

@section('title', '403 — Unauthorized Action')

@section('content')
    <div class="max-w-xl mx-auto rounded-xl border border-red-200 bg-white p-8 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-red-700">403 Forbidden</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Access Restricted</h1>
        <p class="mt-2 text-sm text-slate-600">
            {{ $message ?? 'You do not have permission to access this resource.' }}
        </p>
        <div class="mt-6">
            <a href="{{ url('/') }}" class="inline-flex items-center rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">
                Return Home
            </a>
        </div>
    </div>
@endsection

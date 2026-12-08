@extends('layouts.admin')

@section('title', 'Add Category — ' . config('app.name'))
@section('page-title', 'Add Category')

@section('content')
    <div class="space-y-6 w-full">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Add Category</h2>
            </div>
            <form method="POST" action="{{ route('admin.leads.categories.store') }}" class="p-6 space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-12 items-center">
                    <label for="cat-name" class="sm:col-span-3 text-xs font-semibold text-slate-700">Category Name *</label>
                    <div class="sm:col-span-5">
                        <input id="cat-name" name="name" type="text" required placeholder="e.g. Plot, Villa, Open Plot, Flat" class="form-control">
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.leads.categories') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Category List ({{ $categories->count() }})</h2>
            </div>
            <div class="p-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-semibold">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">#</th>
                            <th class="px-4 py-2.5 text-left">Category Name</th>
                            <th class="px-4 py-2.5 text-left">Status</th>
                            <th class="px-4 py-2.5 text-center w-32">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($categories as $category)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-medium text-slate-700">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $category->name }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <button type="button" command="show-modal" commandfor="edit-cat-{{ $category->id }}" class="text-blue-600 hover:underline font-semibold cursor-pointer">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-500">No categories added yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @foreach ($categories as $category)
        <x-ui.modal id="edit-cat-{{ $category->id }}" :title="'Edit Category — ' . $category->name">
            <form method="POST" action="{{ route('admin.leads.categories.update', $category) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category Name *</label>
                    <input name="name" type="text" value="{{ $category->name }}" required class="form-control">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="h-4 w-4 accent-emerald-700">
                    <span>Active</span>
                </label>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">Update Category</button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
@endsection

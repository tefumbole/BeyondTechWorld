@extends('beyond.auth.layout')

@section('title', 'Reset password')

@php
    $title = 'Reset password';
    $header = '<h1 class="text-2xl font-bold text-brand-blue">Choose a new password</h1>';
@endphp

@section('auth_body')
    <p class="text-sm text-gray-600 mb-4">This link is for {{ $name !== '' ? $name : 'your account' }}. After you save, your student dashboard opens.</p>
    @if($errors->any())
        <div class="mb-3 rounded-md bg-red-50 border border-red-100 text-red-700 text-sm px-3 py-2">
            @foreach($errors->all() as $error) <div>{{ $error }}</div> @endforeach
        </div>
    @endif
    <form method="POST" action="{{ url('/forgot-password/link/'.$token) }}" class="space-y-4">
        @csrf
        <div>
            <label class="text-sm font-semibold text-gray-700">Username</label>
            <input type="text" name="username" required minlength="3" maxlength="100"
                   value="{{ old('username', $username) }}"
                   class="w-full mt-1 rounded-md border border-gray-200 px-3 py-2">
        </div>
        <div>
            <label class="text-sm font-semibold text-gray-700">New Password</label>
            <input type="password" name="password" required minlength="8" class="w-full mt-1 rounded-md border border-gray-200 px-3 py-2">
        </div>
        <div>
            <label class="text-sm font-semibold text-gray-700">Confirm Password</label>
            <input type="password" name="password_confirmation" required class="w-full mt-1 rounded-md border border-gray-200 px-3 py-2">
        </div>
        <button type="submit" class="w-full bg-brand-blue text-white font-bold py-3 rounded-md">Save and open dashboard</button>
    </form>
@endsection

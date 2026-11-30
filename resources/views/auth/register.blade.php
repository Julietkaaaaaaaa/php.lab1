@extends('layouts.app')

@section('title', 'Реєстрація')

@section('content')
<div class="card mx-auto shadow-sm" style="max-width: 480px;">
    <div class="card-header bg-transparent border-secondary-subtle">
        <h3 class="mb-0 text-white">Реєстрація</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('register') }}" method="POST">
            @csrf
            <x-form.input name="first_name" label="Ім'я" required autofocus />
            <x-form.input name="last_name" label="Прізвище" required />
            <x-form.input name="phone" label="Телефон" placeholder="+380..." required />
            <x-form.input name="email" label="Електронна пошта" type="email" required />
            <x-form.input name="password" label="Пароль" type="password" required />
            <x-form.input name="password_confirmation" label="Підтвердження пароля" type="password" required />
            <button type="submit" class="btn btn-accent w-100">Зареєструватися</button>
        </form>
    </div>
</div>
@endsection
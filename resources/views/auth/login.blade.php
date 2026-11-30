@extends('public.layout')
@section('title', 'تسجيل الدخول')
@section('content')
    <main style="text-align:center;padding-top:15vh">
        <h1>ادخل على قائمتك</h1>
        <a class="btn" href="{{ url('/auth/google/redirect') }}">الدخول بجوجل</a>
        @if ($facebookEnabled)<a class="btn outline" href="{{ url('/auth/facebook/redirect') }}">الدخول بفيسبوك</a>@endif
        @if (app()->environment('local'))
            <p style="margin-top:2.5rem">
                <small>للتجربة المحلية من غير جوجل (dev only):</small><br>
                <a class="btn outline" href="{{ route('dev.login', 'merchant') }}">دخول كتاجر تجريبي</a>
                <a class="btn outline" href="{{ route('dev.login', 'admin') }}">دخول كأدمن</a>
            </p>
        @endif
    </main>
@endsection

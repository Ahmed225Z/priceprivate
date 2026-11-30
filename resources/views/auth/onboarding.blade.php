@extends('public.layout')
@section('title', 'اعمل قائمتك')
@section('content')
    <h1>بيانات المحل</h1>
    <form method="POST" action="{{ url('/onboarding') }}" style="max-width:540px;margin:0 auto">
        @csrf
        @php
            $field = fn ($n, $l, $t = 'text') => print('<label class="field">'.e($l).'<input class="input" name="'.$n.'" type="'.$t.'" value="'.e(old($n)).'">'.($errors->has($n) ? '<span class="error">'.e($errors->first($n)).'</span>' : '').'</label>');
        @endphp
        @php $field('store_name', 'اسم المحل') @endphp
        @php $field('slug', 'رابط المحل (إنجليزي)') @endphp
        <label class="field">المحافظة
            <select class="input" name="governorate">
                @foreach ($governorates as $g)<option value="{{ $g }}" @selected(old('governorate') === $g)>{{ $g }}</option>@endforeach
            </select>
            @error('governorate')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label class="field">النشاط
            <select class="input" name="business_type">
                @foreach ($businessTypes as $b)<option value="{{ $b }}" @selected(old('business_type') === $b)>{{ $b }}</option>@endforeach
            </select>
            @error('business_type')<span class="error">{{ $message }}</span>@enderror
        </label>
        @php $field('phone', 'رقم التليفون', 'tel') @endphp
        @php $field('whatsapp', 'واتساب (اختياري)', 'tel') @endphp
        @php $field('address', 'العنوان (اختياري)') @endphp
        <button class="btn" style="width:100%;border:0">كمّل</button>
    </form>
@endsection

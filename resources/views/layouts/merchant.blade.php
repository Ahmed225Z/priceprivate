<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | لوحة التاجر</title>
    <meta name="robots" content="noindex,nofollow">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body style="background:var(--surface-2)">
    @if (session('impersonator_id'))
        <form method="POST" action="{{ route('admin.impersonate.leave') }}" class="impersonation-bar">
            @csrf أنت داخل كتاجر ({{ auth()->user()?->name }}) <button style="margin-inline-start:8px">رجوع للأدمن</button>
        </form>
    @endif
    @php($path = request()->path())
    @php($mx = auth()->user()->merchant)
    @php($mxPlan = $mx ? ($mx->activeSubscription()->with('plan')->first()?->plan ?? \App\Models\Plan::where('code', \App\Models\Plan::FREE)->first()) : null)
    @php($items = [
        ['dashboard', 'الرئيسية', 'store', $path === 'dashboard'],
        ['dashboard/products', 'الأسعار', 'tag', str_starts_with($path, 'dashboard/products')],
        ['dashboard/categories', 'الأقسام', 'menu', str_starts_with($path, 'dashboard/categories')],
        ['dashboard/qr', 'الأكواد', 'qr-code', str_starts_with($path, 'dashboard/qr')],
        ['dashboard/print', 'الطباعة', 'printer', str_starts_with($path, 'dashboard/print')],
        ['dashboard/subscription', 'الاشتراك', 'credit-card', str_starts_with($path, 'dashboard/subscription')],
    ])
    <div class="mx-shell">
        <aside class="mx-side" aria-label="القائمة الجانبية">
            <div class="mx-brand"><b>{{ $mx?->store_name }}</b><span class="chip">{{ $mxPlan?->name }}</span></div>
            <nav>
                @foreach ($items as [$u, $l, $ic, $on])
                    <a href="{{ url($u) }}" @if ($on) aria-current="page" @endif><x-ui.icon :name="$ic" :size="20" />{{ $l }}</a>
                @endforeach
            </nav>
        </aside>
        <div class="mx-main">
            <div class="mx-top"><b>{{ $mx?->store_name }}</b><a class="muted" href="{{ url('/dashboard/subscription') }}">الاشتراك</a></div>
            <div class="mx">
                @if (session('notice'))<div class="notice {{ session('notice_kind') === 'success' ? 'success' : '' }}" role="status">{{ session('notice') }}</div>@endif
                @if ($errors->any())<div class="notice" style="background:var(--danger-bg)">{{ $errors->first() }}</div>@endif
                @yield('content')
            </div>
        </div>
    </div>
    <nav class="mx-nav" aria-label="التنقل">
        @foreach (array_slice($items, 0, 5) as [$u, $l, $ic, $on])
            <a href="{{ url($u) }}" @if ($on) aria-current="page" @endif><x-ui.icon :name="$ic" :size="22" />{{ $l }}</a>
        @endforeach
    </nav>
    @stack('scripts')
</body>
</html>

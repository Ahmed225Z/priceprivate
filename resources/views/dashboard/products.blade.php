@extends('layouts.merchant')
@section('title', 'الأسعار')
@section('content')
    <div class="page-head">
        <h1>الأسعار</h1>
        <button type="button" class="btn" id="nd-open"><x-ui.icon name="plus" :size="18" /> منتج جديد</button>
    </div>
    <div class="pe-tools">
        <div class="pe-tools-row">
            <input class="input" id="pe-q" type="search" placeholder="دوّر على منتج" aria-label="بحث">
            <button class="btn" type="submit" form="pe-form" id="pe-save-top">حفظ كل الأسعار <span id="pe-count-top"></span></button>
        </div>
        <div class="pe-chips" role="group" aria-label="فلتر القسم">
            <button type="button" class="pe-chip" data-cat="" aria-pressed="true">كل الأقسام ({{ $products->count() }})</button>
            @foreach ($products->groupBy(fn ($p) => $p->category?->name ?? 'بدون قسم') as $cat => $items)
                <button type="button" class="pe-chip" data-cat="{{ $cat }}" aria-pressed="false">{{ $cat }} ({{ $items->count() }})</button>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ url('/dashboard/products/prices') }}" id="pe-form">
        @csrf
        @php($groups = $products->groupBy(fn ($p) => $p->category?->name ?? 'بدون قسم'))
        @forelse ($groups as $cat => $items)
            <div class="pe-group" data-cat="{{ $cat }}">
                <div class="pe-cat">{{ $cat }} <span class="muted">({{ $items->count() }})</span></div>
                <div class="pe-list">
                    @foreach ($items as $p)
                        <div class="pe-row" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-cat="{{ $cat }}">
                            <span class="handle" aria-hidden="true">⋮⋮</span>
                            <span class="nm">{{ $p->name }}<span class="cat-chip">{{ $cat }}</span>@if (! $p->is_visible) <span class="chip warn">مخفي</span>@endif</span>
                            <input name="prices[{{ $p->id }}]" inputmode="decimal" value="{{ $p->price }}" data-orig="{{ $p->price }}" placeholder="السعر" aria-label="سعر {{ $p->name }}">
                            <input class="pe-link" name="links[{{ $p->id }}]" type="url" dir="ltr" value="{{ $p->external_url }}" data-orig="{{ $p->external_url }}" placeholder="رابط خارجي (اختياري)" aria-label="رابط خارجي {{ $p->name }}">
                            <div class="acts">
                                <button type="submit" form="t-{{ $p->id }}">{{ $p->is_visible ? 'إخفاء' : 'إظهار' }}</button>
                                <a href="{{ url('/qr/'.$p->public_code.'.png') }}" download>تحميل QR</a>
                                <button type="submit" form="d-{{ $p->id }}" onclick="return confirm('تمسح {{ $p->name }}؟')">حذف</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="empty">لسه مفيش منتجات. ضيف أول منتج من تحت.</div>
        @endforelse
        <div class="empty pe-empty" id="pe-none" hidden>مفيش منتجات مطابقة. جرّب كلمة تانية أو اختار «كل الأقسام».</div>
        <div class="savebar"><button class="btn" id="pe-save" type="submit">حفظ كل الأسعار <span id="pe-count"></span></button></div>
    </form>

    @foreach ($products as $p)
        <form id="t-{{ $p->id }}" method="POST" action="{{ url('/dashboard/products/'.$p->public_code.'/toggle') }}">@csrf</form>
        <form id="d-{{ $p->id }}" method="POST" action="{{ url('/dashboard/products/'.$p->public_code) }}">@csrf @method('DELETE')</form>
    @endforeach

    <dialog class="nd" id="nd" @if ($errors->any() && session()->hasOldInput()) data-open @endif>
    <h2>منتج جديد</h2>
    @if ($errors->any() && session()->hasOldInput())<div class="notice" role="alert" style="background:var(--danger-bg)">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ url('/dashboard/products') }}" enctype="multipart/form-data">
        @csrf
        <label class="field">اسم المنتج<input name="name" required value="{{ old('name') }}"></label>
        <label class="field">السعر<input name="price" inputmode="decimal" value="{{ old('price') }}"></label>
        <label class="field">رابط خارجي (اختياري)<input type="url" name="external_url" dir="ltr" placeholder="https://example.com/product" value="{{ old('external_url') }}"><small class="muted">لو عندك موقع بتبيع عليه، كود QR هيوصّل الزبون لصفحة المنتج عندك بسعرك. سيبه فاضي لو مفيش موقع.</small></label>
        <label class="field">الوحدة<input name="unit" placeholder="كيلو، لتر..."></label>
        <label class="field">الصورة<input type="file" name="image" accept="image/*"></label>
        <label class="field">القسم
            <select name="category_id"><option value="">بدون قسم</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        </label>
        <button class="btn">إضافة</button>
        <button class="btn outline" type="button" id="nd-close">إلغاء</button>
    </form>
    </dialog>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        (function () {
            var count = document.getElementById('pe-count');
            function refresh() {
                var n = document.querySelectorAll('.pe-row.changed').length;
                count.textContent = n ? '(' + n + ' اتغيّر)' : '';
                document.getElementById('pe-count-top').textContent = count.textContent;
            }
            document.querySelectorAll('.pe-row input').forEach(function (i) {
                i.addEventListener('input', function () {
                    i.closest('.pe-row').classList.toggle('changed', i.value !== i.dataset.orig);
                    refresh();
                });
            });
            var cat = '';
            function applyFilter() {
                var q = document.getElementById('pe-q').value.trim();
                var shown = 0;
                document.querySelectorAll('.pe-row').forEach(function (r) {
                    var ok = (!q || r.dataset.name.indexOf(q) !== -1) && (!cat || r.dataset.cat === cat);
                    r.hidden = !ok; if (ok) shown++;
                });
                document.querySelectorAll('.pe-group').forEach(function (g) {
                    g.hidden = !g.querySelector('.pe-row:not([hidden])');
                });
                document.getElementById('pe-none').hidden = shown > 0;
            }
            document.getElementById('pe-q').addEventListener('input', applyFilter);
            document.querySelectorAll('.pe-chip').forEach(function (c) {
                c.addEventListener('click', function () {
                    cat = c.dataset.cat;
                    document.querySelectorAll('.pe-chip').forEach(function (x) { x.setAttribute('aria-pressed', x === c ? 'true' : 'false'); });
                    applyFilter();
                });
            });
            var nd = document.getElementById('nd');
            document.getElementById('nd-open').addEventListener('click', function () { nd.showModal(); });
            document.getElementById('nd-close').addEventListener('click', function () { nd.close(); });
            if (nd.hasAttribute('data-open')) nd.showModal();
            if (window.Sortable) {
                document.querySelectorAll('.pe-list').forEach(function (el) {
                    Sortable.create(el, { animation: 150, handle: '.handle', onEnd: function () {
                        var ids = Array.from(document.querySelectorAll('.pe-row')).map(function (e) { return e.dataset.id; });
                        fetch('{{ url('/dashboard/products/reorder') }}', { method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'}, body: JSON.stringify({ids: ids}) });
                    }});
                });
            }
        })();
    </script>
    @endpush
@endsection

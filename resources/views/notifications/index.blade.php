@if(auth()->user()->role === 'psychologist')
<x-psychologist-shell title="اعلان‌ها"><div class="notifications-page">@include('notifications.partials.list')</div></x-psychologist-shell>
@else
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>اعلان‌ها</title><style>body{font-family:Tahoma,sans-serif;background:#f7f8f4;color:#172e2b}main{max-width:800px;margin:2rem auto;padding:1rem}article{background:white;border:1px solid #ddd;border-radius:12px;padding:1rem;margin:1rem 0}button{padding:.5rem}</style></head><body><main>
<a href="{{ auth()->user()->role === 'admin' ? '/admin' : (auth()->user()->role === 'psychologist' ? '/psychologist' : '/client') }}">بازگشت به پنل</a>@include('notifications.partials.list')</main></body></html>

@endif

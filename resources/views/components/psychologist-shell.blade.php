@props(['title'])
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | پنل مشاور</title>
    <link rel="stylesheet" href="{{ asset('css/counselor-shell.css') }}">
</head>
<body>
<div class="panel">
    <aside class="sidebar">
        <a class="brand" href="{{ url('/psychologist') }}">{{ config('app.name') }}</a>
        <details class="mobile-navigation" open><summary>منوی پنل</summary><nav aria-label="منوی پنل">
            <a href="{{ url('/psychologist') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20H3z"/><path d="M9 20v-6h6v6"/></svg> <span>داشبورد</span></a>
            <details @if(request()->routeIs('psychologist.manual-call')) open @endif><summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 3l4 4-2 3c1.5 3 3 4.5 6 6l3-2 4 4-2 3C10 22 2 14 2 6z"/></svg> <span>VOIP</span></summary><a class="{{ request()->routeIs('psychologist.manual-call') ? 'active' : '' }}" href="{{ route('psychologist.manual-call') }}">تماس دستی مشاور</a></details>
            <details @if(request()->routeIs('psychologist.invoices')) open @endif><summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 12h8M8 16h5"/></svg> <span>فاکتورها</span></summary><a class="{{ request()->routeIs('psychologist.invoices') ? 'active' : '' }}" href="{{ route('psychologist.invoices') }}">فهرست فاکتورها</a></details>
            <details @if(request()->routeIs('psychologist.clients.*', 'psychologist.cases.*', 'psychologist.referrals.*', 'psychologist.case-intake', 'psychologist.credit-lookup')) open @endif><summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2zM5 13a3 3 0 1 1 2-5.3M19 13a3 3 0 1 0-2-5.3"/></svg> <span>مراجع</span></summary>
                <a class="{{ request()->routeIs('psychologist.credit-lookup') ? 'active' : '' }}" href="{{ route('psychologist.credit-lookup') }}">استعلام شارژ خط</a>
                <a class="{{ request()->routeIs('psychologist.case-intake') ? 'active' : '' }}" href="{{ route('psychologist.case-intake') }}">تشکیل پرونده</a>
                <a class="{{ request()->routeIs('psychologist.clients.*', 'psychologist.cases.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.clients.*')) aria-current="page" @endif href="{{ route('psychologist.clients.index') }}">مراجعان من</a>
                <a class="{{ request()->routeIs('psychologist.referrals.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.referrals.*')) aria-current="page" @endif href="{{ route('psychologist.referrals.index') }}">ارجاع‌های ورودی</a>
            </details>
            <details @if(request()->routeIs('appointments.*', 'psychologist.calendar', 'psychologist.availability.*', 'psychologist.assessments.*', 'psychologist.appointment-intake', 'psychologist.appointment-lookup')) open @endif><summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h6"/></svg> <span>مشاوره</span></summary>
                <a class="{{ request()->routeIs('psychologist.appointment-intake') ? 'active' : '' }}" href="{{ route('psychologist.appointment-intake') }}">ثبت نوبت مشاوره</a>
                <a class="{{ request()->routeIs('psychologist.appointment-lookup') && request()->route('action') === 'cancel' ? 'active' : '' }}" href="{{ route('psychologist.appointment-lookup', 'cancel') }}">لغو نوبت مشاوره</a>
                <a class="{{ request()->routeIs('psychologist.appointment-lookup') && request()->route('action') === 'change' ? 'active' : '' }}" href="{{ route('psychologist.appointment-lookup', 'change') }}">تغییر نوبت و مشاور</a>
                <a class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}" @if(request()->routeIs('appointments.*')) aria-current="page" @endif href="{{ route('appointments.index') }}">نمایش نوبت‌ها</a>
                <a class="{{ request()->routeIs('psychologist.calendar') ? 'active' : '' }}" @if(request()->routeIs('psychologist.calendar')) aria-current="page" @endif href="{{ route('psychologist.calendar') }}">تقویم نوبت‌ها</a>
                <a class="{{ request()->routeIs('psychologist.availability.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.availability.*')) aria-current="page" @endif href="{{ route('psychologist.availability.index') }}">برنامهٔ کاری</a>
                <a class="{{ request()->routeIs('psychologist.assessments.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.assessments.*')) aria-current="page" @endif href="{{ route('psychologist.assessments.index') }}">فهرست ارزیابی‌ها</a>
            </details>
        </nav></details>
    </aside>
    <div class="workspace">
        <header class="topbar"><a class="quick-call" href="{{ route('psychologist.manual-call') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 3l4 4-2 3c1.5 3 3 4.5 6 6l3-2 4 4-2 3C10 22 2 14 2 6z"/></svg> تماس دستی</a><span class="topbar-spacer" aria-hidden="true"></span><div class="topbar-user"><a class="refresh-link" href="{{ request()->fullUrl() }}">↻ <span>به‌روزرسانی مجدد</span></a><a href="{{ route('notifications.index') }}" aria-label="اعلان‌ها"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 17h14l-2-3V9a5 5 0 0 0-10 0v5zM10 20h4"/></svg></a><a class="topbar-tool" href="{{ route('psychologist.calendar') }}" aria-label="تقویم نوبت‌ها"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg></a><a class="topbar-tool" href="{{ route('psychologist.profile-settings') }}" aria-label="تنظیمات"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/></svg></a><a href="{{ route('psychologist.profile-settings') }}"><span class="user-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ auth()->user()->name }}</span></a></div></header>
        <main><div class="breadcrumb"><a href="{{ url('/psychologist') }}">داشبورد</a><span> / </span>{{ $title }}</div><section class="content-card">{{ $slot }}</section></main>
        <footer>{{ config('app.name') }}</footer>
        <a class="settings-tab" href="{{ route('psychologist.profile-settings') }}" aria-label="تنظیمات پروفایل"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 2.5 14 4l2.5-.2 1 2.3 2.2 1 .1 2.5 1.7 2-1.7 2-.1 2.5-2.2 1-1 2.3L14 20l-2 1.5L10 20l-2.5.2-1-2.3-2.2-1-.1-2.5-1.7-2 1.7-2 .1-2.5 2.2-1 1-2.3L10 4z"/><circle cx="12" cy="12" r="3"/></svg></a>
    </div>
</div>
<script>
    (() => {
        const navigation = document.querySelector('.mobile-navigation');
        const mobile = window.matchMedia('(max-width: 700px)');
        const adjustNavigation = () => { navigation.open = !mobile.matches; };
        adjustNavigation();
        mobile.addEventListener('change', adjustNavigation);
    })();
</script>
</body>
</html>

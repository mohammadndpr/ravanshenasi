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
        <a class="brand" href="{{ url('/psychologist') }}">مرکز مشاوره</a>
        <nav aria-label="منوی پنل">
            <a href="{{ url('/psychologist') }}">⌂ <span>داشبورد</span></a>
            <details open><summary>♧ <span>مراجع</span></summary>
                <a class="{{ request()->routeIs('psychologist.clients.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.clients.*')) aria-current="page" @endif href="{{ route('psychologist.clients.index') }}">مراجعان من</a>
                <a class="{{ request()->routeIs('psychologist.referrals.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.referrals.*')) aria-current="page" @endif href="{{ route('psychologist.referrals.index') }}">ارجاع‌های ورودی</a>
            </details>
            <details open><summary>▣ <span>مشاوره</span></summary>
                <a class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}" @if(request()->routeIs('appointments.*')) aria-current="page" @endif href="{{ route('appointments.index') }}">نمایش نوبت‌ها</a>
                <a class="{{ request()->routeIs('psychologist.calendar') ? 'active' : '' }}" @if(request()->routeIs('psychologist.calendar')) aria-current="page" @endif href="{{ route('psychologist.calendar') }}">تقویم نوبت‌ها</a>
                <a class="{{ request()->routeIs('psychologist.availability.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.availability.*')) aria-current="page" @endif href="{{ route('psychologist.availability.index') }}">برنامهٔ کاری</a>
                <a class="{{ request()->routeIs('psychologist.assessments.*') ? 'active' : '' }}" @if(request()->routeIs('psychologist.assessments.*')) aria-current="page" @endif href="{{ route('psychologist.assessments.index') }}">فهرست ارزیابی‌ها</a>
            </details>
        </nav>
    </aside>
    <div class="workspace">
        <header class="topbar"><span class="topbar-title">{{ $title }}</span><div class="topbar-user"><a href="{{ route('notifications.index') }}" aria-label="اعلان‌ها">♧</a><a href="{{ route('psychologist.profile-settings') }}">{{ auth()->user()->name }}</a></div></header>
        <main><div class="breadcrumb"><a href="{{ url('/psychologist') }}">داشبورد</a><span> / </span>{{ $title }}</div><section class="content-card">{{ $slot }}</section></main>
        <footer>پنل مشاور</footer>
    </div>
</div>
</body>
</html>

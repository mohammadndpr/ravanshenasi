<x-psychologist-shell title="ثبت نوبت مشاوره">
<div class="intake-card">
<label for="intake-counselor">مشاور</label>
<select id="intake-counselor"><option>{{ auth()->user()->name }}</option></select>
<label for="intake-specialty">تخصص</label>
<select id="intake-specialty"><option value="">انتخاب تخصص</option></select>
<button type="button" disabled>نمایش نوبت‌های مشاور</button>
<p>ثبت نوبت از این صفحه در دسترس نیست.</p>
</div>
<details class="booking-layout">
<summary>انتخاب تاریخ و زمان</summary>
<div class="booking-grid">
<section class="booking-counselor"><div class="booking-avatar" aria-hidden="true"></div><h2>{{ auth()->user()->name }}</h2><p>مشاور</p><strong>تخصص</strong><p>تخصص انتخاب نشده است.</p></section>
<section class="booking-slots"><div class="booking-fields"><label>شماره یا شناسه مراجع<input type="text" disabled></label><label>نام مراجع<input type="text" disabled></label><label>موضوع مشاوره<select disabled><option>انتخاب موضوع</option></select></label></div><p>زمانی برای نمایش در دسترس نیست.</p><button type="button" disabled>دریافت اولین نوبت خالی</button></section>
<section class="booking-calendar">
@php
    $today = now()->startOfDay();
    $month = \App\Support\PersianDate::monthStart($today);
    $nextMonth = \App\Support\PersianDate::nextMonthStart($month);
    $firstDay = $month->copy()->subDays(($month->dayOfWeek + 1) % 7);
    $lastDay = $nextMonth->copy()->addDays((7 - (($nextMonth->dayOfWeek + 1) % 7)) % 7);
@endphp
<div class="booking-calendar-header">{{ \App\Support\PersianDate::format($today) }}</div>
<table><caption>{{ \App\Support\PersianDate::format($month) }}</caption><thead><tr>@foreach(['ش','ی','د','س','چ','پ','ج'] as $weekday)<th scope="col">{{ $weekday }}</th>@endforeach</tr></thead><tbody>
@for($day = $firstDay->copy(); $day->lessThan($lastDay); $day->addDay())
@if($loopIndex = (($firstDay->diffInDays($day)) % 7) === 0)<tr>@endif
<td class="{{ $day->isSameDay($today) ? 'selected' : '' }}">{{ substr(\App\Support\PersianDate::format($day), -2) }}</td>
@if((($firstDay->diffInDays($day)) % 7) === 6)</tr>@endif
@endfor
</tbody></table>
</section>
</div><p class="booking-note">انتخاب و ثبت زمان از این نما در دسترس نیست.</p>
</details>
</x-psychologist-shell>

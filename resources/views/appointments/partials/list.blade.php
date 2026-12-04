
    <div class="top"><h1>نوبت‌های من</h1><a href="{{ auth()->user()->role === 'psychologist' ? '/psychologist' : '/client' }}">بازگشت به پنل</a></div>
    @if(auth()->user()->role === 'psychologist')<div class="appointment-toolbar"><a class="appointment-new" href="{{ route('psychologist.appointment-intake') }}">+ ثبت نوبت مشاوره</a><details class="filter-drawer"><summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 2v-7z"/></svg> فیلترها</summary>@endif
    <form method="get" aria-label="فیلتر نوبت‌ها" class="filters">
        <label>وضعیت نوبت<br><select name="status"><option value="">همه</option>@foreach(['pending_payment'=>'در انتظار پرداخت','confirmed'=>'تأییدشده','completed'=>'برگزارشده','cancelled'=>'لغوشده','expired'=>'منقضی‌شده'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>وضعیت جلسه<br><select name="session_status"><option value="">همه</option>@foreach(['not_started'=>'شروع‌نشده','technical_issue'=>'اختلال فنی گزارش‌شده','incomplete'=>'ناتمام گزارش‌شده'] as $value => $label)<option value="{{ $value }}" @selected(request('session_status') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>{{ auth()->user()->role === 'client' ? 'نام روان‌شناس' : 'نام مراجع' }}<br><input name="person" value="{{ request('person') }}" maxlength="100" autocomplete="off"></label>
        <label>تاریخ شمسی نوبت از<br><input name="from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('from') }}"></label>
        <label>تاریخ شمسی نوبت تا<br><input name="until" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('until') }}"></label>
        <label>تاریخ شمسی ثبت از<br><input name="booked_from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('booked_from') }}"></label>
        <label>تاریخ شمسی ثبت تا<br><input name="booked_until" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('booked_until') }}"></label>
        <label>تاریخ شمسی لغو از<br><input name="cancelled_from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('cancelled_from') }}"></label>
        <label>تاریخ شمسی لغو تا<br><input name="cancelled_until" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('cancelled_until') }}"><span class="muted">فقط نوبت‌هایی که رویداد لغو ثبت‌شده دارند.</span></label>
        <label>نوع درخواست تغییر<br><select name="change_type"><option value="">همه</option>@foreach(['cancel'=>'لغو','reschedule'=>'تغییر زمان'] as $value=>$label)<option value="{{ $value }}" @selected(request('change_type') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>وضعیت درخواست تغییر<br><select name="change_status"><option value="">همه</option>@foreach(['open'=>'درخواست‌های باز','pending'=>'در انتظار بررسی','under_review'=>'در حال بررسی','rejected'=>'ردشده'] as $value=>$label)<option value="{{ $value }}" @selected(request('change_status') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>علت درخواست تغییر<br><select name="change_reason"><option value="">همه</option>@foreach(['client_request'=>'درخواست مراجع','schedule_change'=>'تغییر برنامه','illness'=>'بیماری','technical'=>'مشکل فنی','other'=>'سایر'] as $value=>$label)<option value="{{ $value }}" @selected(request('change_reason') === $value)>{{ $label }}</option>@endforeach</select></label>
        @if(auth()->user()->role === 'psychologist')
        <label>مقایسه با برنامهٔ کاری فعلی<br><select name="out_of_hours"><option value="">همه</option><option value="1" @selected(request('out_of_hours') === '1')>خارج از برنامهٔ فعلی</option></select><span class="muted">تغییر برنامه پس از رزرو می‌تواند نتیجه را تغییر دهد.</span></label>
        @endif
        @if(auth()->user()->role === 'psychologist' && config('app.clinical_case_access_enabled'))
        <label>یادداشت نوبت‌های گذشته<br><select name="needs_note"><option value="">همه</option><option value="1" @selected(request('needs_note') === '1')>فاقد یادداشت نهایی</option></select></label>
        @endif
        <div class="filter-actions"><button class="btn" type="submit">اعمال فیلتر</button><a href="{{ route('appointments.index') }}">پاک کردن</a></div>
    </form>
    @if(auth()->user()->role === 'psychologist')</details></div>@endif
    @if ($errors->any())<div role="alert" class="status">{{ $errors->first() }}</div>@endif
    @if(session('status'))<div class="status">{{ session('status') }}</div>@endif
    @if(auth()->user()->role === 'psychologist')
    <div class="appointment-table-wrap"><table class="appointment-table"><thead><tr><th>شناسه نوبت</th><th>مراجع</th><th>مشاور</th><th>تاریخ و ساعت</th><th>وضعیت نوبت</th><th>وضعیت جلسه</th><th>عملیات</th></tr></thead><tbody>
    @endif
    @forelse($appointments as $appointment)
        @php
            $otherParty = auth()->user()->role === 'client' ? $appointment->psychologist : $appointment->client;
            $canJoin = $appointment->status === 'confirmed' && now()->between($appointment->starts_at->copy()->subMinutes(15), $appointment->ends_at->copy()->addMinutes(30));
            $statusLabels = ['pending_payment' => 'در انتظار پرداخت', 'confirmed' => 'تأییدشده', 'completed' => 'برگزارشده', 'cancelled' => 'لغوشده', 'expired' => 'منقضی‌شده'];
        @endphp
        @if(auth()->user()->role === 'psychologist')
        <tr><td data-label="شناسه نوبت">{{ $appointment->id }}</td><td data-label="مراجع">{{ $otherParty->name }}</td><td data-label="مشاور">{{ auth()->user()->name }}</td><td data-label="تاریخ و ساعت">{{ \App\Support\PersianDate::format($appointment->starts_at) }} · {{ $appointment->starts_at->copy()->timezone(config('app.timezone'))->format('H:i') }}</td><td data-label="وضعیت نوبت"><span class="appointment-status status-{{ $appointment->status }}">{{ $statusLabels[$appointment->status] ?? $appointment->status }}</span></td><td data-label="وضعیت جلسه">{{ ['not_started'=>'شروع‌نشده','technical_issue'=>'اختلال فنی','incomplete'=>'ناتمام'][$appointment->session_status] ?? 'نامشخص' }}</td><td data-label="عملیات"><details class="appointment-actions"><summary aria-label="عملیات نوبت"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m4 16-1 5 5-1L20 8l-4-4zM14 6l4 4"/></svg><span>عملیات</span>⌄</summary><div class="appointment-action-menu"><a href="{{ route('appointments.show', $appointment) }}">نمایش نوبت</a>@if($appointment->status === 'confirmed')<a href="{{ route('appointments.meeting', $appointment) }}">آماده‌سازی جلسه</a>@endif<a href="#appointment-requests-{{ $appointment->id }}" onclick="document.getElementById('appointment-requests-{{ $appointment->id }}').open = true">درخواست‌ها و عملیات</a>@if($appointment->status === 'confirmed' && $appointment->starts_at->isFuture())<a href="#appointment-change-{{ $appointment->id }}" onclick="document.getElementById('appointment-requests-{{ $appointment->id }}').open = true; document.getElementById('appointment-change-{{ $appointment->id }}').open = true">درخواست تغییر زمان</a><button type="button" onclick="document.getElementById('cancel-request-{{ $appointment->id }}').showModal()">درخواست لغو نوبت</button>@endif</div></details>
        @if($appointment->status === 'confirmed' && $appointment->starts_at->isFuture())
        <dialog id="cancel-request-{{ $appointment->id }}" class="cancel-dialog" aria-labelledby="cancel-title-{{ $appointment->id }}" aria-describedby="cancel-description-{{ $appointment->id }}">
            <div class="cancel-symbol" aria-hidden="true">!</div>
            <h2 id="cancel-title-{{ $appointment->id }}">دلیل درخواست لغو نوبت را انتخاب کنید</h2>
            <p id="cancel-description-{{ $appointment->id }}">درخواست برای بررسی ارسال می‌شود؛ نوبت و پرداخت در این مرحله تغییر نمی‌کنند.</p>
            <form method="post" action="{{ route('appointments.change-requests.store', $appointment) }}">
                @csrf
                <input type="hidden" name="type" value="cancel">
                <label>دلیل درخواست لغو
                    <select name="reason" required onchange="this.form.elements.explanation.required = this.value === 'other'">
                        <option value="">انتخاب دلیل</option>
                        <option value="client_request">درخواست مراجع</option>
                        <option value="schedule_change">تغییر برنامه</option>
                        <option value="illness">بیماری</option>
                        <option value="technical">مشکل فنی</option>
                        <option value="other">سایر</option>
                    </select>
                </label>
                <label>توضیح (برای سایر اجباری)<textarea name="explanation" maxlength="1000"></textarea></label>
                <p>اطلاعات بالینی را در توضیح وارد نکنید.</p>
                <div class="cancel-dialog-actions"><button type="submit">ارسال درخواست</button><button type="button" onclick="this.closest('dialog').close()">انصراف</button></div>
            </form>
        </dialog>
        @endif
        </td></tr>
        <tr class="appointment-extra"><td colspan="7"><details id="appointment-requests-{{ $appointment->id }}"><summary>درخواست‌ها و عملیات</summary>
        @endif
        <article class="card">
            <div><h2>{{ auth()->user()->role === 'client' ? 'روان‌شناس' : 'مراجع' }}: {{ $otherParty->name }}</h2><div class="muted">{{ \App\Support\PersianDate::format($appointment->starts_at) }} · {{ $appointment->starts_at->copy()->timezone(config('app.timezone'))->format('H:i') }} تا {{ $appointment->ends_at->copy()->timezone(config('app.timezone'))->format('H:i') }} · {{ config('app.timezone') }} · {{ number_format($appointment->price) }} تومان</div><span class="badge">{{ $statusLabels[$appointment->status] ?? $appointment->status }}</span> @if($appointment->status === 'pending_payment' && $appointment->hold_expires_at)<span class="badge">مهلت رزرو موقت: {{ \App\Support\PersianDate::format($appointment->hold_expires_at) }} {{ $appointment->hold_expires_at->copy()->timezone(config('app.timezone'))->format('H:i') }} — پرداخت هنوز در دسترس نیست</span>@endif <span class="badge">جلسه: {{ ['not_started'=>'شروع‌نشده','technical_issue'=>'گزارش اختلال فنی','incomplete'=>'گزارش ناتمام'][$appointment->session_status] ?? 'نامشخص' }}</span></div>
            <div><a class="btn" href="{{ route('appointments.show', $appointment) }}">جزئیات</a> @if($appointment->status === 'confirmed')<a class="btn" href="{{ route('appointments.meeting', $appointment) }}">آماده‌سازی جلسه</a>@endif</div>
            @if(auth()->user()->role === 'client' && $appointment->status === 'pending_payment' && $appointment->booking_key && $appointment->hold_expires_at?->isFuture())
                <form method="post" action="{{ route('appointments.hold.release', $appointment) }}" onsubmit="return confirm('رزرو موقت پرداخت‌نشده آزاد شود؟')" style="grid-column:1/-1">@csrf<button class="btn" type="submit">آزادکردن رزرو موقت</button></form>
            @endif
            @if(auth()->user()->role === 'psychologist')
                @foreach($appointment->changeRequests->sortByDesc('id') as $changeRequest)
                    <div style="grid-column:1/-1"><strong>درخواست {{ $changeRequest->type === 'cancel' ? 'لغو' : 'تغییر' }}:</strong> {{ ['pending'=>'در انتظار بررسی','under_review'=>'در حال بررسی','rejected'=>'ردشده'][$changeRequest->status] ?? 'نامشخص' }}
                    @if($changeRequest->proposed_starts_at) — زمان پیشنهادی: {{ $changeRequest->proposed_starts_at->format('Y/m/d H:i') }} @endif
                    @if($changeRequest->review_note)<p>پاسخ مدیر: {{ $changeRequest->review_note }}</p>@endif
                    @foreach($changeRequest->events as $event)<p class="muted">{{ $event->actor->name }} — {{ ['pending'=>'ثبت درخواست','under_review'=>'شروع بررسی','rejected'=>'رد درخواست'][$event->after_status] ?? 'تغییر وضعیت' }} — {{ $event->created_at->format('Y/m/d H:i') }}</p>@endforeach
                    </div>
                @endforeach
            @endif
            @if(auth()->user()->role === 'psychologist' && $appointment->status === 'confirmed' && $appointment->starts_at->isFuture())
                <details id="appointment-change-{{ $appointment->id }}" class="change-request" style="grid-column:1/-1"><summary>درخواست تغییر یا لغو</summary>
                    <div class="change-current"><strong>زمان فعلی نوبت</strong><span>{{ \App\Support\PersianDate::format($appointment->starts_at) }} · {{ $appointment->starts_at->copy()->timezone(config('app.timezone'))->format('H:i') }} · {{ config('app.timezone') }}</span></div>
                    <p class="muted">این درخواست نوبت یا پرداخت را تغییر نمی‌دهد و نیاز به بررسی دارد. اطلاعات بالینی را در توضیح وارد نکنید.</p>
                    <form class="form-row" method="post" action="{{ route('appointments.change-requests.store', $appointment) }}" onsubmit="return confirm('درخواست برای بررسی ارسال شود؟')">
                        @csrf
                        <label>نوع درخواست <select name="type" required><option value="reschedule">تغییر زمان</option><option value="cancel">لغو</option></select></label>
                        <label>زمان پیشنهادی برای تغییر <input name="proposed_starts_at" type="datetime-local"></label>
                        <label>علت <select name="reason" required><option value="client_request">درخواست مراجع</option><option value="schedule_change">تغییر برنامه</option><option value="illness">بیماری</option><option value="technical">مشکل فنی</option><option value="other">سایر</option></select></label>
                        <label>توضیح (برای سایر اجباری) <input name="explanation" maxlength="1000"></label>
                        <button class="btn" type="submit">ثبت درخواست</button>
                    </form>
                </details>
            @endif
        </article>
        @if(auth()->user()->role === 'psychologist')</details></td></tr>@endif
    @empty
        @if(auth()->user()->role === 'psychologist')<tr><td colspan="7" class="empty">هنوز نوبتی ثبت نشده است.</td></tr>@else<div class="empty">هنوز نوبتی ثبت نشده است.</div>@endif
    @endforelse
    @if(auth()->user()->role === 'psychologist')</tbody></table></div>@endif
    {{ $appointments->links() }}

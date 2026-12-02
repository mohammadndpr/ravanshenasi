<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>انتساب پرونده</title><style>body{font-family:Tahoma,sans-serif;background:#f7f8f4;color:#172e2b}main{max-width:900px;margin:2rem auto;padding:1rem}article{background:white;border:1px solid #ddd;border-radius:12px;padding:1rem;margin:1rem 0}button{padding:.5rem}</style></head><body><main>
<a href="/admin">بازگشت به مدیریت</a><h1>انتساب پرونده</h1>
@if(config('app.clinical_case_access_enabled'))
<p>برای نوبت‌های معتبر، درخواست انتساب به مشاور همان نوبت را ثبت کنید؛ دسترسی پس از رضایت مراجع باز می‌شود. این صفحه محتوای بالینی را نمایش نمی‌دهد.</p>
@else
<p role="status">انتساب و دسترسی به پرونده تا تصویب متن و چرخهٔ رضایت مرکز غیرفعال است.</p>
@endif
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@forelse($appointments as $appointment)
<article><p>مراجع: {{ $appointment->client->name }} — مشاور: {{ $appointment->psychologist->name }} — {{ $appointment->starts_at->format('Y/m/d H:i') }}</p>@if(config('app.clinical_case_access_enabled'))<form method="post" action="{{ route('admin.clinical-assignments.store', $appointment) }}">@csrf<button type="submit">ثبت انتساب</button></form>@endif</article>
@empty<p>نوبتی برای انتساب وجود ندارد.</p>@endforelse
{{ $appointments->links() }}
<h2>پرونده‌ها</h2><p>بستن پرونده دسترسی بعدی را قطع می‌کند و اطلاعات را حذف نمی‌کند. برای درخواست دوباره از نوبت معتبر بالا استفاده کنید.</p>
@forelse($cases as $case)<article><p>مراجع: {{ $case->client->name }} — مشاور: {{ $case->psychologist->name }} — وضعیت: {{ ['open'=>'باز','awaiting_consent'=>'در انتظار رضایت','consent_declined'=>'رد رضایت','consent_withdrawn'=>'رضایت پس‌گرفته‌شده','closed'=>'بسته'][$case->status] ?? 'نامشخص' }}</p>@if(in_array($case->status, ['open','awaiting_consent'], true))<form method="post" action="{{ route('admin.clinical-assignments.close', $case) }}" onsubmit="return confirm('پرونده بسته شود؟')">@csrf<label>علت بستن <select name="reason" required><option value="completed">پایان همکاری</option><option value="client_request">درخواست مراجع</option><option value="administrative">اداری</option></select></label><button>بستن پرونده</button></form>@endif</article>@empty<p>پرونده‌ای وجود ندارد.</p>@endforelse {{ $cases->links() }}</main></body></html>

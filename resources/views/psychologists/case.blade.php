<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>پروندهٔ مراجع</title><style>body{font-family:Tahoma,sans-serif;background:#f7f8f4;color:#172e2b}main{max-width:900px;margin:2rem auto;padding:1rem}section,article{background:white;border:1px solid #ddd;border-radius:12px;padding:1rem;margin:1rem 0}label{display:block;margin:.7rem 0}textarea{width:100%;min-height:4rem;box-sizing:border-box}button{padding:.5rem}pre{white-space:pre-wrap;font:inherit;overflow-wrap:anywhere}</style></head><body><main>
<a href="{{ route('psychologist.clients.index') }}">بازگشت به مراجعان</a><h1>پروندهٔ {{ $case->client->name }}</h1><p>اطلاعات این صفحه محرمانه است.</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<section><h2>یادداشت‌های جلسات</h2>
@forelse($case->notes->sortByDesc('id') as $note)
<article><h3>جلسهٔ {{ $note->appointment->starts_at->format('Y/m/d H:i') }} — نسخهٔ {{ $note->version }} — {{ $note->status === 'final' ? 'نهایی' : 'پیش‌نویس' }}</h3>
@foreach(['focus'=>'موضوع','observations'=>'مشاهدات','intervention'=>'مداخله','progress'=>'پیشرفت','plan'=>'برنامه','follow_up'=>'پیگیری'] as $key => $label) @if(!empty($note->content[$key]))<p><strong>{{ $label }}:</strong></p><pre>{{ $note->content[$key] }}</pre>@endif @endforeach
@if(!empty($note->content['urgent_follow_up']))<p>نیازمند پیگیری فوری طبق پروتکل مرکز</p>@endif
@if($note->correction_reason)<p>علت اصلاح: {{ $note->correction_reason }}</p>@endif
</article>@empty<p>یادداشتی ثبت نشده است.</p>@endforelse</section>
@foreach($appointments as $appointment)
@php($latest = $case->notes->where('appointment_id', $appointment->id)->sortByDesc('version')->first())
@php($draft = $latest && $latest->status === 'draft' ? $latest->content : [])
<section><h2>یادداشت جلسهٔ {{ $appointment->starts_at->format('Y/m/d H:i') }}</h2>
@if($latest && $latest->status === 'final')<p>یادداشت نهایی است؛ ثبت جدید به‌صورت نسخهٔ اصلاحی انجام می‌شود.</p>@endif
<form method="post" action="{{ route('psychologist.cases.notes.store', $case) }}">@csrf<input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
@foreach(['focus'=>'موضوع','observations'=>'مشاهدات','intervention'=>'مداخله','progress'=>'پیشرفت','plan'=>'برنامه','follow_up'=>'پیگیری'] as $key => $label)<label>{{ $label }}<textarea name="{{ $key }}">{{ $draft[$key] ?? '' }}</textarea></label>@endforeach
<label><input type="checkbox" name="urgent_follow_up" value="1" @checked($draft['urgent_follow_up'] ?? false)> نیازمند پیگیری فوری طبق پروتکل مرکز</label>
@if($latest && $latest->status === 'final')<label>علت اصلاح <input name="correction_reason" required maxlength="1000"></label>@endif
<button name="action" value="draft">ذخیرهٔ پیش‌نویس</button><button name="action" value="finalize" onclick="return confirm('یادداشت نهایی شود؟ پس از آن فقط با ثبت نسخهٔ اصلاحی قابل تغییر است.')">ثبت نهایی</button></form></section>
@endforeach
<section><h2>درخواست ارجاع</h2><p>ابتدا مراجع باید ارجاع را تأیید کند. فقط نام مراجع، علت و توضیح کوتاه زیر به مشاور مقصد ارائه می‌شود؛ یادداشت‌های این پرونده منتقل نمی‌شوند.</p>
@if($referralTargets->isNotEmpty())<form method="post" action="{{ route('psychologist.referrals.store', $case) }}">@csrf
<label>مشاور مقصد <select name="target_id" required>@foreach($referralTargets as $target)<option value="{{ $target->id }}">{{ $target->name }}</option>@endforeach</select></label>
<label>علت <select name="reason"><option value="specialty">نیاز به تخصص دیگر</option><option value="continuity">تداوم مراقبت</option><option value="client_request">درخواست مراجع</option><option value="other">سایر</option></select></label>
<label>توضیح کوتاه قابل اشتراک با مراجع و مشاور مقصد<textarea name="note" maxlength="1000"></textarea></label><button>درخواست رضایت و ارجاع</button></form>@else<p>مشاور دیگری برای ارجاع در دسترس نیست.</p>@endif</section>
</main></body></html>

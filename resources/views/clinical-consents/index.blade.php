<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>رضایت پرونده</title><style>body{font-family:Tahoma,sans-serif;background:#f7f8f4;color:#172e2b}main{max-width:800px;margin:2rem auto;padding:1rem}article{background:white;border:1px solid #ddd;border-radius:12px;padding:1rem;margin:1rem 0}button{min-height:44px;padding:.6rem}label{display:block;margin:1rem 0}</style></head><body><main>
<a href="/client">بازگشت به پنل</a><h1>رضایت دسترسی به پرونده</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
@forelse($cases as $case)<article><h2>مشاور: {{ $case->psychologist->name }}</h2>
<p>نسخهٔ ۱: با موافقت، این مشاور به پروندهٔ مستقل شما نزد خود، یادداشت‌های همان پرونده و اطلاعات مرتبط با جلسات دسترسی خواهد داشت. یادداشت‌های مشاوران دیگر منتقل نمی‌شوند. می‌توانید بعداً رضایت را پس بگیرید؛ دسترسی بعدی بسته می‌شود و داده‌های ثبت‌شده حذف نمی‌شوند. اگر این پرونده از ارجاع ساخته شده باشد، پس‌گرفتن آخرین رضایت ارجاع فعال نیز دسترسی مشاور مقصد را می‌بندد.</p>
<form method="post" action="{{ route('client.clinical-consents.respond', $case) }}">@csrf
@if($case->status === 'awaiting_consent')<label><input type="checkbox" name="consent" value="1"> متن بالا را خوانده‌ام و موافقم.</label><button name="decision" value="accept">موافقت</button> <button name="decision" value="decline" formnovalidate>عدم موافقت</button>
@else<p>دسترسی این مشاور فعال است.</p><button name="decision" value="withdraw">پس‌گرفتن رضایت</button>@endif</form></article>
@empty<p>درخواست یا دسترسی فعالی وجود ندارد.</p>@endforelse {{ $cases->links() }}</main></body></html>

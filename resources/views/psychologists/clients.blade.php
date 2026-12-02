<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>مراجعان من</title>
    <style>body{font-family:Tahoma,sans-serif;background:#f7f8f4;color:#172e2b;margin:0}main{max-width:850px;margin:2rem auto;padding:0 1rem}a{color:#256c5a}article{background:#fff;border:1px solid #e3e8e0;border-radius:12px;padding:1rem;margin:1rem 0}h1{font-size:1.4rem}</style>
</head>
<body><main>
    <a href="{{ url('/psychologist') }}">بازگشت به پنل</a>
    <h1>مراجعان من</h1>
    <p>فقط پرونده‌های باز و منتسب به شما نمایش داده می‌شوند.</p>
    @forelse($cases as $case)
        <article><a href="{{ route('psychologist.cases.show', $case) }}">{{ $case->client->name }}</a></article>
    @empty
        <article>هنوز مراجعه‌کننده‌ای برای نمایش وجود ندارد.</article>
    @endforelse
    {{ $cases->links() }}
</main></body></html>

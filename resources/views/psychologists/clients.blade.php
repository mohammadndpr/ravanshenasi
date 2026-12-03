<x-psychologist-shell title="مراجعان من">
<div class="clients-page">
    <form method="get" class="client-search" role="search">
        <label for="client-search">نام مراجع</label>
        <input id="client-search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="نام مراجع را وارد کنید">
        <button type="submit">نمایش پرونده‌ها</button>
    </form>
    <p>فقط پرونده‌های باز و منتسب به شما نمایش داده می‌شوند.</p>
    @forelse($cases as $case)
        <article><a href="{{ route('psychologist.cases.show', $case) }}">{{ $case->client->name }}</a></article>
    @empty
        <article>مراجعه‌کننده‌ای برای نمایش وجود ندارد.</article>
    @endforelse
    {{ $cases->links() }}
</div>
</x-psychologist-shell>

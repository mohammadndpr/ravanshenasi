<x-psychologist-shell title="مراجعان من">
    <h1>مراجعان من</h1>
    <p>فقط پرونده‌های باز و منتسب به شما نمایش داده می‌شوند.</p>
    @forelse($cases as $case)
        <article><a href="{{ route('psychologist.cases.show', $case) }}">{{ $case->client->name }}</a></article>
    @empty
        <article>هنوز مراجعه‌کننده‌ای برای نمایش وجود ندارد.</article>
    @endforelse
    {{ $cases->links() }}
</x-psychologist-shell>

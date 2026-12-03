<x-psychologist-shell title="مراجعان من">
<div class="clients-page">
    <form class="client-search" role="search" onsubmit="return false">
        <label for="client-search">جست‌وجوی نام مراجع در این صفحه</label>
        <input id="client-search" type="search" maxlength="100" placeholder="نام مراجع در این صفحه" autocomplete="off">
    </form>
    <p>فقط پرونده‌های باز و منتسب به شما نمایش داده می‌شوند. جست‌وجو در نتایج همین صفحه انجام می‌شود.</p>
    @forelse($cases as $case)
        <article class="client-result"><a href="{{ route('psychologist.cases.show', $case) }}">{{ $case->client->name }}</a></article>
    @empty
        <article>مراجعه‌کننده‌ای برای نمایش وجود ندارد.</article>
    @endforelse
    {{ $cases->links() }}
</div>
<script>
    document.getElementById('client-search').addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase('fa');
        document.querySelectorAll('.client-result').forEach(item => {
            item.hidden = !item.textContent.toLocaleLowerCase('fa').includes(term);
        });
    });
</script>
</x-psychologist-shell>

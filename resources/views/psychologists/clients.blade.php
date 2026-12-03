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
    <p id="client-search-empty" role="status" hidden>در این صفحه نتیجه‌ای پیدا نشد.</p>
    {{ $cases->links() }}
</div>
<script>
    document.getElementById('client-search').addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase('fa');
        const items = document.querySelectorAll('.client-result');
        let visible = 0;
        items.forEach(item => {
            item.hidden = !item.textContent.toLocaleLowerCase('fa').includes(term);
            if (!item.hidden) visible++;
        });
        document.getElementById('client-search-empty').hidden = !term || visible > 0 || items.length === 0;
    });
</script>
</x-psychologist-shell>

<x-psychologist-shell title="نمایش پرونده‌های مراجع">
<div class="clients-page">
    <form class="client-search" role="search" onsubmit="return false">
        <label for="client-search">جست‌وجوی نام مراجع در این صفحه</label>
        <input id="client-search" type="search" maxlength="100" placeholder="نام مراجع در این صفحه" autocomplete="off">
    </form>
    <p class="client-scope">فقط پرونده‌های باز و منتسب به شما نمایش داده می‌شوند. جست‌وجو در نتایج همین صفحه انجام می‌شود.</p>
    <div class="client-toolbar">
        <a href="{{ route('psychologist.case-intake') }}" class="client-new">+ پرونده جدید</a>
    </div>
    <div class="client-table-wrap">
        <table class="client-table">
            <thead><tr><th scope="col">مراجع</th><th scope="col">وضعیت پرونده</th><th scope="col">تاریخ ثبت</th><th scope="col">عملیات</th></tr></thead>
            <tbody>
            @forelse($cases as $case)
                <tr class="client-result">
                    <td>{{ $case->client->name }}</td>
                    <td><span class="client-status">باز</span></td>
                    <td>{{ $case->created_at ? \App\Support\PersianDate::format($case->created_at) : '—' }}</td>
                    <td><a href="{{ route('psychologist.cases.show', $case) }}">مشاهده پرونده</a></td>
                </tr>
            @empty
                <tr><td class="client-empty" colspan="4">مراجعه‌کننده‌ای برای نمایش وجود ندارد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p id="client-search-empty" role="status" hidden>در این صفحه نتیجه‌ای پیدا نشد.</p>
    {{ $cases->links() }}
</div>
<script>
    document.getElementById('client-search').addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase('fa');
        const items = document.querySelectorAll('.client-result');
        let visible = 0;
        items.forEach(item => {
            item.hidden = !item.cells[0].textContent.toLocaleLowerCase('fa').includes(term);
            if (!item.hidden) visible++;
        });
        document.getElementById('client-search-empty').hidden = !term || visible > 0 || items.length === 0;
    });
</script>
</x-psychologist-shell>

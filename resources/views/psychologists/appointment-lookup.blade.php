@php($title = $action === 'cancel' ? 'لغو نوبت مشاوره' : 'تغییر نوبت و مشاور')
<x-psychologist-shell :title="$title">
<div class="case-intake">
<label for="appointment-identifier">شماره موبایل یا شناسه مراجع</label><input id="appointment-identifier" inputmode="numeric" placeholder="شماره موبایل مراجع یا شناسه مراجع" autocomplete="off">
<button type="button" disabled>بررسی شماره</button>
<p>بررسی شماره از این صفحه در دسترس نیست.</p>
</div>
</x-psychologist-shell>

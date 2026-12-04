<x-psychologist-shell title="ثبت نوبت مشاوره">
<div class="intake-card">
<label for="intake-counselor">مشاور</label>
<select id="intake-counselor"><option>{{ auth()->user()->name }}</option></select>
<label for="intake-specialty">تخصص</label>
<select id="intake-specialty"><option value="">انتخاب تخصص</option></select>
<button type="button" disabled>نمایش نوبت‌های مشاور</button>
<p>ثبت نوبت از این صفحه در دسترس نیست.</p>
</div>
</x-psychologist-shell>

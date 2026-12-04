<x-psychologist-shell title="تشکیل پرونده">
<div class="case-intake">
<label for="case-identifier">شماره موبایل یا شناسه مراجع</label><input id="case-identifier" inputmode="numeric" placeholder="شماره موبایل مراجع یا شناسه مراجع" autocomplete="off">
<button type="button" disabled>تشکیل پرونده</button>
<p>تشکیل پرونده در دسترس نیست.</p>
</div>
<details class="case-reference-fields" open>
<summary>اطلاعات شخصی مراجع</summary>
<fieldset disabled><div class="case-reference-grid">
<label>نام و نام خانوادگی<input type="text"></label><label>کد ملی<input type="text"></label>
<label>تاریخ تولد<input type="text"></label><label>جنسیت<select><option>انتخاب کنید</option></select></label>
<label>استان<input type="text"></label><label>شهر<input type="text"></label>
<label>تحصیلات<input type="text"></label><label>وضعیت تأهل<select><option>انتخاب کنید</option></select></label>
<label class="wide">طریقه آشنایی<select><option>انتخاب کنید</option></select></label>
</div></fieldset>
</details>
<details class="case-reference-fields" open>
<summary>اطلاعات مراجع برای این پرونده</summary>
<fieldset disabled><div class="case-reference-grid case-reference-clinical">
<label>موضوع مشاوره<textarea></textarea></label>
<label>شرح حال اولیه و علت مراجعه<textarea></textarea></label>
<label>سوابق مشکل مراجع<textarea></textarea></label>
<label>تشخیص و نتیجه مشاور<textarea></textarea></label>
<label>مداخلات انجام‌شده<textarea></textarea></label>
<label>ارجاع<textarea></textarea></label>
</div><button class="case-reference-submit" type="button" disabled>تشکیل پرونده</button></fieldset>
</details>
</x-psychologist-shell>

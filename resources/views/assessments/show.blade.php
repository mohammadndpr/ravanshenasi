<x-psychologist-shell title="پاسخ ارزیابی">
<div class="assessment-page"><h1>{{ $assessment->template->title }}</h1><p>مراجع: {{ $assessment->clinicalCase->client->name }}</p><p>هدف: {{ $assessment->template->purpose }}</p><p>این پاسخ‌ها تشخیص قطعی نیستند. نمره یا تفسیر خودکار محاسبه نمی‌شود.</p>@foreach($assessment->template->questions as $index => $question)<article><h2>{{ $question }}</h2><pre>{{ $assessment->responses[$index] }}</pre></article>@endforeach</div>
</x-psychologist-shell>

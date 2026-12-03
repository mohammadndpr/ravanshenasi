<x-psychologist-shell title="فهرست ارزیابی‌ها">
<h1>ارزیابی‌های دریافتی</h1><p>این فرم‌ها جای تشخیص حرفه‌ای نیستند.</p>@forelse($assessments as $assessment)<article><a href="{{ route('psychologist.assessments.show', $assessment) }}">{{ $assessment->template->title }}</a> — {{ \Illuminate\Support\Str::of($assessment->clinicalCase->client->name)->trim()->before(' ') }}</article>@empty<p>ارزیابی مجازی وجود ندارد.</p>@endforelse {{ $assessments->links() }}
</x-psychologist-shell>

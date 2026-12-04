@if(auth()->user()->role === 'psychologist')
<x-psychologist-shell title="نمایش نوبت‌ها">
<div class="appointment-list">
@include('appointments.partials.list')
</div>
<script src="{{ asset('js/persian-date-picker.js') }}"></script>
</x-psychologist-shell>
@else
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نوبت‌های من | روان‌راه</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(900px,calc(100% - 32px));margin:35px auto}.top{display:flex;justify-content:space-between;align-items:center;gap:16px}.top h1{font-size:25px}.top a{color:#256c5a;text-decoration:none}.status{background:#e1eee7;color:#173f34;padding:11px 14px;border-radius:10px;margin:12px 0}.filters{background:white;border:1px solid #e3e8e0;border-radius:15px;padding:16px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end}.filters label{display:grid;gap:6px;font-size:13px}.filters input,.filters select{width:100%;min-height:44px;border:1px solid #899b95;border-radius:8px;background:#fff;color:#172e2b;padding:8px 10px;font:inherit}.filter-actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap}.filter-actions a,.back-link{color:#256c5a}.card{background:white;border:1px solid #e3e8e0;border-radius:15px;padding:20px;margin:13px 0;display:grid;grid-template-columns:1fr auto;align-items:center;gap:14px}.card h2{font-size:16px;margin:0 0 6px}.muted{color:#4d625c;font-size:13px}.badge{display:inline-block;font-size:11px;padding:4px 9px;border-radius:20px;background:#edf2ed;color:#304640;margin-top:8px}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;background:#256c5a;color:#fff;text-decoration:none;border:0;border-radius:9px;padding:10px 14px;font:inherit;font-size:13px;cursor:pointer}.disabled{font-size:12px;color:#60716c}.empty{padding:35px;text-align:center;background:#fff;border-radius:15px;color:#4d625c}a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid #a36300;outline-offset:3px}.btn:hover{background:#1c5748}.form-row{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.form-row label{display:grid;gap:6px}.field-error{color:#8c1d18;font-size:13px;margin:0}@media(max-width:700px){.filters{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:520px){.wrap{width:calc(100% - 24px);margin:20px auto}.card{grid-template-columns:1fr;padding:16px}.top{align-items:flex-start}.top h1{font-size:21px}.filters{grid-template-columns:1fr}.filter-actions,.filter-actions .btn{width:100%}.form-row>*{width:100%}}
    </style>
</head>
<body><main class="wrap">
@include('appointments.partials.list')
</main></body>
</html>

@endif

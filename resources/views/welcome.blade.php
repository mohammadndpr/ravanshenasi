<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7f2">
    <title>روان‌راه | مشاورهٔ روان‌شناسی آنلاین</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--ink:#172e2b;--muted:#60716c;--green:#256c5a;--mint:#e1eee7;--sand:#f5f2e9;--line:#e6e9e2}
        *{box-sizing:border-box}body{margin:0;background:#fafbf8;color:var(--ink);font-family:Vazirmatn, sans-serif}a{color:inherit;text-decoration:none}.wrap{width:min(1160px,calc(100% - 48px));margin:auto}
        header{height:82px;display:flex;align-items:center;border-bottom:1px solid var(--line);background:#fafbf8}.nav{display:flex;align-items:center;justify-content:space-between}.brand{font-size:23px;font-weight:800;display:flex;gap:10px;align-items:center}.brand-mark{width:37px;height:37px;border-radius:13px;background:var(--green);display:grid;place-items:center;color:#fff;font-size:20px}.links{display:flex;gap:34px;color:#40534e;font-size:14px}.actions{display:flex;gap:11px;align-items:center;font-size:14px}.btn{display:inline-flex;align-items:center;justify-content:center;padding:11px 20px;border-radius:12px;font-weight:600}.btn-outline{border:1px solid #d6ddd6}.btn-primary{background:var(--green);color:white}.hero{padding:76px 0 64px;display:grid;grid-template-columns:1.04fr .96fr;gap:52px;align-items:center}.eyebrow{display:inline-flex;align-items:center;gap:9px;color:var(--green);font-size:14px;font-weight:700;background:var(--mint);border-radius:100px;padding:8px 14px}.dot{width:8px;height:8px;border-radius:50%;background:#56a080}.hero h1{font-size:clamp(36px,5vw,57px);line-height:1.55;letter-spacing:-1.6px;margin:20px 0 13px}.hero h1 span{color:var(--green)}.lead{font-size:17px;line-height:2.1;color:var(--muted);max-width:570px;margin:0 0 26px}.hero-cta{display:flex;gap:12px}.hero-cta .btn{padding:14px 23px}.trust{display:flex;align-items:center;gap:13px;margin-top:27px;color:var(--muted);font-size:13px}.avatars{display:flex;direction:ltr}.avatars i{width:28px;height:28px;border-radius:50%;border:2px solid #fafbf8;background:#d9e8df;margin-left:-8px}.avatars i:nth-child(2){background:#e8d9c8}.avatars i:nth-child(3){background:#c9dadd}
        .visual{height:410px;border-radius:28px;background:linear-gradient(145deg,#e7efe8,#dce9e1);position:relative;overflow:hidden;padding:25px}.visual:before{content:"";position:absolute;width:270px;height:270px;border:1px solid #b8d0c0;border-radius:50%;top:48px;right:80px}.visual:after{content:"";position:absolute;width:205px;height:205px;border:1px solid #b8d0c0;border-radius:50%;top:82px;right:113px}.art-card{position:absolute;background:rgba(255,255,255,.86);border:1px solid rgba(255,255,255,.9);box-shadow:0 20px 55px #22493b18;border-radius:19px;padding:17px}.doctor{right:40px;top:82px;width:210px}.doctor-top{display:flex;gap:11px;align-items:center}.portrait{width:52px;height:52px;border-radius:16px;background:#d3e3da;display:grid;place-items:center;font-size:24px}.doctor b{display:block;font-size:14px}.doctor small{color:var(--muted);font-size:11px}.stars{color:#d39a45;font-size:12px;margin-top:12px}.call{left:36px;bottom:55px;width:228px}.callhead{display:flex;justify-content:space-between;font-size:12px;color:var(--muted)}.callname{margin-top:15px;font-weight:700}.callstatus{font-size:11px;color:var(--green);margin-top:3px}.call-dots{display:flex;gap:8px;margin-top:16px}.call-dots i{width:28px;height:28px;border-radius:50%;background:#edf1ec}.call-dots i:last-child{background:var(--green)}.quote{left:24px;top:38px;color:#355449;font-size:13px;line-height:1.8;background:#f9fbf7}.quote b{display:block;font-size:20px;color:var(--green)}
        .features{padding:24px 0 72px}.section-top{display:flex;justify-content:space-between;align-items:end;margin-bottom:24px}.section-top h2{font-size:25px;margin:0}.section-top p{color:var(--muted);margin:7px 0 0;font-size:14px}.feature-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.feature{padding:23px;border:1px solid var(--line);border-radius:18px;background:white}.icon{width:43px;height:43px;border-radius:14px;background:var(--mint);display:grid;place-items:center;color:var(--green);font-size:21px}.feature h3{margin:16px 0 7px;font-size:16px}.feature p{margin:0;color:var(--muted);font-size:13px;line-height:1.9}
        footer{border-top:1px solid var(--line);padding:24px 0;color:var(--muted);font-size:12px}.foot{display:flex;justify-content:space-between;gap:15px}
        @media(max-width:800px){.links{display:none}.hero{grid-template-columns:1fr;padding-top:45px;gap:30px}.visual{height:340px}.feature-grid{grid-template-columns:1fr}.section-top{display:block}.section-top p{line-height:1.8}.hero h1{font-size:40px}.actions .btn-outline{display:none}}
    </style>
</head>
<body>
<header><nav class="wrap nav">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">ر</span> روان‌راه</a>
    <div class="links"><a href="{{ route('psychologists.index') }}">روان‌شناس‌ها</a><a href="{{ route('psychologist.apply') }}">همکاری با ما</a><a href="#services">خدمات</a><a href="#about">دربارهٔ ما</a></div>
    <div class="actions"><a href="{{ url('/client/login') }}">ورود</a><a class="btn btn-primary" href="{{ route('psychologists.index') }}">شروع مشاوره</a></div>
</nav></header>
<main>
    <section class="wrap hero">
        <div>
            <span class="eyebrow"><i class="dot"></i> مراقبت از روان، قدم‌به‌قدم</span>
            <h1>برای حالِ بهتر،<br><span>از همین‌جا شروع کن</span></h1>
            <p class="lead">روان‌شناس مناسب خودت را پیدا کن، زمان جلسه را انتخاب کن و در فضایی امن و محرمانه گفت‌وگو را آغاز کن.</p>
            <div class="hero-cta"><a class="btn btn-primary" href="{{ url('/client/register') }}">پیدا کردن روان‌شناس <span aria-hidden="true">←</span></a><a class="btn btn-outline" href="#how">آشنایی با روند</a></div>
            <div class="trust"><span class="avatars"><i></i><i></i><i></i></span><span>همراهت هستیم تا انتخاب مطمئن‌تری داشته باشی</span></div>
        </div>
        <div class="visual" aria-label="نمایی از جلسهٔ مشاورهٔ آنلاین">
            <div class="art-card quote"><b>یک گفت‌وگوی خوب</b>می‌تواند شروع یک تغییر باشد</div>
            <div class="art-card doctor"><div class="doctor-top"><div class="portrait">☘</div><div><b>روان‌شناس همراه</b><small>مشاورهٔ آنلاین و امن</small></div></div><div class="stars">★★★★★ <span style="color:#60716c">ارزیابی مراجعان</span></div></div>
            <div class="art-card call"><div class="callhead"><span>جلسهٔ تصویری</span><span>۵۰ دقیقه</span></div><div class="callname">گفت‌وگو در فضایی آرام</div><div class="callstatus">اتصال امن برقرار است</div><div class="call-dots"><i></i><i></i><i></i><i></i></div></div>
        </div>
    </section>
    <section id="services" class="wrap features">
        <div class="section-top"><div><h2>همراهی در مسیر سلامت روان</h2><p>از انتخاب متخصص تا پیگیری جلسه، همه‌چیز ساده و روشن طراحی شده است.</p></div></div>
        <div class="feature-grid">
            <article id="how" class="feature"><div class="icon">⌕</div><h3>انتخاب آگاهانه</h3><p>پروفایل و حوزهٔ تخصص روان‌شناس‌ها را ببین و متناسب با نیازت انتخاب کن.</p></article>
            <article class="feature"><div class="icon">◷</div><h3>زمان مناسب تو</h3><p>از میان زمان‌های آزاد، نوبتی را پیدا کن که با برنامهٔ روزانه‌ات هماهنگ باشد.</p></article>
            <article id="about" class="feature"><div class="icon">♡</div><h3>جلسهٔ محرمانه</h3><p>به جلسهٔ آنلاین اختصاصی وارد شو و با خیال آسوده گفت‌وگو را آغاز کن.</p></article>
        </div>
    </section>
</main>
<footer><div class="wrap foot"><span>روان‌راه · همراهی برای روزهای بهتر</span><span>برای پشتیبانی با ما در ارتباط باش</span></div></footer>
</body>
</html>

{{-- Stand-alone on purpose: an error page must not need the database or the site layout --}}
@php
    $ar = app()->getLocale() !== 'en';
    $text = [
        403 => ['غير مسموح بالدخول', 'ليس لديك صلاحية لفتح هذه الصفحة.', 'Access denied', 'You do not have permission to open this page.'],
        404 => ['الصفحة غير موجودة', 'ربما تغيّر الرابط أو حُذفت الصفحة.', 'Page not found', 'The link may have changed or the page was removed.'],
        419 => ['انتهت صلاحية الصفحة', 'حدّث الصفحة ثم حاول مرة أخرى.', 'Page expired', 'Refresh the page and try again.'],
        429 => ['محاولات كثيرة', 'انتظر قليلاً ثم حاول مرة أخرى.', 'Too many requests', 'Wait a moment and try again.'],
        500 => ['حدث خطأ غير متوقع', 'المشكلة من عندنا. حاول مرة أخرى بعد قليل.', 'Something went wrong', 'The problem is on our side. Please try again shortly.'],
        503 => ['الموقع تحت الصيانة', 'سنعود خلال وقت قصير.', 'Under maintenance', 'We will be back shortly.'],
    ][$code];
    $homeUrl = request()->is('admin', 'admin/*') ? url('/admin/dashboard') : url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ $ar ? 'ar' : 'en' }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $code }} - {{ $ar ? $text[0] : $text[2] }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; background: #f4f7f9; color: #1f2937; font-family: "Segoe UI", Tahoma, Arial, sans-serif; line-height: 1.7; text-align: center; }
        .code { font-size: clamp(4rem, 18vw, 7rem); font-weight: 800; line-height: 1; color: #17506b; }
        h1 { font-size: 1.6rem; margin: 16px 0 8px; }
        p { margin: 0 0 24px; color: #4b5563; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
        a { display: inline-flex; align-items: center; min-height: 48px; padding: 0 24px; border-radius: 10px; font-weight: 600; text-decoration: none; border: 2px solid #17506b; color: #17506b; }
        a.main { background: #17506b; color: #fff; }
        a:focus-visible { outline: 3px solid #cf4512; outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        <div class="code" aria-hidden="true">{{ $code }}</div>
        <h1>{{ $ar ? $text[0] : $text[2] }}</h1>
        <p>{{ $ar ? $text[1] : $text[3] }}</p>
        <div class="actions">
            <a class="main" href="{{ $homeUrl }}">{{ $ar ? 'الصفحة الرئيسية' : 'Home page' }}</a>
            <a href="{{ url()->current() }}">{{ $ar ? 'إعادة المحاولة' : 'Try again' }}</a>
        </div>
    </main>
</body>
</html>

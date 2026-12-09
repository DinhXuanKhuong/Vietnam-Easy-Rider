@php
    $path = request()->path();
    $isVi = $path === 'vi' || str_starts_with($path, 'vi/');
    $lang = $isVi ? 'vi' : 'en';
    $homeUrl = $isVi ? '/vi/' : '/en/';
    $contactUrl = $isVi ? '/vi/lien-he/' : '/en/contact/';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $code }} · {{ $isVi ? $titleVi : $titleEn }} | Vietnam Easy Rider</title>
    <style>
        :root { color-scheme: light; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
            background: #f8f5ef;
            color: #1f2421;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.6;
        }
        main {
            max-width: 34rem;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e5dfd3;
            border-radius: 1rem;
            padding: 2.25rem 2rem;
            box-shadow: 0 12px 32px rgba(31, 36, 33, 0.06);
        }
        .code {
            display: inline-block;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #9a3412;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 999px;
            padding: 0.2rem 0.75rem;
            margin-bottom: 1rem;
        }
        h1 {
            margin: 0 0 0.75rem;
            font-size: 1.75rem;
            line-height: 1.25;
        }
        p {
            margin: 0 0 1.5rem;
            color: #4b5563;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .btn {
            display: inline-block;
            text-decoration: none;
            font-weight: 600;
            padding: 0.65rem 1.25rem;
            border-radius: 0.5rem;
            font-size: 0.95rem;
        }
        .btn-primary {
            background: #9a3412;
            color: #ffffff;
        }
        .btn-secondary {
            background: #f3f4f6;
            color: #1f2421;
            border: 1px solid #d1d5db;
        }
    </style>
</head>
<body>
    <main role="main">
        <span class="code">HTTP {{ $code }}</span>
        <h1>{{ $isVi ? $titleVi : $titleEn }}</h1>
        <p>{{ $isVi ? $messageVi : $messageEn }}</p>
        <div class="actions">
            <a class="btn btn-primary" href="{{ $homeUrl }}">{{ $isVi ? 'Về trang chủ' : 'Back to home' }}</a>
            <a class="btn btn-secondary" href="{{ $contactUrl }}">{{ $isVi ? 'Liên hệ hỗ trợ' : 'Contact us' }}</a>
        </div>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معاينة السمات | Sanad</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 2rem;
            font-family: system-ui, -apple-system, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
        }
        .page-header { max-width: 1400px; margin: 0 auto 3rem; text-align: center; }
        .page-header h1 { font-size: 2rem; margin: 0 0 0.5rem; color: #fff; }
        .page-header p { color: #94a3b8; margin: 0; }

        .grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        .theme-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.2s, border-color 0.2s;
            cursor: pointer;
        }
        .theme-card:hover {
            transform: translateY(-4px);
            border-color: #64748b;
        }

        .theme-preview {
            aspect-ratio: 16 / 10;
            overflow: hidden;
            border-bottom: 1px solid #334155;
            position: relative;
        }
        .theme-preview iframe {
            width: 500%;
            height: 500%;
            border: 0;
            transform: scale(0.2);
            transform-origin: top right;
            pointer-events: none;
        }

        .theme-info { padding: 1.25rem; }
        .theme-info h3 {
            margin: 0 0 0.25rem;
            font-size: 1.1rem;
            color: #fff;
        }
        .theme-slug {
            font-family: ui-monospace, monospace;
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .theme-desc {
            font-size: 0.875rem;
            color: #cbd5e1;
            margin: 0.75rem 0;
            line-height: 1.5;
        }
        .theme-colors {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }
        .theme-colors span {
            width: 1.25rem;
            height: 1.25rem;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.1);
        }
        .badge {
            display: inline-block;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-family: ui-monospace, monospace;
            margin-top: 0.75rem;
        }
        .badge-default { background: #fbbf24; color: #000; }
        .badge-system { background: #3b82f6; color: #fff; }
    </style>
</head>
<body>
    <div class="page-header">
        <h1>🎨 معاينة السمات البصرية</h1>
        <p>اضغط على أي بطاقة لمعاينة السمة كاملة</p>
    </div>

    <div class="grid">
        @foreach($themes as $theme)
            <a href="{{ route('theme.demo.show', $theme) }}"
               style="text-decoration: none; color: inherit;">
                <article class="theme-card">
                    <div class="theme-preview">
                        <iframe src="{{ route('theme.demo.show', $theme) }}"
                                loading="lazy"
                                sandbox="allow-same-origin"></iframe>
                    </div>
                    <div class="theme-info">
                        <h3>{{ $theme->name }}</h3>
                        <div class="theme-slug">{{ $theme->slug }}</div>
                        <p class="theme-desc">{{ $theme->description }}</p>

                        <div class="theme-colors">
                            @foreach(['accent', 'bg', 'text', 'border'] as $k)
                                <span style="background: {{ $theme->token("colors.$k") }};"
                                      title="{{ $k }}: {{ $theme->token("colors.$k") }}"></span>
                            @endforeach
                        </div>

                        @if($theme->is_default)
                            <span class="badge badge-default">افتراضية</span>
                        @endif
                        @if($theme->is_system)
                            <span class="badge badge-system">PRESET</span>
                        @endif
                    </div>
                </article>
            </a>
        @endforeach
    </div>
</body>
</html>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MQ Software</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="{{ url('/flux/flux.css') }}">
    @livewireStyles
</head>
<body class="antialiased">
<div class="max-w-full mx-auto px-4 py-8">
    {{ $slot }}
</div>
@persist('toast')
<flux:toast position="top left" class="!top-4 !left-1/2 -translate-x-1/2"/>
@endpersist

@livewireScripts
@fluxScripts
<script>
    document.addEventListener('alpine:init', () => {
        const focusAndSelect = (el) => {
            // erst fokussieren …
            el.focus({preventScroll: true});

            // … dann (einen Tick später) markieren
            queueMicrotask(() => {
                if (el.select instanceof Function &&
                    /^(input|textarea)$/i.test(el.tagName)) {
                    try {
                        el.select();
                    } catch {
                    }
                } else if (el.isContentEditable) {
                    const r = document.createRange();
                    r.selectNodeContents(el);
                    const s = window.getSelection();
                    s.removeAllRanges();
                    s.addRange(r);
                }
                // Für <select>: kein .select(); Fokus reicht
            });
        };

        Alpine.directive('enter-as-tab', (el) => {
            el.addEventListener('keydown', (e) => {
                // Nur „normales“ Enter (kein Ctrl/Meta)
                if (e.key !== 'Enter' || e.ctrlKey || e.metaKey) return;

                const focusables = Array.from(el.querySelectorAll(
                    '[data-flux-control]:not([disabled]):not([tabindex="-1"])'
                )).filter(n => n.offsetParent !== null && !n.closest('[data-enter-skip="true"]'));

                const i = focusables.indexOf(e.target);
                if (i < 0) return;

                e.preventDefault();
                const dir = e.shiftKey ? -1 : 1;
                let next = i + dir;

                while (focusables[next] && (focusables[next].disabled || focusables[next].tabIndex === -1)) {
                    next += dir;
                }

                const target = focusables[next] || focusables[dir === 1 ? 0 : focusables.length - 1];
                focusAndSelect(target);
            });
        });
    });
</script>
</body>
</html>

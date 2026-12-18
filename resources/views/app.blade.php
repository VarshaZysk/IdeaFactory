<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Runs before the page is drawn, so the saved theme never flashes the wrong colours --}}
    <script>
        window.savedTheme = () => {
            try {
                return localStorage.getItem('theme') === 'light' ? 'light' : 'dark';
            } catch (e) {
                return 'dark'; // the browser blocks storage
            }
        };

        document.documentElement.dataset.theme = window.savedTheme();
    </script>

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/inertia.jsx'])
    @inertiaHead
</head>
<body class="bg-background text-foreground font-sans antialiased min-h-full">
    @inertia
</body>
</html>

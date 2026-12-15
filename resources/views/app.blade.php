<html>

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script>
    try {
      const storedTheme = localStorage.getItem('laramerce_theme') || 'system';
      const validThemes = ['light', 'dark', 'oled', 'system'];
      const themePreference = validThemes.includes(storedTheme) ? storedTheme : 'system';
      const isSystemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' :
        'light';
      const resolvedTheme = themePreference === 'system' ? isSystemDark : themePreference;
      document.documentElement.dataset.theme = resolvedTheme;
    } catch (err) {
      document.documentElement.dataset.theme = 'light';
      console.log('[Theme] Failed initialization theme:', err);
    }
  </script>
  @vite(['resources/js/app.js', 'resources/css/app.css'])
  <x-inertia::head />
</head>

<body>
  <x-inertia::app />
</body>

</html>

<?php

// This file contains common helper functions for the application

if (!function_exists('ga_event')) {
    /**
     * Queue a Google Analytics (GA4) event. It is sent by the frontend layout
     * on the next page it renders (works across redirects and AJAX + reload).
     */
    function ga_event(string $name, array $params = []): void
    {
        try {
            $events = session('ga_events', []);
            $events[] = ['name' => $name, 'params' => $params];
            session(['ga_events' => array_slice($events, -10)]);
        } catch (\Throwable $e) {
            // No session (CLI / API) - analytics must never break the request
        }
    }
}

if (!function_exists('format_date')) {
    /**
     * Format a date in a consistent way
     */
    function format_date($date, $format = 'Y-m-d H:i:s')
    {
        if (!$date) return null;
        return date($format, strtotime($date));
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format currency
     */
    function format_currency($amount, $currency = null)
    {
        $currency = $currency ?? config('app.currency', 'SAR');
        return number_format($amount, 2) . ' ' . $currency;
    }
}

if (!function_exists('truncate_text')) {
    /**
     * Truncate text to a specific length (UTF-8 safe)
     */
    function truncate_text($text, $length = 100, $suffix = '...')
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length) . $suffix;
    }
}

if (!function_exists('sanitize_utf8')) {
    /**
     * Remove replacement characters and invalid UTF-8 sequences from text.
     * Use to prevent the replacement character () from displaying on the site.
     */
    function sanitize_utf8($text)
    {
        if ($text === null || $text === '') {
            return $text;
        }
        $text = (string) $text;
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        return preg_replace('/\x{FFFD}/u', '', $text);
    }
}

if (!function_exists('custom_trans')) {
    /**
     * Custom translation function that works with our database translation system
     * Automatically detects admin/frontend context and uses appropriate group
     */
    function custom_trans($key, $group = null)
    {
        // If group is explicitly specified, use it
        if ($group !== null) {
            return \App\Helpers\TranslationHelper::translate($key, $group);
        }

        // Auto-detect context based on current route
        $currentRoute = request()->route();
        if ($currentRoute) {
            $routeName = $currentRoute->getName();
            if (str_starts_with($routeName, 'admin.') || str_starts_with($routeName, 'admin')) {
                // We're in admin panel
                return \App\Helpers\TranslationHelper::translate($key, 'admin');
            }
        }

        // Default to frontend/general
        return \App\Helpers\TranslationHelper::translate($key, 'front');
    }
}

if (!function_exists('get_current_language_code')) {
    /**
     * Get the current language code consistently across the application
     */
    function get_current_language_code()
    {
        return \App\Helpers\TranslationHelper::getCurrentLanguage()->code;
    }
}

if (!function_exists('optimized_image_url')) {
    /**
     * URL for optimized image (resized + WebP when accepted). Use for storage images to improve LCP and save bandwidth.
     * Pass storage-relative path (e.g. courses/xyz.jpg). Returns fallback if path is empty.
     *
     * @param string|null $storagePath Path relative to storage/app/public (e.g. from $course->image)
     * @param int $width Desired width in pixels
     * @param int|null $height Optional height (preserves aspect if omitted)
     * @return string URL to /img/opt or original asset URL if no path
     */
    function optimized_image_url(?string $storagePath, int $width, ?int $height = null): string
    {
        if ($storagePath === null || $storagePath === '') {
            return '';
        }
        // Once the optimizer has produced the WebP, link the file directly so Apache serves it
        // (no PHP per image). Until then /img/opt generates it and negotiates the format.
        $cachedWebp = \App\Http\Controllers\ImageOptimizerController::publicCachePath($storagePath, $width, $height, true);
        // filesize: an empty file left by a failed conversion must be generated again, not linked
        if (is_file(public_path($cachedWebp)) && filesize(public_path($cachedWebp)) > 0) {
            return asset($cachedWebp);
        }
        $params = ['path' => $storagePath, 'w' => $width];
        if ($height !== null) {
            $params['h'] = $height;
        }
        return url('/img/opt?' . http_build_query($params));
    }
}

if (!function_exists('optimized_image_or')) {
    /**
     * Optimized URL for a storage-relative image path, or the given fallback URL when the
     * path is empty, an absolute URL or an SVG (none of which the optimizer can serve).
     */
    function optimized_image_or(?string $storagePath, string $fallbackUrl, int $width, ?int $height = null): string
    {
        if ($storagePath === null || $storagePath === '' || filter_var($storagePath, FILTER_VALIDATE_URL)
            || str_ends_with(strtolower($storagePath), '.svg')) {
            return $fallbackUrl;
        }
        return optimized_image_url($storagePath, $width, $height);
    }
}

if (!function_exists('versioned_asset')) {
    /**
     * asset() URL with a file-modification-time query string, so public CSS/JS
     * can be cached long-term by browsers and still refresh after a deploy.
     */
    function versioned_asset(string $path): string
    {
        $file = public_path($path);
        $version = is_file($file) ? filemtime($file) : null;
        return asset($path) . ($version ? '?v=' . $version : '');
    }
}

if (!function_exists('admin_per_page_options')) {
    /**
     * Page sizes an admin can choose for list tables.
     *
     * @return array<int, int>
     */
    function admin_per_page_options(): array
    {
        return [10, 20, 50, 100, 200, 500];
    }
}

if (!function_exists('admin_per_page')) {
    /**
     * Rows per page for an admin list table. Takes ?per_page= when it is one of the allowed
     * sizes and remembers it in the session (per list), so AJAX searches, sorting and
     * pagination keep the same size until the admin picks another one.
     *
     * @param string|null $key List name for the remembered choice; defaults to the route name
     */
    function admin_per_page(?string $key = null, int $default = 10): int
    {
        $request = request();
        $sessionKey = 'admin_per_page.' . ($key ?? $request->route()?->getName() ?? $request->path());
        $requested = (int) $request->query('per_page', 0);

        if (in_array($requested, admin_per_page_options(), true)) {
            session([$sessionKey => $requested]);
            return $requested;
        }

        $remembered = (int) session($sessionKey, 0);

        return in_array($remembered, admin_per_page_options(), true) ? $remembered : $default;
    }
}

if (!function_exists('css_bundle_urls')) {
    /**
     * Concatenate public CSS files into one cached bundle (public/cache/css) so the layout
     * needs a single stylesheet request instead of many. @import rules are inlined in place
     * and relative url()s are rewritten, so the cascade is the same as linking the files
     * one by one. The bundle name hashes paths + mtimes, so edits produce a new bundle.
     * Falls back to individual versioned links if the bundle cannot be written.
     *
     * @param array<int, string> $paths Paths relative to public/ (e.g. css/rtl/layout.css)
     * @return array<int, string> Stylesheet URLs to link, in order
     */
    function css_bundle_urls(array $paths): array
    {
        $signature = 'v2;'; // bump when the bundle format changes
        foreach ($paths as $path) {
            $file = public_path($path);
            // Include files pulled in with @import, so editing an imported file rebuilds the bundle too
            $signature .= $path . ':' . css_bundle_mtime($path) . ';';
        }
        $bundlePath = 'cache/css/bundle-' . md5($signature) . '.css';
        $bundleFile = public_path($bundlePath);

        if (!is_file($bundleFile)) {
            // @charset is only honoured as the first bytes of a stylesheet
            $css = "@charset \"UTF-8\";\n";
            foreach ($paths as $path) {
                $css .= css_bundle_read($path) . "\n";
            }
            // Light minification: drop comments (keeping /*! license notices) and indentation
            $css = preg_replace('#/\*(?!!).*?\*/#s', '', $css);
            $css = preg_replace('/^[ \t]+|[ \t]+$/m', '', $css);
            $css = preg_replace("/\n{2,}/", "\n", $css);
            $dir = dirname($bundleFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $tmp = $bundleFile . '.' . uniqid('', true) . '.tmp';
            if (@file_put_contents($tmp, $css) === false || !@rename($tmp, $bundleFile)) {
                @unlink($tmp);
                return array_map('versioned_asset', $paths);
            }
        }

        // ?v= lets the long-lived cache rule in .htaccess apply (the name is already unique)
        return [asset($bundlePath) . '?v=' . substr(md5($signature), 0, 8)];
    }
}

if (!function_exists('css_bundle_mtime')) {
    /**
     * Latest modification time of a public CSS file and every local file it @imports (recursively).
     */
    function css_bundle_mtime(string $path, array $seen = []): int
    {
        $path = ltrim($path, '/');
        $file = public_path($path);
        if (isset($seen[$path]) || !is_file($file)) {
            return 0;
        }
        $seen[$path] = true;
        $mtime = (int) filemtime($file);
        $baseDir = trim(dirname($path), '/.');

        if (preg_match_all('/@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)["\']?/i', (string) file_get_contents($file), $matches)) {
            foreach ($matches[1] as $url) {
                if (preg_match('#^(https?:|//|data:)#i', $url)) {
                    continue;
                }
                $url = strtok($url, '?');
                $target = $url[0] === '/' ? $url : $baseDir . '/' . $url;
                $parts = [];
                foreach (explode('/', $target) as $segment) {
                    if ($segment === '..') {
                        array_pop($parts);
                    } elseif ($segment !== '.' && $segment !== '') {
                        $parts[] = $segment;
                    }
                }
                $mtime = max($mtime, css_bundle_mtime(implode('/', $parts), $seen));
            }
        }

        return $mtime;
    }
}

if (!function_exists('css_bundle_read')) {
    /**
     * Read one public CSS file for css_bundle_urls(): inline its local @imports
     * and make relative url() references absolute from the site root.
     */
    function css_bundle_read(string $path, array $seen = []): string
    {
        $path = ltrim($path, '/');
        $file = public_path($path);
        if (isset($seen[$path]) || !is_file($file)) {
            return '';
        }
        $seen[$path] = true;
        $css = preg_replace('/@charset\s+["\'][^"\']*["\']\s*;/i', '', (string) file_get_contents($file));
        $baseDir = trim(dirname($path), '/.');

        $resolve = function (string $url) use ($baseDir): string {
            if ($url === '' || $url[0] === '/' || $url[0] === '#' || preg_match('#^(data:|https?:|//)#i', $url)) {
                return $url;
            }
            $parts = [];
            foreach (explode('/', $baseDir . '/' . $url) as $segment) {
                if ($segment === '..') {
                    array_pop($parts);
                } elseif ($segment !== '.' && $segment !== '') {
                    $parts[] = $segment;
                }
            }
            return '/' . implode('/', $parts);
        };

        // Inline local @import rules (remote ones are left untouched)
        $css = preg_replace_callback(
            '/@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)["\']?\s*\)?\s*;/i',
            function ($m) use ($resolve, $seen) {
                $target = $resolve($m[1]);
                if (preg_match('#^(https?:|//)#i', $target)) {
                    return $m[0];
                }
                return css_bundle_read(strtok($target, '?'), $seen);
            },
            $css
        );

        // Rewrite relative url() references so they still resolve from the bundle location
        return preg_replace_callback(
            '/url\(\s*(["\']?)([^"\')]+)\1\s*\)/i',
            fn ($m) => 'url(' . $m[1] . $resolve(trim($m[2])) . $m[1] . ')',
            $css
        );
    }
}

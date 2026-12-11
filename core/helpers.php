<?php

require_once __DIR__ . '/../config/Database.php';

// Return the first image path of a product, or null when none is available
function bidora_product_image($productId)
{
    static $cache = [];

    $productId = (int) $productId;

    if ($productId <= 0) {
        return null;
    }

    if (array_key_exists($productId, $cache)) {
        return $cache[$productId];
    }

    $db = Database::getInstance()->getConnection();

    $stmt = $db->prepare(
        "SELECT image_path
         FROM product_images
         WHERE product_id = ?
         ORDER BY id ASC
         LIMIT 1"
    );

    $stmt->bind_param("i", $productId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $path = $row['image_path'] ?? null;

    if (
        !$path
        || !preg_match('#^uploads/products/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)
        || !is_file(__DIR__ . '/../' . $path)
    ) {
        $path = null;
    }

    return $cache[$productId] = $path;
}

// Render a product thumbnail that fills its container, with an icon fallback
function bidora_product_thumb($productId, $alt = '')
{
    $path = bidora_product_image($productId);

    if ($path === null) {
        return '📦';
    }

    return '<img src="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '"'
         . ' alt="' . htmlspecialchars((string) $alt, ENT_QUOTES, 'UTF-8') . '"'
         . ' loading="lazy"'
         . ' style="width:100%;height:100%;object-fit:cover;display:block;border-radius:inherit;">';
}

// Inline SVG icon set (stroke icons that inherit the current text colour and size)
function bidora_icon($name, $class = 'icon')
{
    static $paths = [
        'box'      => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
        'gavel'    => '<path d="m14 13-8.5 8.5a2.1 2.1 0 0 1-3-3L11 10"/><path d="m16 16 6-6"/><path d="m8 8 6-6"/><path d="m9 7 8 8"/><path d="m21 11-8-8"/>',
        'store'    => '<path d="M3 9 4.5 4h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/><path d="M10 20v-5h4v5"/>',
        'tag'      => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'cash'     => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 10v.01M18 14v.01"/>',
        'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>',
        'truck'    => '<path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'bell'     => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'cart'     => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1.5 1.5 0 0 0 1.5 1.1h8.9a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/>',
        'bag'      => '<path d="M5 7h14l-1 14H6L5 7Z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18.5 14a6.5 6.5 0 0 1 3 6"/>',
        'chat'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>',
        'star'     => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'heart'    => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1L12 21.5l8.8-8.8a5 5 0 0 0 0-7.1Z"/>',
        'bolt'     => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
        'trophy'   => '<path d="M8 21h8M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>',
        'camera'   => '<path d="M4 8h3l2-3h6l2 3h3v11H4V8Z"/><circle cx="12" cy="13" r="3.5"/>',
        'chart'    => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-3"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'scan'     => '<path d="M3 7V4h3M21 7V4h-3M3 17v3h3M21 17v3h-3"/><path d="M7 8v8M10 8v8M13 8v8M17 8v8"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'logout'   => '<path d="M15 4h4v16h-4"/><path d="M10 8 6 12l4 4"/><path d="M6 12h10"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check'    => '<path d="m5 12 5 5 9-10"/>',
        'shield'   => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];

    $body = $paths[$name] ?? $paths['box'];

    return '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
         . ' stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $body . '</svg>';
}

// Replace emoji pictographs in page text with matching SVG icons (keeps one consistent icon style)
function bidora_polish_output($html)
{
    static $map = [
        '📦' => 'box', '🔨' => 'gavel', '🏪' => 'store', '🏷' => 'tag', '💰' => 'cash', '💵' => 'cash',
        '💳' => 'card', '🚚' => 'truck', '🔍' => 'search', '🔔' => 'bell', '🛒' => 'cart', '🛍' => 'bag',
        '👥' => 'users', '💬' => 'chat', '⭐' => 'star', '♡' => 'heart', '⚡' => 'bolt', '🏆' => 'trophy',
        '📷' => 'camera', '📊' => 'chart', '👤' => 'user', '⏸' => 'clock', '✓' => 'check',
    ];

    $emoji = implode('|', array_map(fn($k) => preg_quote($k, '/'), array_keys($map)));

    $pattern = '/(<script\b.*?<\/script>|<style\b.*?<\/style>|<title\b.*?<\/title>|<option\b.*?<\/option>'
             . '|<textarea\b.*?<\/textarea>|<[^>]*>)|(?:' . $emoji . ')\x{FE0F}?|\s*(?:→|←)\s*/su';

    $out = preg_replace_callback($pattern, function ($m) use ($map) {
        if (!empty($m[1])) {
            return $m[1];
        }
        $token = trim($m[0]);
        if ($token === '→' || $token === '←') {
            return ' ';
        }
        $key = preg_replace('/\x{FE0F}/u', '', $token);
        return isset($map[$key]) ? bidora_icon($map[$key], 'icon icon-emoji') : $m[0];
    }, $html);

    return $out === null ? $html : $out;
}

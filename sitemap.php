<?php
/**
 * KADIS Events sitemap - static pages + every published blog post.
 * Lives next to index.html. Served as /sitemap.xml through .htaccess.
 */
header('Content-Type: application/xml; charset=utf-8');

$BASE         = 'https://eventmedia.kadisdigitals.com';
$SUPABASE_URL = 'https://rsygjttdwptbxsgfievo.supabase.co';
$SUPABASE_KEY = 'sb_publishable_o3TGYm2cKC0D_fIWy6T7VA_SjpiYBIq';

// .html pages that must NOT be listed
$EXCLUDE = ['post', 'addproduct', 'eventblogadmin'];

$urls = [];   // loc => ['lastmod' => 'Y-m-d'|null, 'img' => url|null]

/* 1. Static pages (index = the homepage "/") */
foreach (glob(__DIR__ . '/*.html') as $file) {
    $name = basename($file, '.html');
    if (in_array(strtolower($name), $EXCLUDE, true)) continue;
    if (stripos($name, 'admin') !== false) continue;
    $path = ($name === 'index') ? '/' : '/' . $name;   // .htaccess serves /media from media.html
    $urls[$BASE . $path] = ['lastmod' => date('Y-m-d', filemtime($file)), 'img' => null];
}

/* 2. Published posts from Supabase (cached 1 hour; old cache used if Supabase is down) */
$cache = sys_get_temp_dir() . '/kadis_events_sitemap_posts.json';
$rows  = null;
if (is_readable($cache) && (time() - filemtime($cache) < 3600)) {
    $rows = json_decode(file_get_contents($cache), true);
}
if (!is_array($rows)) {
    $ch = curl_init($SUPABASE_URL . '/rest/v1/posts?select=slug,created_at,img_url&published=eq.true&order=created_at.desc&limit=1000');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['apikey: ' . $SUPABASE_KEY, 'Authorization: Bearer ' . $SUPABASE_KEY],
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res !== false && $code === 200) {
        $rows = json_decode($res, true);
        if (is_array($rows)) @file_put_contents($cache, $res);
    }
}
if (!is_array($rows) && is_readable($cache)) {
    $rows = json_decode(file_get_contents($cache), true);
}
if (is_array($rows)) {
    foreach ($rows as $r) {
        if (empty($r['slug']) || !preg_match('/^[A-Za-z0-9._-]+$/', $r['slug'])) continue;
        $img = (!empty($r['img_url']) && preg_match('#^https?://#', $r['img_url'])) ? $r['img_url'] : null;
        $urls[$BASE . '/post?slug=' . rawurlencode($r['slug'])] = [
            'lastmod' => !empty($r['created_at']) ? substr($r['created_at'], 0, 10) : null,
            'img'     => $img,
        ];
    }
}
// the crawlable index of all guides
$urls[$BASE . '/articles'] = ['lastmod' => date('Y-m-d'), 'img' => null];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as $loc => $u) {
    echo "  <url>\n    <loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n";
    if ($u['lastmod']) echo "    <lastmod>{$u['lastmod']}</lastmod>\n";
    if ($u['img'])     echo "    <image:image><image:loc>" . htmlspecialchars($u['img'], ENT_XML1) . "</image:loc></image:image>\n";
    echo "  </url>\n";
}
echo '</urlset>';

<?php
/*
 * articles.php - a plain-HTML list of EVERY published guide, built on the server.
 * Google can follow every link without running JavaScript. Served as /articles.
 */
header('Content-Type: text/html; charset=utf-8');

$site        = 'https://eventmedia.kadisdigitals.com';
$supabaseUrl = 'https://rsygjttdwptbxsgfievo.supabase.co';
$anonKey     = 'sb_publishable_o3TGYm2cKC0D_fIWy6T7VA_SjpiYBIq';
$cacheFile   = sys_get_temp_dir() . '/kadis_events_articles.html';
$cacheSecs   = 1800;

if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheSecs) { readfile($cacheFile); exit; }

function fetchPosts($url, $key) {
    $endpoint = $url . '/rest/v1/posts?select=slug,title,cat,cats,created_at&published=eq.true&order=created_at.desc&limit=1000';
    $headers  = ['apikey: ' . $key, 'Authorization: Bearer ' . $key];
    $json = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HTTPHEADER => $headers]);
        $json = curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx  = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 10, 'header' => implode("\r\n", $headers)]]);
        $json = @file_get_contents($endpoint, false, $ctx);
    }
    $data = $json ? json_decode($json, true) : null;
    return (is_array($data) && !isset($data['message'])) ? $data : null;
}

$db = fetchPosts($supabaseUrl, $anonKey);
if ($db === null && is_file($cacheFile)) { readfile($cacheFile); exit; }   // Supabase down: reuse last good page
if ($db === null) { $db = []; }

$groups = []; $seen = [];
foreach ($db as $p) {
    $slug = $p['slug'] ?? '';
    if (!$slug || isset($seen[$slug])) continue;
    $seen[$slug] = true;
    $cat = '';
    if (!empty($p['cats']) && is_array($p['cats'])) $cat = (string)$p['cats'][0];
    elseif (!empty($p['cat'])) $cat = (string)$p['cat'];
    $cat = trim($cat) !== '' ? trim($cat) : 'More guides';
    $groups[$cat][] = ['slug' => $slug, 'title' => ($p['title'] ?? '') ?: $slug];
}
ksort($groups);
$total = count($seen);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Guides &amp; Articles | KADIS Events, Media &amp; Rentals, Abuja</title>
<meta name="description" content="Browse every KADIS guide on event equipment rental, media production, live streaming, weddings and corporate events in Abuja.">
<link rel="canonical" href="<?= e($site) ?>/articles">
<style>
  body{margin:0;background:rgb(46,45,44);color:#EDEEEC;font-family:Arial,sans-serif;line-height:1.6}
  a{color:#E8A15E;text-decoration:none}a:hover{text-decoration:underline}
  .wrap{max-width:980px;margin:0 auto;padding:0 24px}
  header{background:#131519;border-bottom:1px solid rgba(255,255,255,.1);padding:18px 0}
  header .wrap{display:flex;flex-wrap:wrap;gap:18px;align-items:center;justify-content:space-between;font-size:14px}
  header .brand{font-weight:700;color:#EDEEEC;font-size:17px}
  nav a{margin-right:18px;color:#9A9FA8}
  h1{font-size:34px;margin:44px 0 10px}
  .lead{color:#9A9FA8;margin:0 0 36px;font-size:15px}
  h2{font-size:20px;margin:38px 0 12px;border-bottom:1px solid rgba(255,255,255,.12);padding-bottom:8px}
  ul{list-style:none;margin:0;padding:0;columns:2;column-gap:36px}
  li{break-inside:avoid;margin:0 0 9px;font-size:15px}
  footer{margin:60px 0 40px;color:#9A9FA8;font-size:13px}
  @media(max-width:700px){ul{columns:1}h1{font-size:27px}}
</style>
</head>
<body>
<header><div class="wrap">
  <a class="brand" href="/">KADIS Events, Media &amp; Rentals</a>
  <nav><a href="/">Home</a><a href="/media">Media</a><a href="/event">Events</a><a href="/portfolio">Portfolio</a><a href="/blog">Blog</a></nav>
</div></header>
<main class="wrap">
  <h1>All Guides &amp; Articles</h1>
  <p class="lead"><?= (int)$total ?> guides on event equipment rental, media production, live streaming and event planning, from jobs we have run across Abuja.</p>
<?php foreach ($groups as $cat => $items): ?>
  <h2><?= e($cat) ?></h2>
  <ul>
<?php foreach ($items as $it): ?>
    <li><a href="/post?slug=<?= e(rawurlencode($it['slug'])) ?>"><?= e($it['title']) ?></a></li>
<?php endforeach; ?>
  </ul>
<?php endforeach; ?>
  <footer>&copy; <?= date('Y') ?> KADIS Events, Media &amp; Rentals, Abuja.</footer>
</main>
</body>
</html>
<?php
$html = ob_get_clean();
@file_put_contents($cacheFile, $html);
echo $html;

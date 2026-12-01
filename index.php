<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; media-src 'self'; base-uri 'self'; form-action 'self'");

$menuItems = [];
$databaseAvailable = true;
try {
    $menuItems = database()->query('SELECT id, name, description, image_path, price FROM menu_items WHERE is_available = 1 ORDER BY id')->fetchAll();
} catch (Throwable $exception) {
    // The homepage remains useful before MariaDB is configured; production logs should capture this.
    $databaseAvailable = false;
    $menuItems = [
        ['name' => 'Jollof Rice', 'description' => 'Smoky party-style jollof rice.', 'image_path' => 'image/jollofrice.jpg', 'price' => 2500],
        ['name' => 'Suya', 'description' => 'Grilled spiced meat with onions and pepper.', 'image_path' => 'image/Suya.jpg', 'price' => 3500],
        ['name' => 'Akara', 'description' => 'Crispy Nigerian bean cakes.', 'image_path' => 'image/Akara.jpg', 'price' => 1500],
        ['name' => 'Fried Rice', 'description' => 'Seasoned fried rice with fresh vegetables.', 'image_path' => 'image/FriedRice.jpg', 'price' => 2800],
    ];
}

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function naira(float|string $amount): string { return '₦' . number_format((float) $amount, 2); }
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Fresh Nigerian favourites, prepared with care and delivered with joy.">
  <title>Chop One Chop Two | Nigerian comfort food</title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
  <header class="site-header">
    <a class="brand" href="index.php" aria-label="Chop One Chop Two home"><img src="image/Chop1Chop2.png" alt="" width="52" height="52"><span>Chop One <b>Chop Two</b></span></a>
    <nav aria-label="Main navigation"><a href="#menu">Menu</a><a href="chop1chop2pg2.html">Our story</a><a href="Chop1Chop2pg3.html">Contact</a><a class="nav-cta" href="#order">Start an order</a></nav>
  </header>
  <main>
    <section class="hero">
      <div class="hero-copy"><p class="eyebrow">Made for the good moments</p><h1>Big flavour.<br><em>Zero fuss.</em></h1><p class="hero-text">From smoky suya to comforting jollof, your next favourite meal is only a few clicks away.</p><a class="button" href="#menu">Explore the menu <span>→</span></a></div>
      <div class="hero-card"><span class="stamp">Fresh<br>daily</span><img src="image/Suya.jpg" alt="Freshly grilled suya with onions" width="560" height="420"><div><strong>Today’s table</strong><span>Suya · Jollof · Good vibes</span></div></div>
    </section>
    <section class="menu-section" id="menu"><div class="section-heading"><div><p class="eyebrow">The good stuff</p><h2>Pick your pleasure.</h2></div><span class="menu-note">Simple ingredients. Serious satisfaction.</span></div><div class="menu-grid">
      <?php foreach ($menuItems as $item): ?><article class="menu-card"><img src="<?= e((string) $item['image_path']) ?>" alt="<?= e((string) $item['name']) ?>" loading="lazy" width="480" height="320"><div class="menu-card-body"><div><h3><?= e((string) $item['name']) ?></h3><p><?= e((string) ($item['description'] ?? 'Made fresh to order.')) ?></p></div><strong><?= naira($item['price']) ?></strong></div></article><?php endforeach; ?>
    </div></section>
    <section class="order-strip" id="order"><div><p class="eyebrow">Coming next</p><h2>Ordering is getting a glow-up.</h2><p>Our secure checkout and delivery flow is being built on the MariaDB foundation in this repository.</p></div><a class="button button-light" href="Chop1Chop2pg3.html">Talk to us <span>→</span></a></section>
  </main>
  <footer><span>© <?= date('Y') ?> Chop One Chop Two</span><span><?= $databaseAvailable ? 'Menu connected' : 'Preview menu · configure MariaDB to connect' ?></span></footer>
</body>
</html>

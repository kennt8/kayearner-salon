<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$menu = $pdo->query('SELECT service_name, service_amount, duration_minutes, service_type FROM services ORDER BY service_type, service_name LIMIT 10')->fetchAll();
$grouped = [];
foreach ($menu as $m) {
    $grouped[$m['service_type'] ?: 'Atelier'][] = $m;
}
$stylists = $pdo->query('SELECT stylist_name FROM hair_stylists WHERE is_active = 1 ORDER BY stylist_name')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'The atelier';
require __DIR__ . '/includes/header.php';
$img = BASE_URL . '/assets/images';
?>
<section class="hero">
    <div class="hero-copy" data-reveal>
        <p class="kicker">Kayearner Atelier</p>
        <h1>Hair, considered. <em>Beauty, unhurried.</em></h1>
        <p class="lead">A private salon for cut, colour, and care. Reserve your chair online, then settle in — payment is cash at the house.</p>
        <div class="hero-actions">
            <a class="btn" href="<?= BASE_URL ?>/register.php">Reserve a visit</a>
            <a class="btn secondary" href="<?= BASE_URL ?>/services.php">The menu</a>
        </div>
        <div class="hero-meta">
            <span>By appointment</span>
            <span>Cash at the salon</span>
            <span>Philippines</span>
        </div>
    </div>
    <div class="hero-visual">
        <img src="<?= $img ?>/hero.jpg" alt="Sunlit salon interior with styling chairs" width="1200" height="1600" fetchpriority="high">
        <span class="hero-caption">The floor · by appointment</span>
    </div>
</section>

<section class="band" id="atelier">
    <div class="split band-inner">
        <div class="figure" data-reveal="image">
            <img src="<?= $img ?>/portrait.jpg" alt="Stylist blow-drying a client's hair" width="900" height="1200">
            <span class="figure-note">Est. for those who linger</span>
        </div>
        <div class="split-copy" data-reveal>
            <p class="kicker">The house</p>
            <h2>An atelier, not a rush.</h2>
            <p class="lead">Kayearner is built around one chair at a time: considered cuts, patient colour, and treatments that leave the hair — and the person — looking quietly finished.</p>
            <p>We keep the floor unhurried. You choose the service and the stylist, see the open hours, and arrive knowing the chair is yours. There is no online payment. Bring cash; the team confirms the visit and records it when you sit down.</p>
            <p><a class="btn secondary" href="<?= BASE_URL ?>/login.php">Log in to book</a></p>
        </div>
    </div>
</section>

<section class="band band--paper" id="menu">
    <div class="band-inner">
        <div class="menu-intro" data-reveal>
            <div>
                <p class="kicker">The menu</p>
                <h2>Cut, colour, care.</h2>
            </div>
            <p>A living list from the salon books. Times are a guide; your stylist will still work to the hair in front of them.</p>
        </div>
        <?php if ($grouped): ?>
        <div class="menu-grid">
            <?php $i = 0; foreach ($grouped as $type => $items): ?>
            <div class="menu-col" data-reveal data-delay="<?= $i * 80 ?>">
                <h3><?= e($type) ?></h3>
                <ul class="menu-list">
                    <?php foreach ($items as $m): ?>
                    <li>
                        <span class="name"><?= e($m['service_name']) ?><small><?= (int)$m['duration_minutes'] ?> minutes</small></span>
                        <span class="dots"></span>
                        <span class="price">₱<?= number_format((float)$m['service_amount'], 0) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php $i++; endforeach; ?>
        </div>
        <?php else: ?>
            <p class="muted">Services will be listed here soon.</p>
        <?php endif; ?>
        <p style="margin-top:36px"><a class="btn" href="<?= BASE_URL ?>/services.php">View the full menu</a></p>
    </div>
</section>

<section class="band" id="gallery">
    <div class="band-inner">
        <div data-reveal>
            <p class="kicker">Gallery</p>
            <h2>The work, in light.</h2>
        </div>
        <div class="gallery" style="margin-top:32px">
            <figure data-reveal="image">
                <img src="<?= $img ?>/styling.jpg" alt="Hairstylist working with scissors and comb" width="800" height="1200">
                <figcaption>Cut</figcaption>
            </figure>
            <figure data-reveal="image" data-delay="80">
                <img src="<?= $img ?>/treatment.jpg" alt="Editorial beauty portrait" width="800" height="800">
                <figcaption>Portrait</figcaption>
            </figure>
            <figure data-reveal="image" data-delay="120">
                <img src="<?= $img ?>/color.jpg" alt="Colour and cosmetics at the station" width="800" height="800">
                <figcaption>Colour</figcaption>
            </figure>
            <figure data-reveal="image" data-delay="160">
                <img src="<?= $img ?>/care.jpg" alt="Hair treatment and wash" width="800" height="800">
                <figcaption>Care</figcaption>
            </figure>
            <figure data-reveal="image" data-delay="200">
                <img src="<?= $img ?>/makeup.jpg" alt="Makeup and finishing" width="800" height="800">
                <figcaption>Finish</figcaption>
            </figure>
        </div>
    </div>
</section>

<?php if ($stylists): ?>
<section class="band band--cream" id="stylists">
    <div class="stylist-stage band-inner">
        <div data-reveal>
            <p class="kicker">The team</p>
            <h2>Hands you can trust with your hair.</h2>
            <p>Log in to see who is on the floor the day you want. Every stylist keeps their own book so the chair is never double-booked.</p>
        </div>
        <div class="stylist-list">
            <?php foreach ($stylists as $n => $name): ?>
            <div class="stylist-row-item" data-reveal data-delay="<?= $n * 60 ?>">
                <span class="mono"><?= e(initials($name)) ?></span>
                <div>
                    <strong><?= e($name) ?></strong>
                    <span>Hair stylist · Kayearner</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="band" id="visit">
    <div class="band-inner">
        <div data-reveal>
            <p class="kicker">The visit</p>
            <h2>Three quiet steps.</h2>
        </div>
        <ol class="steps" style="margin-top:40px">
            <li data-reveal>
                <span class="step-num">01</span>
                <strong>Choose the work</strong>
                <p>Pick one service or several. The page totals the price and the time before you commit the chair.</p>
            </li>
            <li data-reveal data-delay="80">
                <span class="step-num">02</span>
                <strong>Name the hour</strong>
                <p>Select a stylist and an open time. The book is checked for you, so no two guests share a chair.</p>
            </li>
            <li data-reveal data-delay="160">
                <span class="step-num">03</span>
                <strong>Pay in the salon</strong>
                <p>Arrive, settle in, and pay in cash. Staff confirm the booking and record the payment on the floor.</p>
            </li>
        </ol>
    </div>
</section>

<section class="cta-band band--ink" id="reserve">
    <div class="cta-copy" data-reveal>
        <p class="kicker">Private books</p>
        <h2>Your chair is waiting to be named.</h2>
        <p>Create an account to reserve a visit, follow upcoming appointments, and see when your stylist is free.</p>
        <p style="margin-top:24px">
            <a class="btn on-dark" href="<?= BASE_URL ?>/register.php">Create an account</a>
            <a class="btn secondary on-dark" href="<?= BASE_URL ?>/login.php">Log in</a>
        </p>
    </div>
    <div class="cta-visual" data-reveal="image">
        <img src="<?= $img ?>/detail.jpg" alt="Close portrait of styled hair" width="900" height="1100">
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$featured = array_slice(fetch_hostels(), 0, 3);

render_header('StayNest', 'page-home', 'home');
?>
    <main id="main-content" class="content">
        <section class="landing-hero reveal-up">
            <div class="landing-orb orb-one"></div>
            <div class="landing-orb orb-two"></div>
            <div class="landing-gridlines"></div>
            <div class="landing-grid">
                <div class="landing-copy">
                    <p class="eyebrow">Premium Student Living</p>
                    <h1 class="section-heading">A refined way to discover your next hostel stay.</h1>
                    <p class="section-copy">StayNest blends premium presentation with practical search tools, helping students compare trusted spaces and giving owners a polished stage for standout listings.</p>
                    <div class="landing-metrics">
                        <div class="metric-card reveal-up interactive-lift" style="--delay: 0.1s;">
                            <strong><?= count($featured) ?></strong>
                            <span>Featured stays curated right now</span>
                        </div>
                        <div class="metric-card reveal-up interactive-lift" style="--delay: 0.18s;">
                            <strong>24/7</strong>
                            <span>Accessible browsing across devices</span>
                        </div>
                        <div class="metric-card reveal-up interactive-lift" style="--delay: 0.26s;">
                            <strong>2</strong>
                            <span>Dedicated journeys for students and owners</span>
                        </div>
                    </div>
                    <div class="card-actions landing-actions">
                        <a class="action-btn" href="hostel.php">Explore Hostels</a>
                        <?php if (!empty($featured)): ?>
                            <a class="action-btn secondary" href="hostel-detail.php?id=<?= (int) $featured[0]['id'] ?>">Preview Signature Stay</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="landing-showcase reveal-up" style="--delay: 0.16s;">
                    <div class="showcase-panel spotlight-card interactive-lift">
                        <span class="home-badge">Luxury Overview</span>
                        <h2>Designed for confident decisions</h2>
                        <p>Elegant cards, rich hostel details, secure accounts, and owner-friendly controls in one premium platform.</p>
                        <div class="showcase-stack">
                            <div class="showcase-stat">
                                <span class="stat-label">Search Experience</span>
                                <strong>Fast, focused, distraction-free</strong>
                            </div>
                            <div class="showcase-stat">
                                <span class="stat-label">Owner Presence</span>
                                <strong>Clean listing presentation with better trust</strong>
                            </div>
                            <div class="showcase-stat">
                                <span class="stat-label">Platform Feel</span>
                                <strong>Luxury visuals with practical hostel data</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="home-section reveal-up" style="--delay: 0.08s;">
            <div class="section-header-row">
                <h2 class="sub-heading">Choose Your Experience</h2>
                <p class="landing-mini-copy">Two tailored journeys built for discovery and listing management.</p>
            </div>
            <div class="mode-grid">
                <article class="mode-card student-mode reveal-up interactive-lift" style="--delay: 0.1s;">
                    <span class="home-badge">Student Mode</span>
                    <h3>Search and compare hostels with confidence</h3>
                    <p>Students can explore available hostels by city and area, review amenities and pricing, and choose a place that fits their daily routine and budget.</p>
                    <div class="card-actions">
                        <a class="action-btn" href="register.php">Register as Student</a>
                        <a class="action-btn secondary" href="hostel.php">Browse Hostels</a>
                    </div>
                </article>
                <article class="mode-card owner-mode reveal-up interactive-lift" style="--delay: 0.2s;">
                    <span class="home-badge">Owner Mode</span>
                    <h3>Manage hostel listings more efficiently</h3>
                    <p>Owners can sign in to their dashboard, publish new hostel listings, update property information, and maintain a cleaner presence for prospective students.</p>
                    <div class="card-actions">
                        <a class="action-btn" href="register.php">Register as Owner</a>
                        <a class="action-btn secondary" href="owner-dashboard.php">Open Owner Panel</a>
                    </div>
                </article>
            </div>
        </section>

        <section class="home-section reveal-up" style="--delay: 0.12s;">
            <div class="section-header-row">
                <h2 class="sub-heading">Signature Hostels</h2>
                <a class="text-link" href="hostel.php">See all hostels</a>
            </div>
            <div class="home-card-grid">
                <?php foreach ($featured as $hostel): ?>
                    <article class="home-card reveal-up interactive-lift">
                        <span class="home-badge"><?= h($hostel['city']) ?></span>
                        <h3><?= h($hostel['name']) ?></h3>
                        <p><?= h($hostel['city']) ?>, <?= h($hostel['area']) ?></p>
                        <p><?= h($hostel['facilities']) ?></p>
                        <strong>Rs. <?= number_format((float) $hostel['price']) ?> / month</strong>
                        <a class="action-btn" href="hostel-detail.php?id=<?= (int) $hostel['id'] ?>">Open Detail</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="home-section reveal-up" style="--delay: 0.14s;">
            <div class="luxury-banner interactive-lift">
                <div>
                    <p class="eyebrow">Editorial Quality</p>
                    <h2 class="sub-heading">Every listing feels more premium before a student ever clicks.</h2>
                </div>
                <p class="section-copy">StayNest gives hostel owners a stronger first impression and gives students a calmer, more elevated browsing experience from the first scroll.</p>
            </div>
        </section>

        <section class="home-section reveal-up" style="--delay: 0.16s;">
            <div class="section-header-row">
                <h2 class="sub-heading">Why Use StayNest</h2>
            </div>
            <div class="feature-grid">
                <article class="feature-card reveal-up interactive-lift" style="--delay: 0.1s;">
                    <h3>Secure Account Access</h3>
                    <p>Student and owner accounts are handled on the server for a safer and more reliable login experience.</p>
                </article>
                <article class="feature-card reveal-up interactive-lift" style="--delay: 0.18s;">
                    <h3>Live Hostel Listings</h3>
                    <p>Hostel cards, filters, and detail pages are powered by database records so information stays organized and easy to manage.</p>
                </article>
                <article class="feature-card reveal-up interactive-lift" style="--delay: 0.26s;">
                    <h3>Dedicated Owner Dashboard</h3>
                    <p>Each owner gets a focused dashboard to add hostels, review their listings, and update details without extra complexity.</p>
                </article>
                <article class="feature-card reveal-up interactive-lift" style="--delay: 0.34s;">
                    <h3>Built for Students and Owners</h3>
                    <p>The platform supports separate experiences for students searching for stays and owners managing hostel properties.</p>
                </article>
            </div>
        </section>
    </main>
<?php render_footer(); ?>

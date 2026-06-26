<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'area' => trim($_GET['area'] ?? ''),
    'price' => trim($_GET['price'] ?? ''),
];

$hostels = fetch_hostels($filters);
$areas = fetch_distinct_areas();
$user = current_user();
$actionLabel = $user && $user['role'] === 'owner' ? 'Manage Listing' : 'Book Now';

render_header('Hostels', 'page-hostel', 'hostel');
?>
    <main id="main-content" class="content">
        <h1 class="section-heading">Find Your Next Hostel Stay</h1>
        <p class="section-copy">Browse hostels by city, compare facilities, check contact details, and open the full detail page before booking.</p>
        <form class="filter-bar" method="get">
            <input type="hidden" name="search" value="<?= h($filters['search']) ?>">
            <div class="filter-group">
                <label class="filter-label" for="areaFilter">Area</label>
                <select class="filter-select" id="areaFilter" name="area">
                    <option value="">All Areas</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= h($area) ?>" <?= $filters['area'] === $area ? 'selected' : '' ?>><?= h($area) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label class="filter-label" for="priceFilter">Price</label>
                <select class="filter-select" id="priceFilter" name="price">
                    <option value="">All Prices</option>
                    <option value="low" <?= $filters['price'] === 'low' ? 'selected' : '' ?>>Below Rs. 7,000</option>
                    <option value="mid" <?= $filters['price'] === 'mid' ? 'selected' : '' ?>>Rs. 7,000 - Rs. 8,000</option>
                    <option value="high" <?= $filters['price'] === 'high' ? 'selected' : '' ?>>Above Rs. 8,000</option>
                </select>
            </div>
            <div class="card-actions">
                <button class="action-btn" type="submit">Apply Filter</button>
                <a class="action-btn secondary" href="hostel.php">Reset</a>
            </div>
        </form>
        <section class="hostel-grid">
            <?php if (!$hostels): ?>
                <div class="empty-state">No hostels found for the selected area and price.</div>
            <?php endif; ?>
            <?php foreach ($hostels as $hostel): ?>
                <?php $galleryImages = hostel_image_paths($hostel); ?>
                <article class="hostel-card">
                    <div class="hostel-image-frame">
                        <img class="hostel-image" src="<?= h(hostel_image_url($hostel)) ?>" alt="<?= h($hostel['name']) ?> room">
                        <?php if (count($galleryImages) > 1): ?>
                            <span class="image-count-badge"><?= h((string) count($galleryImages)) ?> photos</span>
                        <?php endif; ?>
                    </div>
                    <h2><?= h($hostel['name']) ?></h2>
                    <p class="hostel-location"><?= h($hostel['state_name']) ?>, <?= h($hostel['city']) ?>, <?= h($hostel['area']) ?></p>
                    <p class="hostel-contact">Contact: <?= h($hostel['contact_detail']) ?></p>
                    <p class="hostel-contact">Available rooms: <?= h((string) ((int) ($hostel['available_rooms'] ?? 0))) ?></p>
                    <p class="hostel-price">Price: Rs. <?= number_format((float) $hostel['price']) ?> / month</p>
                    <div class="hostel-facilities">
                        <?php foreach (array_map('trim', explode(',', $hostel['facilities'])) as $facility): ?>
                            <span class="facility-tag"><?= h($facility) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-actions">
                        <a class="action-btn" href="hostel-detail.php?id=<?= (int) $hostel['id'] ?>"><?= h($actionLabel) ?></a>
                        <a class="action-btn secondary" href="hostel-detail.php?id=<?= (int) $hostel['id'] ?>">View Details</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </main>
<?php render_footer(); ?>

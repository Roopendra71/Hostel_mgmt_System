<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_GET['id'] ?? 0);
$hostel = fetch_hostel($id);

if (!$hostel) {
    redirect('hostel.php');
}

$user = current_user();
$canViewUnapprovedHostel = $user && (
    $user['role'] === 'admin'
    || ($user['role'] === 'owner' && (int) ($hostel['owner_id'] ?? 0) === (int) ($user['id'] ?? 0))
);

if ((string) ($hostel['approval_status'] ?? 'approved') !== 'approved' && !$canViewUnapprovedHostel) {
    redirect('hostel.php');
}

$relatedHostels = fetch_related_hostels((int) $hostel['id']);
$bookingMessage = null;
$reviewMessage = null;
$bookingValues = [
    'full_name' => trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? '')),
    'email' => (string) ($user['email'] ?? ''),
    'phone' => (string) ($user['phone'] ?? ''),
    'rooms_requested' => '1',
    'move_in_date' => '',
    'note' => '',
];
$reviewValues = [
    'rating' => '',
    'comment' => '',
];

if ($user && $user['role'] === 'student') {
    $existingReview = fetch_user_hostel_review((int) $hostel['id'], (int) $user['id']);

    if ($existingReview) {
        $reviewValues = [
            'rating' => (string) ((int) ($existingReview['rating'] ?? 0)),
            'comment' => (string) ($existingReview['comment'] ?? ''),
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_hostel'])) {
    if (!$user) {
        redirect('login.php?redirect=' . rawurlencode('hostel-detail.php?id=' . (int) $hostel['id'] . '#booking-form'));
    }

    if ($user['role'] === 'owner') {
        $bookingMessage = ['type' => 'error', 'text' => 'Owner accounts cannot place hostel bookings.'];
    } else {
        $bookingValues = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'rooms_requested' => trim((string) ($_POST['rooms_requested'] ?? '1')),
            'move_in_date' => trim((string) ($_POST['move_in_date'] ?? '')),
            'note' => trim((string) ($_POST['note'] ?? '')),
        ];
        $bookingMessage = create_hostel_booking((int) $hostel['id'], (int) $user['id'], $bookingValues);

        if ($bookingMessage['type'] === 'success') {
            redirect('hostel-detail.php?id=' . (int) $hostel['id'] . '&booking=success');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!$user) {
        redirect('login.php?redirect=' . rawurlencode('hostel-detail.php?id=' . (int) $hostel['id'] . '#reviews'));
    }

    if ($user['role'] !== 'student') {
        $reviewMessage = ['type' => 'error', 'text' => 'Only student accounts can post hostel reviews.'];
    } else {
        $reviewValues = [
            'rating' => trim((string) ($_POST['rating'] ?? '')),
            'comment' => trim((string) ($_POST['comment'] ?? '')),
        ];
        $reviewMessage = create_or_update_hostel_review((int) $hostel['id'], (int) $user['id'], $reviewValues);

        if ($reviewMessage['type'] === 'success') {
            redirect('hostel-detail.php?id=' . (int) $hostel['id'] . '&review=success#reviews');
        }
    }
}

if (($_GET['booking'] ?? '') === 'success') {
    $bookingMessage = ['type' => 'success', 'text' => 'Your hostel booking request has been sent successfully.'];
}

if (($_GET['review'] ?? '') === 'success') {
    $reviewMessage = ['type' => 'success', 'text' => 'Your review is now visible on this hostel page.'];
}

$reviewSummary = fetch_hostel_review_summary((int) $hostel['id']);
$reviews = fetch_hostel_reviews((int) $hostel['id']);
$galleryImages = hostel_image_paths($hostel);

$primaryAction = $user && $user['role'] === 'owner' ? 'Manage Listing' : 'Book Now';
$primaryHref = $user
    ? ($user['role'] === 'owner' ? 'owner-dashboard.php' : '#booking-form')
    : 'login.php?redirect=' . rawurlencode('hostel-detail.php?id=' . (int) $hostel['id'] . '#booking-form');

render_header('Hostel Detail', 'page-hostel-detail', 'hostel');
?>
    <main id="main-content" class="content">
        <section class="detail-layout">
            <section class="detail-panel">
                <?php if ($galleryImages): ?>
                    <section class="detail-slider" aria-label="Hostel room gallery" tabindex="0">
                        <div class="detail-image-wrap detail-slider-stage">
                            <?php foreach ($galleryImages as $index => $imagePath): ?>
                                <img
                                    class="detail-image detail-slide<?= $index === 0 ? ' is-active' : '' ?>"
                                    src="<?= h($imagePath) ?>"
                                    alt="<?= h($hostel['name']) ?> photo <?= $index + 1 ?>"
                                    data-slide-index="<?= $index ?>"
                                    <?= $index === 0 ? '' : 'hidden' ?>
                                >
                            <?php endforeach; ?>
                            <?php if (count($galleryImages) > 1): ?>
                                <button class="detail-slider-btn detail-slider-prev" type="button" aria-label="Previous photo">&#8249;</button>
                                <button class="detail-slider-btn detail-slider-next" type="button" aria-label="Next photo">&#8250;</button>
                                <div class="detail-slider-counter">
                                    <span data-current-slide>1</span> / <?= h((string) count($galleryImages)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if (count($galleryImages) > 1): ?>
                            <div class="detail-slider-dots" aria-label="Choose hostel photo">
                                <?php foreach ($galleryImages as $index => $imagePath): ?>
                                    <button
                                        class="detail-slider-dot<?= $index === 0 ? ' is-active' : '' ?>"
                                        type="button"
                                        aria-label="Show photo <?= $index + 1 ?>"
                                        aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                                        data-dot-index="<?= $index ?>"
                                    ></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <div class="detail-image-wrap">
                        <img class="detail-image" src="<?= h(hostel_image_url($hostel)) ?>" alt="<?= h($hostel['name']) ?> room">
                    </div>
                <?php endif; ?>
                <div class="detail-header">
                    <div>
                        <h1 class="section-heading"><?= h($hostel['name']) ?></h1>
                        <p class="section-copy">Complete hostel information including location, facilities, contact details, address, and booking access.</p>
                    </div>
                    <span class="detail-badge"><?= h($hostel['city']) ?></span>
                </div>
                <div class="detail-meta">
                    <div class="detail-meta-row"><div class="detail-label">State</div><div class="detail-value"><?= h($hostel['state_name']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">City</div><div class="detail-value"><?= h($hostel['city']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Area</div><div class="detail-value"><?= h($hostel['area']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Available Rooms</div><div class="detail-value"><?= h((string) ((int) ($hostel['available_rooms'] ?? 0))) ?></div></div>
                    <?php if ($canViewUnapprovedHostel): ?>
                        <div class="detail-meta-row"><div class="detail-label">Approval Status</div><div class="detail-value"><?= h(ucfirst((string) ($hostel['approval_status'] ?? 'pending'))) ?></div></div>
                    <?php endif; ?>
                    <div class="detail-meta-row"><div class="detail-label">Facilities</div><div class="detail-value"><?= h($hostel['facilities']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Contact</div><div class="detail-value"><?= h($hostel['contact_detail']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Address</div><div class="detail-value"><?= h($hostel['address']) ?></div></div>
                </div>
                <section class="reviews-panel" id="reviews">
                    <div class="section-header-row">
                        <h2 class="sub-heading">Student Reviews</h2>
                    </div>
                    <div class="review-summary-card">
                        <div class="review-summary-score">
                            <strong><?= $reviewSummary['average_rating'] !== null ? h(number_format((float) $reviewSummary['average_rating'], 1)) : 'New' ?></strong>
                            <span><?= $reviewSummary['average_rating'] !== null ? '/ 5.0 average rating' : 'No ratings yet' ?></span>
                        </div>
                        <div class="review-summary-meta">
                            <span><?= h((string) $reviewSummary['total_reviews']) ?> student review<?= $reviewSummary['total_reviews'] === 1 ? '' : 's' ?></span>
                        </div>
                    </div>
                    <?php if ($reviewMessage): ?>
                        <p class="page-message <?= h($reviewMessage['type']) ?>"><?= h($reviewMessage['text']) ?></p>
                    <?php endif; ?>
                    <?php if ($reviews): ?>
                        <div class="review-list">
                            <?php foreach ($reviews as $review): ?>
                                <article class="review-card">
                                    <div class="review-card-header">
                                        <div>
                                            <strong><?= h(trim((string) $review['first_name'] . ' ' . (string) $review['last_name'])) ?></strong>
                                            <p class="review-date">Reviewed on <?= h(date('d M Y', strtotime((string) $review['updated_at']))) ?></p>
                                        </div>
                                        <span class="review-rating" aria-label="<?= h((string) $review['rating']) ?> out of 5 stars">
                                            <?php for ($starIndex = 1; $starIndex <= 5; $starIndex++): ?>
                                                <span class="<?= $starIndex <= (int) $review['rating'] ? '' : 'review-rating-muted' ?>" aria-hidden="true"><?= $starIndex <= (int) $review['rating'] ? '&#9733;' : '&#9734;' ?></span>
                                            <?php endfor; ?>
                                        </span>
                                    </div>
                                    <p class="review-comment"><?= nl2br(h((string) $review['comment'])) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">No student reviews yet. Be the first to share your experience with this hostel.</div>
                    <?php endif; ?>
                </section>
            </section>
            <aside class="detail-side">
                <div class="price-box">
                    <span>Starting Price</span>
                    <strong>Rs. <?= number_format((float) $hostel['price']) ?> / month</strong>
                </div>
                <div class="info-list">
                    <div class="info-item">Role access: <?= h($user['role'] ?? 'guest') ?></div>
                    <div class="info-item">Booking support: 24/7 contact assistance</div>
                    <div class="info-item">Availability: <?= (int) ($hostel['available_rooms'] ?? 0) > 0 ? 'Rooms available' : 'Sold out' ?></div>
                </div>
                <div class="hostel-facilities">
                    <?php foreach (array_map('trim', explode(',', $hostel['facilities'])) as $facility): ?>
                        <span class="facility-tag"><?= h($facility) ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="detail-actions">
                    <a class="action-btn" href="<?= h($primaryHref) ?>"><?= h($primaryAction) ?></a>
                    <a class="action-btn secondary" href="hostel.php">Back to Hostel List</a>
                </div>
                <?php if ($user && $user['role'] !== 'owner' && (int) ($hostel['available_rooms'] ?? 0) > 0): ?>
                    <section class="booking-card" id="booking-form">
                        <h2 class="sub-heading">Book this hostel</h2>
                        <p class="section-copy">Send your booking request with your preferred move-in date. Your details will be saved in your account.</p>
                        <?php if ($bookingMessage): ?>
                            <p class="page-message <?= h($bookingMessage['type']) ?>"><?= h($bookingMessage['text']) ?></p>
                        <?php endif; ?>
                        <form class="auth-form" method="post">
                            <input type="hidden" name="book_hostel" value="1">
                            <div class="form-row">
                                <label class="form-label" for="bookingName">Full Name</label>
                                <input class="form-input" id="bookingName" name="full_name" type="text" value="<?= h($bookingValues['full_name']) ?>" required>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="bookingEmail">Email Address</label>
                                <input class="form-input" id="bookingEmail" name="email" type="email" value="<?= h($bookingValues['email']) ?>" required>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="bookingPhone">Phone Number</label>
                                <input class="form-input" id="bookingPhone" name="phone" type="text" value="<?= h($bookingValues['phone']) ?>" required>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="bookingRooms">Rooms to Book</label>
                                <input class="form-input" id="bookingRooms" name="rooms_requested" type="number" min="1" max="<?= h((string) ((int) ($hostel['available_rooms'] ?? 0))) ?>" value="<?= h($bookingValues['rooms_requested']) ?>" required>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="moveInDate">Preferred Move-in Date</label>
                                <input class="form-input" id="moveInDate" name="move_in_date" type="date" min="<?= h(date('Y-m-d')) ?>" value="<?= h($bookingValues['move_in_date']) ?>" required>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="bookingNote">Message</label>
                                <textarea class="form-input" id="bookingNote" name="note" rows="4" placeholder="Add any room, timing, or facility preference."><?= h($bookingValues['note']) ?></textarea>
                            </div>
                            <button class="action-btn" type="submit">Submit Booking Request</button>
                        </form>
                    </section>
                <?php elseif (!$user && (int) ($hostel['available_rooms'] ?? 0) > 0): ?>
                    <section class="booking-card" id="booking-form">
                        <h2 class="sub-heading">Book this hostel</h2>
                        <p class="section-copy">Please login as a student to submit your hostel booking request.</p>
                        <a class="action-btn" href="login.php?redirect=<?= rawurlencode('hostel-detail.php?id=' . (int) $hostel['id'] . '#booking-form') ?>">Login to Book</a>
                    </section>
                <?php elseif ((int) ($hostel['available_rooms'] ?? 0) < 1): ?>
                    <section class="booking-card" id="booking-form">
                        <h2 class="sub-heading">Book this hostel</h2>
                        <p class="section-copy">No rooms are currently available for this hostel. Please check back later or browse another listing.</p>
                    </section>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'student'): ?>
                    <section class="booking-card">
                        <h2 class="sub-heading"><?= $reviewValues['rating'] !== '' ? 'Update your review' : 'Write a student review' ?></h2>
                        <p class="section-copy">Rate this hostel and leave a short comment to help other students.</p>
                        <form class="auth-form" method="post" action="hostel-detail.php?id=<?= (int) $hostel['id'] ?>#reviews">
                            <input type="hidden" name="submit_review" value="1">
                            <div class="form-row">
                                <label class="form-label" for="reviewRating">Rating</label>
                                <select class="form-input" id="reviewRating" name="rating" required>
                                    <option value="">Select a rating</option>
                                    <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                                        <option value="<?= $stars ?>" <?= $reviewValues['rating'] === (string) $stars ? 'selected' : '' ?>>
                                            <?= h((string) $stars) ?> Star<?= $stars === 1 ? '' : 's' ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-row">
                                <label class="form-label" for="reviewComment">Comment</label>
                                <textarea class="form-input" id="reviewComment" name="comment" rows="5" maxlength="1000" placeholder="Share what stood out about the rooms, location, cleanliness, food, or overall stay." required><?= h($reviewValues['comment']) ?></textarea>
                            </div>
                            <button class="action-btn" type="submit"><?= $reviewValues['rating'] !== '' ? 'Update Review' : 'Post Review' ?></button>
                        </form>
                    </section>
                <?php elseif (!$user): ?>
                    <section class="booking-card">
                        <h2 class="sub-heading">Student reviews</h2>
                        <p class="section-copy">Login with a student account to post your own rating and comment for this hostel.</p>
                        <a class="action-btn" href="login.php?redirect=<?= rawurlencode('hostel-detail.php?id=' . (int) $hostel['id'] . '#reviews') ?>">Login to Review</a>
                    </section>
                <?php endif; ?>
                <div class="related-card-list">
                    <?php foreach ($relatedHostels as $related): ?>
                        <a class="related-card" href="hostel-detail.php?id=<?= (int) $related['id'] ?>">
                            <strong><?= h($related['name']) ?></strong>
                            <span><?= h($related['city']) ?>, <?= h($related['area']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </aside>
        </section>
    </main>
<?php render_footer(); ?>

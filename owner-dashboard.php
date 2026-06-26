<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

require_owner();
$user = current_user();
$message = ['type' => 'info', 'text' => 'Add and manage hostel listings from this owner dashboard.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_booking_status'])) {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $status = trim((string) ($_POST['status'] ?? ''));
        $message = update_owner_hostel_booking_status($bookingId, (int) $user['id'], $status);
    } else {
        $name = trim($_POST['name'] ?? '');
        $stateName = trim($_POST['state_name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $facilities = trim($_POST['facilities'] ?? '');
        $contact = trim($_POST['contact_detail'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $availableRooms = (int) ($_POST['available_rooms'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0);
        $imageUpload = $_FILES['room_images'] ?? null;

        if ($name === '' || $stateName === '' || $city === '' || $area === '' || $facilities === '' || $contact === '' || $address === '' || $price <= 0 || $availableRooms < 1) {
            $message = ['type' => 'error', 'text' => 'All hostel fields are required.'];
        } elseif (!is_array($imageUpload)) {
            $message = ['type' => 'error', 'text' => 'Please upload at least one hostel room image.'];
        } else {
            $uploadResult = upload_hostel_images($imageUpload);

            if (!$uploadResult['success']) {
                $message = ['type' => 'error', 'text' => $uploadResult['message']];
            } else {
                $imagePaths = $uploadResult['paths'];
                $stmt = db()->prepare('INSERT INTO hostels (owner_id, name, state_name, city, area, facilities, contact_detail, address, room_image, room_images, available_rooms, approval_status, price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([(int) $user['id'], $name, $stateName, $city, $area, $facilities, $contact, $address, $imagePaths[0], json_encode($imagePaths, JSON_UNESCAPED_SLASHES), $availableRooms, 'pending', $price]);
                $message = ['type' => 'success', 'text' => 'Hostel submitted successfully. It will appear publicly after admin approval.'];
            }
        }
    }
}

$stmt = db()->prepare('SELECT * FROM hostels WHERE owner_id = ? ORDER BY created_at DESC');
$stmt->execute([(int) $user['id']]);
$ownedHostels = $stmt->fetchAll();
$bookingRequests = fetch_owner_hostel_bookings((int) $user['id']);
$pendingListings = count(array_filter($ownedHostels, static fn (array $hostel): bool => (string) ($hostel['approval_status'] ?? '') === 'pending'));
$approvedListings = count(array_filter($ownedHostels, static fn (array $hostel): bool => (string) ($hostel['approval_status'] ?? '') === 'approved'));
$pendingBookings = count(array_filter($bookingRequests, static fn (array $booking): bool => (string) ($booking['status'] ?? '') === 'pending'));

render_header('Owner Dashboard', 'page-owner', 'owner');
?>
    <main id="main-content" class="content">
        <p class="page-message <?= h($message['type']) ?>"><?= h($message['text']) ?></p>
        <section class="dashboard-metric-grid">
            <article class="dashboard-metric-card">
                <span class="dashboard-metric-label">Total Listings</span>
                <strong><?= h((string) count($ownedHostels)) ?></strong>
                <p>Everything you have submitted so far.</p>
            </article>
            <article class="dashboard-metric-card">
                <span class="dashboard-metric-label">Approved</span>
                <strong><?= h((string) $approvedListings) ?></strong>
                <p>Listings already visible to students.</p>
            </article>
            <article class="dashboard-metric-card">
                <span class="dashboard-metric-label">Pending Approval</span>
                <strong><?= h((string) $pendingListings) ?></strong>
                <p>Waiting for admin review.</p>
            </article>
            <article class="dashboard-metric-card">
                <span class="dashboard-metric-label">Pending Bookings</span>
                <strong><?= h((string) $pendingBookings) ?></strong>
                <p>Requests that still need your response.</p>
            </article>
        </section>
        <section class="auth-shell">
            <div class="auth-panel">
                <p class="eyebrow">Owner Workspace</p>
                <h1 class="section-heading">Manage your hostel listings</h1>
                <p class="section-copy">Add new hostels to the public listing page and keep pricing, facilities, and contact details current.</p>
                <div class="auth-points">
                    <div class="auth-point">Owner: <?= h($user['first_name'] . ' ' . $user['last_name']) ?></div>
                    <div class="auth-point">Email: <?= h($user['email']) ?></div>
                    <div class="auth-point">Phone: <?= h($user['phone']) ?></div>
                </div>
            </div>
            <div class="auth-card">
                <form class="auth-form" method="post" enctype="multipart/form-data">
                    <div class="form-row">
                        <label class="form-label" for="name">Hostel Name</label>
                        <input class="form-input" id="name" name="name" type="text" required>
                    </div>
                    <div class="form-row two-col">
                        <div class="form-row">
                            <label class="form-label" for="state_name">State</label>
                            <input class="form-input" id="state_name" name="state_name" type="text" required>
                        </div>
                        <div class="form-row">
                            <label class="form-label" for="city">City</label>
                            <input class="form-input" id="city" name="city" type="text" required>
                        </div>
                    </div>
                    <div class="form-row two-col">
                        <div class="form-row">
                            <label class="form-label" for="area">Area</label>
                            <input class="form-input" id="area" name="area" type="text" required>
                        </div>
                        <div class="form-row">
                            <label class="form-label" for="price">Price per month</label>
                            <input class="form-input" id="price" name="price" type="number" min="1" step="0.01" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="availableRooms">Available Rooms</label>
                        <input class="form-input" id="availableRooms" name="available_rooms" type="number" min="1" step="1" required>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="facilities">Facilities</label>
                        <input class="form-input" id="facilities" name="facilities" type="text" placeholder="Wi-Fi, Meals, Laundry" required>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="contact_detail">Contact Detail</label>
                        <input class="form-input" id="contact_detail" name="contact_detail" type="text" required>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="address">Address</label>
                        <textarea class="form-input" id="address" name="address" rows="4" required></textarea>
                    </div>
                    <div class="form-row">
                        <label class="form-label" for="roomImages">Hostel Room Images</label>
                        <input class="form-input file-input" id="roomImages" name="room_images[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple required>
                        <small class="form-help">Upload up to 8 JPG, PNG, or WebP images. The first image will be used as the cover image.</small>
                        <div class="upload-selection" id="roomImagesSelection" hidden>
                            <div class="upload-selection-header">
                                <strong>Selected images</strong>
                                <span class="upload-selection-count" id="roomImagesCount">0 files</span>
                            </div>
                            <div class="upload-preview-grid" id="roomImagesPreview"></div>
                        </div>
                    </div>
                    <button class="action-btn" type="submit">Add Hostel</button>
                </form>
            </div>
        </section>

        <section class="home-section">
            <div class="section-header-row">
                <div>
                    <h2 class="sub-heading">Your Listings</h2>
                    <p class="section-copy section-copy-tight">Track approval progress, room availability, and listing quality from one place.</p>
                </div>
            </div>
            <div class="hostel-grid">
                <?php if (!$ownedHostels): ?>
                    <div class="empty-state">No hostels added yet. Use the form above to create your first listing.</div>
                <?php endif; ?>
                <?php foreach ($ownedHostels as $hostel): ?>
                    <?php $galleryImages = hostel_image_paths($hostel); ?>
                    <article class="hostel-card">
                        <img class="hostel-image" src="<?= h(hostel_image_url($hostel)) ?>" alt="<?= h($hostel['name']) ?> room">
                        <div class="card-kicker-row">
                            <span class="card-kicker">Listing</span>
                            <span class="status-badge-pill status-badge-<?= h((string) ($hostel['approval_status'] ?? 'pending')) ?>"><?= h(ucfirst((string) ($hostel['approval_status'] ?? 'pending'))) ?></span>
                        </div>
                        <h2><?= h($hostel['name']) ?></h2>
                        <p class="hostel-location"><?= h($hostel['state_name']) ?>, <?= h($hostel['city']) ?>, <?= h($hostel['area']) ?></p>
                        <p class="hostel-contact">Contact: <?= h($hostel['contact_detail']) ?></p>
                        <p class="hostel-contact">Available rooms: <?= h((string) ((int) ($hostel['available_rooms'] ?? 0))) ?></p>
                        <p class="hostel-price">Price: Rs. <?= number_format((float) $hostel['price']) ?> / month</p>
                        <p class="hostel-contact">Photos: <?= h((string) count($galleryImages)) ?></p>
                        <div class="hostel-facilities">
                            <?php foreach (array_map('trim', explode(',', $hostel['facilities'])) as $facility): ?>
                                <span class="facility-tag"><?= h($facility) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="card-actions">
                            <a class="action-btn" href="hostel-detail.php?id=<?= (int) $hostel['id'] ?>">View Listing</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="home-section">
            <div class="section-header-row">
                <div>
                    <h2 class="sub-heading">Student Booking Requests</h2>
                    <p class="section-copy section-copy-tight">Review every request quickly and respond before room availability changes.</p>
                </div>
            </div>
            <div class="hostel-grid">
                <?php if (!$bookingRequests): ?>
                    <div class="empty-state">No student booking requests yet. When a student books one of your hostels, it will appear here.</div>
                <?php endif; ?>
                <?php foreach ($bookingRequests as $booking): ?>
                    <article class="hostel-card">
                        <div class="card-kicker-row">
                            <span class="card-kicker">Booking</span>
                            <span class="status-badge-pill status-badge-<?= h((string) ($booking['status'] ?? 'pending')) ?>"><?= h(ucfirst((string) ($booking['status'] ?? 'pending'))) ?></span>
                        </div>
                        <h3><?= h($booking['hostel_name']) ?></h3>
                        <p class="hostel-location"><?= h($booking['city']) ?>, <?= h($booking['area']) ?></p>
                        <p class="hostel-contact">Student: <?= h(trim((string) $booking['first_name'] . ' ' . (string) $booking['last_name'])) ?></p>
                        <p class="hostel-contact">Name submitted: <?= h($booking['full_name']) ?></p>
                        <p class="hostel-contact">Email: <?= h($booking['email']) ?></p>
                        <p class="hostel-contact">Phone: <?= h($booking['phone']) ?></p>
                        <p class="hostel-contact">Rooms requested: <?= h((string) ((int) ($booking['rooms_requested'] ?? 1))) ?></p>
                        <p class="hostel-contact">Move-in date: <?= h(date('d M Y', strtotime((string) $booking['move_in_date']))) ?></p>
                        <p class="hostel-contact">Message: <?= h($booking['note'] !== null && trim((string) $booking['note']) !== '' ? (string) $booking['note'] : 'No message added.') ?></p>
                        <p class="hostel-contact">Rooms left: <?= h((string) ((int) ($booking['available_rooms'] ?? 0))) ?></p>
                        <div class="card-actions">
                            <?php if ((string) $booking['status'] === 'pending'): ?>
                                <form method="post">
                                    <input type="hidden" name="update_booking_status" value="1">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <input type="hidden" name="status" value="confirmed">
                                    <button class="action-btn" type="submit">Confirm Booking</button>
                                </form>
                                <form method="post">
                                    <input type="hidden" name="update_booking_status" value="1">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <input type="hidden" name="status" value="cancelled">
                                    <button class="action-btn secondary" type="submit">Cancel Request</button>
                                </form>
                                <?php if ((int) ($booking['available_rooms'] ?? 0) < 1): ?>
                                <span class="status-pill status-pill-muted">No rooms left to confirm</span>
                                <?php endif; ?>
                            <?php elseif ((string) $booking['status'] === 'confirmed'): ?>
                                <form method="post">
                                    <input type="hidden" name="update_booking_status" value="1">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <input type="hidden" name="status" value="completed">
                                    <button class="action-btn" type="submit">Student Left</button>
                                </form>
                                <a class="action-btn secondary" href="hostel-detail.php?id=<?= (int) $booking['hostel_id'] ?>">Open Hostel</a>
                            <?php else: ?>
                                <a class="action-btn secondary" href="hostel-detail.php?id=<?= (int) $booking['hostel_id'] ?>">Open Hostel</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
<?php render_footer(); ?>

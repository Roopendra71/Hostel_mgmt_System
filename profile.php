<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

require_login();
$user = current_user();
$bookings = $user['role'] === 'student' ? fetch_user_hostel_bookings((int) $user['id']) : [];

render_header('Profile', 'page-profile');
?>
    <main id="main-content" class="content">
        <section class="profile-summary">
            <div class="profile-card">
                <h2><?= h($user['first_name'] . ' ' . $user['last_name']) ?></h2>
                <p class="section-copy">Your role-based account information is shown below.</p>
                <div class="detail-meta">
                    <div class="detail-meta-row"><div class="detail-label">Role</div><div class="detail-value"><?= h($user['role']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Gender</div><div class="detail-value"><?= h($user['gender'] ?? 'Not set') ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Email</div><div class="detail-value"><?= h($user['email']) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Phone</div><div class="detail-value"><?= h($user['phone']) ?></div></div>
                </div>
                <div class="card-actions">
                    <a class="action-btn" href="<?=
                        $user['role'] === 'owner'
                            ? 'owner-dashboard.php'
                            : ($user['role'] === 'admin' ? 'admin-dashboard.php' : 'hostel.php')
                    ?>"><?= $user['role'] === 'owner' ? 'Open Owner Panel' : ($user['role'] === 'admin' ? 'Open Admin Panel' : 'Browse Hostels') ?></a>
                    <a class="action-btn secondary" href="logout.php">Logout</a>
                </div>
            </div>
        </section>
        <?php if ($user['role'] === 'student'): ?>
            <section class="home-section">
                <div class="section-header-row">
                    <h2 class="sub-heading">Your Hostel Bookings</h2>
                </div>
                <div class="hostel-grid">
                    <?php if (!$bookings): ?>
                        <div class="empty-state">No booking requests yet. Open a hostel detail page and use the Book Now option to submit one.</div>
                    <?php endif; ?>
                    <?php foreach ($bookings as $booking): ?>
                        <article class="hostel-card">
                            <h3><?= h($booking['hostel_name']) ?></h3>
                            <p class="hostel-location"><?= h($booking['city']) ?>, <?= h($booking['area']) ?></p>
                            <p class="hostel-contact">Rooms requested: <?= h((string) ((int) ($booking['rooms_requested'] ?? 1))) ?></p>
                            <p class="hostel-contact">Move-in date: <?= h(date('d M Y', strtotime((string) $booking['move_in_date']))) ?></p>
                            <p class="hostel-contact">Contact: <?= h($booking['contact_detail']) ?></p>
                            <p class="hostel-contact">Rooms left: <?= h((string) ((int) ($booking['available_rooms'] ?? 0))) ?></p>
                            <p class="hostel-price">Status: <?= h(ucfirst((string) $booking['status'])) ?></p>
                            <?php if (trim((string) $booking['note']) !== ''): ?>
                                <p><?= h($booking['note']) ?></p>
                            <?php endif; ?>
                            <div class="card-actions">
                                <a class="action-btn" href="hostel-detail.php?id=<?= (int) $booking['hostel_id'] ?>">View Hostel</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
<?php render_footer(); ?>

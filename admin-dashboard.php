<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_hostel_approval'])) {
    $hostelId = (int) ($_POST['hostel_id'] ?? 0);
    $status = trim((string) ($_POST['approval_status'] ?? ''));
    $_SESSION['admin_dashboard_message'] = update_hostel_approval_status($hostelId, $status);
    redirect('admin-dashboard.php');
}

$user = current_user();
$message = $_SESSION['admin_dashboard_message'] ?? ['type' => 'info', 'text' => 'Review users, hostels, and bookings across the platform.'];
unset($_SESSION['admin_dashboard_message']);
$users = fetch_all_users();
$hostels = fetch_all_hostels_for_admin();
$bookings = fetch_all_hostel_bookings_for_admin();

$students = array_values(array_filter($users, static fn (array $record): bool => (string) ($record['role'] ?? '') === 'student'));
$owners = array_values(array_filter($users, static fn (array $record): bool => (string) ($record['role'] ?? '') === 'owner'));
$admins = array_values(array_filter($users, static fn (array $record): bool => (string) ($record['role'] ?? '') === 'admin'));
$pendingHostels = count(array_filter($hostels, static fn (array $hostel): bool => (string) ($hostel['approval_status'] ?? '') === 'pending'));
$pendingBookings = count(array_filter($bookings, static fn (array $booking): bool => (string) ($booking['status'] ?? '') === 'pending'));

render_header('Admin Dashboard', 'page-admin', 'admin');
?>
    <main id="main-content" class="content">
        <p class="page-message <?= h($message['type']) ?>"><?= h($message['text']) ?></p>
        <section class="dashboard-metric-grid">
            <article class="dashboard-metric-card admin-tone">
                <span class="dashboard-metric-label">Admins</span>
                <strong><?= h((string) count($admins)) ?></strong>
                <p>Accounts with full platform control.</p>
            </article>
            <article class="dashboard-metric-card admin-tone">
                <span class="dashboard-metric-label">Owners</span>
                <strong><?= h((string) count($owners)) ?></strong>
                <p>People managing listings and bookings.</p>
            </article>
            <article class="dashboard-metric-card admin-tone">
                <span class="dashboard-metric-label">Pending Hostels</span>
                <strong><?= h((string) $pendingHostels) ?></strong>
                <p>Listings waiting for your approval.</p>
            </article>
            <article class="dashboard-metric-card admin-tone">
                <span class="dashboard-metric-label">Pending Bookings</span>
                <strong><?= h((string) $pendingBookings) ?></strong>
                <p>Student requests still in progress.</p>
            </article>
        </section>
        <section class="auth-shell">
            <div class="auth-panel">
                <p class="eyebrow">Admin Workspace</p>
                <h1 class="section-heading">Monitor platform activity</h1>
                <p class="section-copy">Review account information for admins, owners, and students, then inspect hostel listings and booking requests from one dashboard.</p>
                <div class="auth-points">
                    <div class="auth-point">Admin: <?= h($user['first_name'] . ' ' . $user['last_name']) ?></div>
                    <div class="auth-point">Email: <?= h($user['email']) ?></div>
                    <div class="auth-point">Total users: <?= h((string) count($users)) ?></div>
                    <div class="auth-point">Total hostels: <?= h((string) count($hostels)) ?></div>
                    <div class="auth-point">Total bookings: <?= h((string) count($bookings)) ?></div>
                </div>
            </div>
            <div class="auth-card">
                <div class="detail-meta">
                    <div class="detail-meta-row"><div class="detail-label">Admins</div><div class="detail-value"><?= h((string) count($admins)) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Owners</div><div class="detail-value"><?= h((string) count($owners)) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Students</div><div class="detail-value"><?= h((string) count($students)) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Pending hostels</div><div class="detail-value"><?= h((string) $pendingHostels) ?></div></div>
                    <div class="detail-meta-row"><div class="detail-label">Pending bookings</div><div class="detail-value"><?= h((string) $pendingBookings) ?></div></div>
                </div>
            </div>
        </section>

        <section class="home-section">
            <div class="section-header-row">
                <div>
                    <h2 class="sub-heading">All Users</h2>
                    <p class="section-copy section-copy-tight">A quick operating view across admins, owners, and students.</p>
                </div>
            </div>
            <div class="hostel-grid">
                <?php if (!$users): ?>
                    <div class="empty-state">No users found in the system.</div>
                <?php endif; ?>
                <?php foreach ($users as $record): ?>
                    <article class="hostel-card">
                        <div class="card-kicker-row">
                            <span class="card-kicker">User</span>
                            <span class="status-badge-pill status-badge-<?= h((string) ($record['role'] ?? 'student')) ?>"><?= h(ucfirst((string) ($record['role'] ?? 'student'))) ?></span>
                        </div>
                        <h3><?= h(trim((string) $record['first_name'] . ' ' . (string) $record['last_name'])) ?></h3>
                        <p class="hostel-contact">Email: <?= h($record['email']) ?></p>
                        <p class="hostel-contact">Phone: <?= h($record['phone']) ?></p>
                        <p class="hostel-contact">Gender: <?= h($record['gender'] ?? 'Not set') ?></p>
                        <p class="hostel-contact">Verified: <?= !empty($record['email_verified_at']) ? 'Yes' : 'No' ?></p>
                        <p class="hostel-contact">Joined: <?= h(date('d M Y', strtotime((string) $record['created_at']))) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="home-section">
            <div class="section-header-row">
                <div>
                    <h2 class="sub-heading">All Hostels</h2>
                    <p class="section-copy section-copy-tight">Approve pending listings and keep the public catalog curated.</p>
                </div>
            </div>
            <div class="hostel-grid">
                <?php if (!$hostels): ?>
                    <div class="empty-state">No hostel listings found.</div>
                <?php endif; ?>
                <?php foreach ($hostels as $hostel): ?>
                    <article class="hostel-card">
                        <img class="hostel-image" src="<?= h(hostel_image_url($hostel)) ?>" alt="<?= h($hostel['name']) ?> room">
                        <div class="card-kicker-row">
                            <span class="card-kicker">Hostel</span>
                            <span class="status-badge-pill status-badge-<?= h((string) ($hostel['approval_status'] ?? 'pending')) ?>"><?= h(ucfirst((string) ($hostel['approval_status'] ?? 'pending'))) ?></span>
                        </div>
                        <h3><?= h($hostel['name']) ?></h3>
                        <p class="hostel-location"><?= h($hostel['state_name']) ?>, <?= h($hostel['city']) ?>, <?= h($hostel['area']) ?></p>
                        <p class="hostel-contact">Owner: <?= h(trim((string) ($hostel['owner_first_name'] ?? '') . ' ' . (string) ($hostel['owner_last_name'] ?? '')) !== '' ? trim((string) ($hostel['owner_first_name'] ?? '') . ' ' . (string) ($hostel['owner_last_name'] ?? '')) : 'System listing') ?></p>
                        <p class="hostel-contact">Owner email: <?= h($hostel['owner_email'] ?? 'Not assigned') ?></p>
                        <p class="hostel-contact">Available rooms: <?= h((string) ((int) ($hostel['available_rooms'] ?? 0))) ?></p>
                        <p class="hostel-price">Price: Rs. <?= number_format((float) $hostel['price']) ?> / month</p>
                        <div class="card-actions">
                            <?php if ((string) ($hostel['approval_status'] ?? '') !== 'approved'): ?>
                                <form method="post">
                                    <input type="hidden" name="update_hostel_approval" value="1">
                                    <input type="hidden" name="hostel_id" value="<?= (int) $hostel['id'] ?>">
                                    <input type="hidden" name="approval_status" value="approved">
                                    <button class="action-btn" type="submit">Approve Hostel</button>
                                </form>
                            <?php endif; ?>
                            <?php if ((string) ($hostel['approval_status'] ?? '') !== 'rejected'): ?>
                                <form method="post">
                                    <input type="hidden" name="update_hostel_approval" value="1">
                                    <input type="hidden" name="hostel_id" value="<?= (int) $hostel['id'] ?>">
                                    <input type="hidden" name="approval_status" value="rejected">
                                    <button class="action-btn secondary" type="submit">Reject Hostel</button>
                                </form>
                            <?php endif; ?>
                            <a class="action-btn secondary" href="hostel-detail.php?id=<?= (int) $hostel['id'] ?>">Open Hostel</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="home-section">
            <div class="section-header-row">
                <div>
                    <h2 class="sub-heading">All Booking Requests</h2>
                    <p class="section-copy section-copy-tight">See booking pressure across the platform without opening each owner panel.</p>
                </div>
            </div>
            <div class="hostel-grid">
                <?php if (!$bookings): ?>
                    <div class="empty-state">No booking requests found.</div>
                <?php endif; ?>
                <?php foreach ($bookings as $booking): ?>
                    <article class="hostel-card">
                        <div class="card-kicker-row">
                            <span class="card-kicker">Booking</span>
                            <span class="status-badge-pill status-badge-<?= h((string) ($booking['status'] ?? 'pending')) ?>"><?= h(ucfirst((string) ($booking['status'] ?? 'pending'))) ?></span>
                        </div>
                        <h3><?= h($booking['hostel_name']) ?></h3>
                        <p class="hostel-location"><?= h($booking['city']) ?>, <?= h($booking['area']) ?></p>
                        <p class="hostel-contact">Student: <?= h(trim((string) $booking['first_name'] . ' ' . (string) $booking['last_name'])) ?></p>
                        <p class="hostel-contact">Student email: <?= h($booking['user_email']) ?></p>
                        <p class="hostel-contact">Requested rooms: <?= h((string) ((int) ($booking['rooms_requested'] ?? 1))) ?></p>
                        <p class="hostel-contact">Move-in date: <?= h(date('d M Y', strtotime((string) $booking['move_in_date']))) ?></p>
                        <p class="hostel-contact">Submitted phone: <?= h($booking['phone']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
<?php render_footer(); ?>

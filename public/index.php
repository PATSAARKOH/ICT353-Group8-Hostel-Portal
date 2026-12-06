<?php
/**
 * Landing & Room Discovery Page
 * Displays approved hostels and rooms with live client-side search & filters.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

$pdo = get_db_connection();
$user = current_user();

// Fetch all rooms belonging to approved hostels
$stmt = $pdo->query(
    'SELECT
        r.room_id,
        r.room_number,
        r.room_type,
        r.price_per_semester,
        r.total_beds,
        r.available_beds,
        h.hostel_id,
        h.name AS hostel_name,
        h.location,
        h.distance_km,
        h.gender_policy,
        u.full_name AS manager_name,
        u.phone AS manager_phone
     FROM rooms r
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     INNER JOIN users u ON h.manager_id = u.user_id
     WHERE h.is_approved = 1
     ORDER BY h.distance_km ASC, r.price_per_semester ASC, r.room_number ASC'
);
$rooms = $stmt->fetchAll();

// Summary metrics for hero display
$hostelCountStmt = $pdo->query('SELECT COUNT(*) FROM hostels WHERE is_approved = 1');
$approvedHostelCount = (int) $hostelCountStmt->fetchColumn();
$totalAvailableBeds = array_sum(array_map(static fn(array $r): int => (int) $r['available_beds'], $rooms));

$pageTitle = 'HostelHub | Browse Campus Hostels & Rooms';
$activeNav = 'home';

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-banner">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="hero-badge">Verified Campus Accommodation</span>
            <h1>Find, Book &amp; Maintain Your Campus Hostel Room</h1>
            <p>
                Compare approved hostels around campus by semester fee, occupancy type,
                gender policy, and walking distance. Reserve your bed instantly with Paystack
                and log maintenance requests from one portal.
            </p>
            <div class="hero-actions">
                <a href="#room-catalog" class="btn btn-teal">Explore Available Rooms</a>
                <?php if ($user === null): ?>
                    <a href="<?= e(app_url('public/register.php')) ?>" class="btn btn-outline-light">Create Student Account</a>
                <?php else: ?>
                    <a href="<?= e(app_url(dashboard_path_for_role($user['role']))) ?>" class="btn btn-outline-light">Go to My Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-stats">
            <div class="stat-tile">
                <span class="stat-value"><?= $approvedHostelCount ?></span>
                <span class="stat-label">Approved Hostels</span>
            </div>
            <div class="stat-tile">
                <span class="stat-value"><?= count($rooms) ?></span>
                <span class="stat-label">Listed Rooms</span>
            </div>
            <div class="stat-tile">
                <span class="stat-value"><?= $totalAvailableBeds ?></span>
                <span class="stat-label">Beds Available</span>
            </div>
        </div>
    </div>
</section>

<section class="container section-block" id="room-catalog">
    <div class="section-header">
        <div>
            <h2>Available Hostel Rooms</h2>
            <p class="section-subtitle">Filter live by semester budget, room capacity, gender policy, and distance from campus.</p>
        </div>
        <div class="results-counter">
            Showing <strong id="visibleCount"><?= count($rooms) ?></strong> of <?= count($rooms) ?> rooms
        </div>
    </div>

    <div class="filter-card" aria-label="Room search and filters">
        <div class="filter-grid">
            <div class="form-group">
                <label for="filterSearch">Search Hostel or Room</label>
                <input type="text" id="filterSearch" placeholder="e.g. Opoku Ware, Tanoso, A-101">
            </div>

            <div class="form-group">
                <label for="filterMaxPrice">Max Price (GHS / Semester)</label>
                <input type="number" id="filterMaxPrice" min="0" step="50" placeholder="e.g. 3000">
            </div>

            <div class="form-group">
                <label for="filterRoomType">Room Type</label>
                <select id="filterRoomType">
                    <option value="">All Types</option>
                    <option value="1-in-1">1-in-1 (Single)</option>
                    <option value="2-in-1">2-in-1 (Double)</option>
                    <option value="3-in-1">3-in-1 (Triple)</option>
                    <option value="4-in-1">4-in-1 (Quad)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filterGender">Gender Policy</label>
                <select id="filterGender">
                    <option value="">All Policies</option>
                    <option value="Male">Male Only</option>
                    <option value="Female">Female Only</option>
                    <option value="Mixed">Mixed</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filterMaxDistance">Max Distance (km)</label>
                <input type="number" id="filterMaxDistance" min="0" step="0.1" placeholder="e.g. 1.5">
            </div>

            <div class="form-group filter-reset-wrap">
                <button type="button" id="resetFiltersBtn" class="btn btn-secondary btn-block">Reset Filters</button>
            </div>
        </div>
    </div>

    <?php if (empty($rooms)): ?>
        <div class="empty-state">
            <h3>No approved hostel rooms are listed yet.</h3>
            <p>Check back soon or sign in as a manager/admin to publish approved hostels.</p>
        </div>
    <?php else: ?>
        <div class="room-grid" id="roomGrid">
            <?php foreach ($rooms as $room): ?>
                <?php
                    $availableBeds = (int) $room['available_beds'];
                    $totalBeds = (int) $room['total_beds'];
                    $isAvailable = $availableBeds > 0;
                    $genderClass = strtolower((string) $room['gender_policy']);
                ?>
                <article class="room-card"
                         data-search="<?= e(strtolower($room['hostel_name'] . ' ' . $room['location'] . ' ' . $room['room_number'])) ?>"
                         data-price="<?= e((string) $room['price_per_semester']) ?>"
                         data-type="<?= e($room['room_type']) ?>"
                         data-gender="<?= e($room['gender_policy']) ?>"
                         data-distance="<?= e((string) $room['distance_km']) ?>">
                    <div class="room-card-header">
                        <span class="badge badge-gender-<?= e($genderClass) ?>">
                            <?= e($room['gender_policy']) ?>
                        </span>
                        <span class="badge <?= $isAvailable ? 'badge-success' : 'badge-danger' ?>">
                            <?= $isAvailable ? $availableBeds . ' of ' . $totalBeds . ' beds left' : 'Fully Booked' ?>
                        </span>
                    </div>

                    <div class="room-card-body">
                        <h3 class="room-hostel-name"><?= e($room['hostel_name']) ?></h3>
                        <p class="room-location"><?= e($room['location']) ?> &bull; <strong><?= number_format((float) $room['distance_km'], 2) ?> km</strong> from campus</p>

                        <div class="room-meta-row">
                            <span class="meta-pill">Room <?= e($room['room_number']) ?></span>
                            <span class="meta-pill"><?= e($room['room_type']) ?></span>
                        </div>

                        <div class="room-price-block">
                            <span class="price-amount">GHS <?= number_format((float) $room['price_per_semester'], 2) ?></span>
                            <span class="price-period">per semester</span>
                        </div>
                    </div>

                    <div class="room-card-footer">
                        <div class="manager-contact">
                            Manager: <?= e($room['manager_name']) ?> (<?= e($room['manager_phone']) ?>)
                        </div>

                        <?php if (!$isAvailable): ?>
                            <button type="button" class="btn btn-disabled btn-block" disabled>Room Full</button>
                        <?php elseif ($user === null): ?>
                            <a href="<?= e(app_url('public/login.php')) ?>" class="btn btn-primary btn-block">
                                Login to Book Room
                            </a>
                        <?php elseif ($user['role'] === 'student'): ?>
                            <form action="<?= e(app_url('actions/book_room.php')) ?>"
                                  method="POST"
                                  class="confirm-booking-form"
                                  data-confirm="Reserve a bed in <?= e($room['hostel_name']) ?> (Room <?= e($room['room_number']) ?>) for GHS <?= number_format((float) $room['price_per_semester'], 2) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="room_id" value="<?= (int) $room['room_id'] ?>">
                                <button type="submit" class="btn btn-teal btn-block">Book Room</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn btn-disabled btn-block" disabled title="Only student accounts can book rooms">
                                Student Booking Only
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div id="noFilterMatches" class="empty-state hidden">
            <h3>No rooms match your current filters</h3>
            <p>Try increasing your max price/distance or clearing one of the filters.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

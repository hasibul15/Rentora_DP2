<?php
require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$where = ["p.status = 'approved'"];
$values = [];
if ($location = trim($_GET['location'] ?? '')) {
    $where[] = '(p.address LIKE ? OR p.city LIKE ?)';
    $values[] = "%$location%";
    $values[] = "%$location%";
}
if ($type = $_GET['type'] ?? '') {
    $where[] = 'p.listing_type = ?';
    $values[] = $type;
}
if ($min = filter_input(INPUT_GET, 'min_rent', FILTER_VALIDATE_INT)) {
    $where[] = 'p.monthly_rent >= ?';
    $values[] = $min;
}
if ($max = filter_input(INPUT_GET, 'max_rent', FILTER_VALIDATE_INT)) {
    $where[] = 'p.monthly_rent <= ?';
    $values[] = $max;
}
$query = db()->prepare('SELECT p.*, u.full_name owner_name FROM properties p JOIN users u ON u.id = p.owner_id WHERE '.implode(' AND ', $where).' ORDER BY p.created_at DESC');
$query->execute($values);
$properties = $query->fetchAll();
$pageTitle = 'Find a Home';
include BASE_PATH.'/views/partials/header.php';
?>
<main class="property-page"><span class="eyebrow">Verified rentals</span><h1>Find a home you can trust</h1><div class="browse-layout"><form class="filter-panel" method="get"><div class="filter-title"><strong>Filters</strong><a href="/properties.php">Clear</a></div><label>Location<input class="form-control" name="location" value="<?php echo e($_GET['location'] ?? ''); ?>" placeholder="Search area"></label><label>Property type<select class="form-select" name="type"><option value="">All types</option><?php foreach (['family', 'bachelor', 'office', 'hostel'] as $item) { ?><option value="<?php echo $item; ?>" <?php echo ($_GET['type'] ?? '') === $item ? 'selected' : ''; ?>><?php echo ucfirst($item); ?></option><?php } ?></select></label><label>Minimum rent<input class="form-control" type="number" name="min_rent" value="<?php echo e($_GET['min_rent'] ?? ''); ?>"></label><label>Maximum rent<input class="form-control" type="number" name="max_rent" value="<?php echo e($_GET['max_rent'] ?? ''); ?>"></label><button class="btn btn-primary">Apply filters</button></form><section><p class="muted"><b><?php echo count($properties); ?></b> verified properties found</p><div class="cards property-cards"><?php foreach ($properties as $p) { ?><a class="card" href="/property.php?id=<?php echo (int) $p['id']; ?>"><div class="card-image" style="background-image:url('<?php echo e(property_image($p)); ?>')"><span class="badge">✓ Verified</span></div><div class="card-body"><div class="card-row"><div><h3><?php echo e($p['title']); ?></h3><span class="muted">⌖ <?php echo e($p['address']); ?></span></div><span class="price"><?php echo money($p['monthly_rent']); ?></span></div><div class="meta"><span><?php echo e($p['bedrooms']); ?> Bed</span><span><?php echo e($p['bathrooms']); ?> Bath</span><span><?php echo e($p['area_sqft']); ?> sqft</span></div></div></a><?php } if (!$properties) { ?><p class="muted">No properties match these filters.</p><?php } ?></div></section></div></main>
<?php include BASE_PATH.'/views/partials/footer.php'; ?>

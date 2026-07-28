<?php
require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$owner = require_login('owner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $required = ['title', 'listing_type', 'monthly_rent', 'bedrooms', 'bathrooms', 'area_sqft', 'address', 'description'];
        foreach ($required as $field) {
            if (trim((string) ($_POST[$field] ?? '')) === '') {
                throw new RuntimeException('Complete all property details.');
            }
        }

        $imageCount = count(array_filter($_FILES['photos']['name'] ?? []));
        if ($imageCount < 4) {
            throw new RuntimeException('Please upload at least 4 property photos.');
        }
        if (empty($_FILES['walkthrough_video']['tmp_name'])) {
            throw new RuntimeException('Please upload 1 property walkthrough video.');
        }

        db()->beginTransaction();
        $statement = db()->prepare('INSERT INTO properties(owner_id,title,listing_type,monthly_rent,bedrooms,bathrooms,area_sqft,address,city,description,status) VALUES(?,?,?,?,?,?,?,?,?, ?,"pending")');
        $statement->execute([$owner['id'], trim($_POST['title']), $_POST['listing_type'], $_POST['monthly_rent'], $_POST['bedrooms'], $_POST['bathrooms'], $_POST['area_sqft'], trim($_POST['address']), trim($_POST['city'] ?: 'Dhaka'), trim($_POST['description'])]);
        $propertyId = (int) db()->lastInsertId();

        $imageInsert = db()->prepare('INSERT INTO property_images(property_id,image_path,sort_order) VALUES(?,?,?)');
        $coverImage = null;
        foreach ($_FILES['photos']['name'] as $index => $name) {
            if ($_FILES['photos']['error'][$index] !== UPLOAD_ERR_OK) {
                continue;
            }
            $_FILES['single_photo'] = ['name' => $name, 'type' => $_FILES['photos']['type'][$index], 'tmp_name' => $_FILES['photos']['tmp_name'][$index], 'error' => $_FILES['photos']['error'][$index], 'size' => $_FILES['photos']['size'][$index]];
            $path = upload_image('single_photo', 'properties/images');
            $coverImage ??= $path;
            $imageInsert->execute([$propertyId, $path, $index]);
        }
        if ($coverImage === null) {
            throw new RuntimeException('Property photos could not be uploaded.');
        }
        db()->prepare('UPDATE properties SET cover_image=? WHERE id=?')->execute([$coverImage, $propertyId]);
        $videoPath = upload_property_video('walkthrough_video');
        db()->prepare('INSERT INTO property_videos(property_id,video_path) VALUES(?,?)')->execute([$propertyId, $videoPath]);
        db()->commit();
        audit('property_submitted', $owner['id'], ['property_id' => $propertyId]);
        flash('success', 'Property submitted with 4+ photos and a walkthrough video for admin approval.');
        redirect('/owner/dashboard.php');
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        flash('error', $exception->getMessage());
    }
}

$pageTitle = 'Add property';
include BASE_PATH.'/views/partials/header.php';
?>
<main class="property-page" style="max-width:800px"><a class="muted" href="/owner/dashboard.php">← Back to dashboard</a><h1>Add a new property</h1><p class="muted">Admin approval requires at least 4 photos and 1 walkthrough video.</p><form class="panel" method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?><div class="form-group"><label>Listing title</label><input class="form-control" name="title" placeholder="Modern Studio in Gulshan" required></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:14px"><div class="form-group"><label>Rental type</label><select class="form-select" name="listing_type"><option value="family">Family</option><option value="bachelor">Bachelor</option><option value="office">Office</option><option value="hostel">Hostel</option></select></div><div class="form-group"><label>Monthly rent (৳)</label><input class="form-control" type="number" min="1" name="monthly_rent" required></div><div class="form-group"><label>Bedrooms</label><input class="form-control" type="number" min="0" name="bedrooms" required></div><div class="form-group"><label>Bathrooms</label><input class="form-control" type="number" min="0" name="bathrooms" required></div><div class="form-group"><label>Area (sqft)</label><input class="form-control" type="number" min="1" name="area_sqft" required></div><div class="form-group"><label>City</label><input class="form-control" name="city" value="Dhaka"></div></div><div class="form-group"><label>Full address</label><input class="form-control" name="address" required></div><div class="form-group"><label>Property photos <small>(minimum 4 required)</small></label><input class="form-control" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></div><div class="form-group"><label>Walkthrough video <small>(1 required; MP4, WebM, or MOV; max 80 MB)</small></label><input class="form-control" type="file" name="walkthrough_video" accept="video/mp4,video/webm,video/quicktime" required></div><div class="form-group"><label>Description</label><textarea class="form-control" name="description" rows="5" required></textarea></div><div class="form-actions"><button class="btn btn-primary">Submit for approval</button></div></form></main>
<?php include BASE_PATH.'/views/partials/footer.php'; ?>

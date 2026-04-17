<?php
$adminTitle = 'Edit Car';
require_once 'includes/header.php';
$db = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: cars.php'); exit; }

$carStmt = $db->prepare("SELECT * FROM cars WHERE id=?");
$carStmt->execute([$id]);
$car = $carStmt->fetch();
if (!$car) { setFlash('Car not found.','error'); header('Location: cars.php'); exit; }

$images = getCarImages($id, $db);
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId   = (int)($_POST['category_id'] ?? 0);
    $name         = clean($_POST['name']         ?? '');
    $brand        = clean($_POST['brand']        ?? '');
    $model        = clean($_POST['model']        ?? '');
    $year         = (int)($_POST['year']         ?? date('Y'));
    $pricePerDay  = (float)($_POST['price_per_day'] ?? 0);
    $fuelType     = clean($_POST['fuel_type']    ?? 'Petrol');
    $transmission = clean($_POST['transmission'] ?? 'Manual');
    $seats        = (int)($_POST['seats']        ?? 5);
    $color        = clean($_POST['color']        ?? '');
    $mileage      = clean($_POST['mileage']      ?? '');
    $description  = clean($_POST['description']  ?? '');
    $features     = clean($_POST['features']     ?? '');
    $status       = clean($_POST['status']       ?? 'available');

    if (!$name)        $errors[] = 'Car name is required.';
    if (!$brand)       $errors[] = 'Brand is required.';
    if (!$pricePerDay) $errors[] = 'Price per day is required.';

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE cars SET category_id=?,name=?,brand=?,model=?,year=?,price_per_day=?,fuel_type=?,transmission=?,seats=?,color=?,mileage=?,description=?,features=?,status=? WHERE id=?");
        $stmt->execute([$categoryId?$categoryId:null,$name,$brand,$model,$year,$pricePerDay,$fuelType,$transmission,$seats,$color,$mileage,$description,$features,$status,$id]);

        // Delete removed images
        if (!empty($_POST['delete_images'])) {
            foreach ((array)$_POST['delete_images'] as $imgId) {
                $imgRow = $db->prepare("SELECT image_path FROM car_images WHERE id=? AND car_id=?");
                $imgRow->execute([(int)$imgId, $id]);
                $imgRow = $imgRow->fetch();
                if ($imgRow) {
                    $path = dirname(__DIR__) . '/' . $imgRow['image_path'];
                    if (file_exists($path)) unlink($path);
                    $db->prepare("DELETE FROM car_images WHERE id=?")->execute([(int)$imgId]);
                }
            }
        }

        // Upload new images
        if (!empty($_FILES['new_images']['name'][0])) {
            $hasImages = $db->prepare("SELECT COUNT(*) FROM car_images WHERE car_id=?");
            $hasImages->execute([$id]);
            $hasImages = $hasImages->fetchColumn();

            foreach ($_FILES['new_images']['tmp_name'] as $i => $tmpName) {
                if ($_FILES['new_images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $file = [
                    'name'     => $_FILES['new_images']['name'][$i],
                    'type'     => $_FILES['new_images']['type'][$i],
                    'tmp_name' => $tmpName,
                    'error'    => $_FILES['new_images']['error'][$i],
                    'size'     => $_FILES['new_images']['size'][$i],
                ];
                $result = uploadCarImage($file, 'car' . $id);
                if ($result['success']) {
                    $isPrimary = ($hasImages == 0 && $i == 0) ? 1 : 0;
                    $db->prepare("INSERT INTO car_images (car_id,image_path,is_primary) VALUES (?,?,?)")
                       ->execute([$id, $result['path'], $isPrimary]);
                    $hasImages++;
                }
            }
        }

        setFlash('Car updated successfully!', 'success');
        header('Location: cars.php'); exit;
    }
    // Re-populate
    $car = array_merge($car, compact('name','brand','model','year','pricePerDay','fuelType','transmission','seats','color','mileage','description','features','status'));
    $car['price_per_day'] = $pricePerDay;
    $car['category_id'] = $categoryId;
}
$currentYear = date('Y');
?>

<div class="admin-breadcrumb">
  <a href="dashboard.php">Dashboard</a><span class="sep">/</span>
  <a href="cars.php">Cars</a><span class="sep">/</span>
  <span>Edit Car</span>
</div>

<div class="admin-page-header">
  <div>
    <h4><i class="fas fa-pen text-accent me-2"></i>Edit Car</h4>
    <p>Editing: <strong><?= clean($car['name']) ?></strong></p>
  </div>
  <div class="ms-auto">
    <a href="cars.php" class="btn-admin btn-outline"><i class="fas fa-arrow-left"></i>Back</a>
    <a href="<?= SITE_URL ?>/car-detail.php?id=<?= $id ?>" target="_blank" class="btn-admin btn-outline"><i class="fas fa-eye"></i>Preview</a>
  </div>
</div>

<?php if(!empty($errors)): ?>
<div style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:12px;padding:16px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:#EF4444;font-size:0.88rem;"><i class="fas fa-exclamation-circle me-2"></i><?= $e ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Car Full Name *</label>
            <input type="text" name="name" class="form-control" required value="<?= clean($car['name']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Brand *</label>
            <input type="text" name="brand" class="form-control" required value="<?= clean($car['brand']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Model</label>
            <input type="text" name="model" class="form-control" value="<?= clean($car['model']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Year</label>
            <select name="year" class="form-select">
              <?php for($y=$currentYear;$y>=$currentYear-10;$y--): ?>
              <option value="<?= $y ?>" <?= $car['year']==$y?'selected':'' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
              <option value="">No Category</option>
              <?php foreach($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= $car['category_id']==$cat['id']?'selected':'' ?>><?= clean($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Color</label>
            <input type="text" name="color" class="form-control" value="<?= clean($car['color'] ?? '') ?>">
          </div>
        </div>
      </div>

      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-cog me-2"></i>Specifications</h6>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Fuel Type</label>
            <select name="fuel_type" class="form-select">
              <?php foreach(['Petrol','Diesel','CNG','Electric','Hybrid'] as $f): ?>
              <option value="<?= $f ?>" <?= $car['fuel_type']===$f?'selected':'' ?>><?= $f ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Transmission</label>
            <select name="transmission" class="form-select">
              <option value="Manual" <?= $car['transmission']==='Manual'?'selected':'' ?>>Manual</option>
              <option value="Automatic" <?= $car['transmission']==='Automatic'?'selected':'' ?>>Automatic</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Seats</label>
            <select name="seats" class="form-select">
              <?php foreach([2,4,5,6,7,8,9] as $s): ?>
              <option value="<?= $s ?>" <?= $car['seats']==$s?'selected':'' ?>><?= $s ?> Passengers</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Mileage</label>
            <input type="text" name="mileage" class="form-control" value="<?= clean($car['mileage'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="available" <?= $car['status']==='available'?'selected':'' ?>>Available</option>
              <option value="booked" <?= $car['status']==='booked'?'selected':'' ?>>Booked</option>
              <option value="maintenance" <?= $car['status']==='maintenance'?'selected':'' ?>>Maintenance</option>
            </select>
          </div>
        </div>
      </div>

      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-align-left me-2"></i>Content</h6>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="4"><?= clean($car['description'] ?? '') ?></textarea>
        </div>
        <div>
          <label class="form-label">Key Features (comma-separated)</label>
          <textarea name="features" class="form-control" rows="3"><?= clean($car['features'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:16px;color:var(--accent);"><i class="fas fa-rupee-sign me-2"></i>Price Per Day</h6>
        <div class="position-relative">
          <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-weight:600;">₹</span>
          <input type="number" name="price_per_day" class="form-control" required min="100"
                 value="<?= $car['price_per_day'] ?>" style="padding-left:32px;">
        </div>
      </div>

      <!-- Current Images -->
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:16px;color:var(--accent);"><i class="fas fa-images me-2"></i>Current Photos</h6>
        <?php if(empty($images)): ?>
        <p style="color:var(--text-muted);font-size:0.85rem;">No photos uploaded.</p>
        <?php else: ?>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
          <?php foreach($images as $img): ?>
          <div style="position:relative;">
            <img src="<?= clean($img['image_path']) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:8px;border:1px solid var(--border);" onerror="this.style.display='none'">
            <?php if($img['is_primary']): ?>
            <span style="position:absolute;bottom:2px;left:2px;background:var(--accent);color:#000;font-size:0.6rem;font-weight:700;padding:1px 5px;border-radius:4px;">MAIN</span>
            <?php endif; ?>
            <label style="position:absolute;top:-6px;right:-6px;cursor:pointer;">
              <input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>" style="display:none;" onchange="this.parentElement.nextElementSibling?.remove();this.closest('div').style.opacity=this.checked?'0.3':'1'">
              <span style="width:18px;height:18px;border-radius:50%;background:#EF4444;color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.6rem;" title="Click to delete">×</span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="color:var(--text-muted);font-size:0.75rem;">Click × to mark for deletion</div>
        <?php endif; ?>
      </div>

      <!-- Add more images -->
      <div class="admin-form-card">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:16px;color:var(--accent);"><i class="fas fa-plus me-2"></i>Add More Photos</h6>
        <div class="upload-area">
          <input type="file" name="new_images[]" accept="image/jpeg,image/png,image/webp" multiple class="img-upload-input" data-preview="newPreviews">
          <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
          <div class="upload-text">Upload new photos</div>
          <div class="upload-hint">JPG, PNG, WEBP — max 5MB</div>
        </div>
        <div class="preview-images" id="newPreviews"></div>
      </div>
    </div>

    <div class="col-12 d-flex gap-3">
      <button type="submit" class="btn-admin btn-primary" style="padding:12px 32px;font-size:0.95rem;">
        <i class="fas fa-save"></i>Save Changes
      </button>
      <a href="cars.php" class="btn-admin btn-outline" style="padding:12px 24px;">
        <i class="fas fa-times"></i>Cancel
      </a>
    </div>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>

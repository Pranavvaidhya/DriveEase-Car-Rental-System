<?php
$adminTitle = 'Add New Car';
require_once 'includes/header.php';
$db = getDB();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId   = (int)($_POST['category_id']  ?? 0);
    $name         = clean($_POST['name']         ?? '');
    $brand        = clean($_POST['brand']        ?? '');
    $model        = clean($_POST['model']        ?? '');
    $year         = (int)($_POST['year']         ?? date('Y'));
    $pricePerDay  = (float)($_POST['price_per_day']  ?? 0);
    $fuelType     = clean($_POST['fuel_type']    ?? 'Petrol');
    $transmission = clean($_POST['transmission'] ?? 'Manual');
    $seats        = (int)($_POST['seats']        ?? 5);
    $color        = clean($_POST['color']        ?? '');
    $mileage      = clean($_POST['mileage']      ?? '');
    $description  = clean($_POST['description']  ?? '');
    $features     = clean($_POST['features']     ?? '');
    $status       = clean($_POST['status']       ?? 'available');

    if (!$name)         $errors[] = 'Car name is required.';
    if (!$brand)        $errors[] = 'Brand is required.';
    if (!$pricePerDay)  $errors[] = 'Price per day is required.';

    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO cars (category_id,name,brand,model,year,price_per_day,fuel_type,transmission,seats,color,mileage,description,features,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$categoryId?$categoryId:null, $name, $brand, $model, $year, $pricePerDay, $fuelType, $transmission, $seats, $color, $mileage, $description, $features, $status]);
        $carId = $db->lastInsertId();

        // Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $primarySet = false;
            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $file = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $tmpName,
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];
                $result = uploadCarImage($file, 'car' . $carId);
                if ($result['success']) {
                    $isPrimary = $primarySet ? 0 : 1;
                    $primarySet = true;
                    $db->prepare("INSERT INTO car_images (car_id,image_path,is_primary) VALUES (?,?,?)")
                       ->execute([$carId, $result['path'], $isPrimary]);
                }
            }
        }

        setFlash('Car "' . $name . '" added successfully!', 'success');
        header('Location: cars.php'); exit;
    }
}

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$currentYear = date('Y');
?>

<div class="admin-breadcrumb">
  <a href="dashboard.php">Dashboard</a><span class="sep">/</span>
  <a href="cars.php">Cars</a><span class="sep">/</span>
  <span>Add New Car</span>
</div>

<div class="admin-page-header">
  <div>
    <h4><i class="fas fa-plus-circle text-accent me-2"></i>Add New Car</h4>
    <p>Add a new vehicle to the rental fleet</p>
  </div>
  <div class="ms-auto">
    <a href="cars.php" class="btn-admin btn-outline"><i class="fas fa-arrow-left"></i>Back to Cars</a>
  </div>
</div>

<?php if(!empty($errors)): ?>
<div style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:12px;padding:16px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:#EF4444;font-size:0.88rem;"><i class="fas fa-exclamation-circle me-2"></i><?= $e ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <div class="row g-4">
    <!-- Left: Main Info -->
    <div class="col-lg-8">

      <!-- Basic Info -->
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Car Full Name *</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g., Honda City ZX" value="<?= clean($_POST['name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Brand / Manufacturer *</label>
            <input type="text" name="brand" class="form-control" required placeholder="e.g., Honda, Maruti, Hyundai" value="<?= clean($_POST['brand'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Model Name</label>
            <input type="text" name="model" class="form-control" placeholder="e.g., City, Swift, Creta" value="<?= clean($_POST['model'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Manufacturing Year</label>
            <select name="year" class="form-select">
              <?php for($y=$currentYear;$y>=$currentYear-10;$y--): ?>
              <option value="<?= $y ?>" <?= (($_POST['year'] ?? $currentYear) == $y)?'selected':'' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
              <option value="">Select Category</option>
              <?php foreach($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? 0) == $cat['id'])?'selected':'' ?>><?= clean($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Color</label>
            <input type="text" name="color" class="form-control" placeholder="e.g., Metallic Silver" value="<?= clean($_POST['color'] ?? '') ?>">
          </div>
        </div>
      </div>

      <!-- Technical Specs -->
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-cog me-2"></i>Technical Specifications</h6>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Fuel Type</label>
            <select name="fuel_type" class="form-select">
              <?php foreach(['Petrol','Diesel','CNG','Electric','Hybrid'] as $f): ?>
              <option value="<?= $f ?>" <?= (($_POST['fuel_type'] ?? 'Petrol') === $f)?'selected':'' ?>><?= $f ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Transmission</label>
            <select name="transmission" class="form-select">
              <option value="Manual" <?= (($_POST['transmission'] ?? 'Manual') === 'Manual')?'selected':'' ?>>Manual</option>
              <option value="Automatic" <?= (($_POST['transmission'] ?? '') === 'Automatic')?'selected':'' ?>>Automatic</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Seating Capacity</label>
            <select name="seats" class="form-select">
              <?php foreach([2,4,5,6,7,8,9] as $s): ?>
              <option value="<?= $s ?>" <?= (($_POST['seats'] ?? 5) == $s)?'selected':'' ?>><?= $s ?> Passengers</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Mileage (kmpl)</label>
            <input type="text" name="mileage" class="form-control" placeholder="e.g., 23.2 kmpl" value="<?= clean($_POST['mileage'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="available" <?= (($_POST['status'] ?? 'available') === 'available')?'selected':'' ?>>Available</option>
              <option value="maintenance" <?= (($_POST['status'] ?? '') === 'maintenance')?'selected':'' ?>>Maintenance</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Description & Features -->
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-align-left me-2"></i>Description & Features</h6>
        <div class="mb-3">
          <label class="form-label">Car Description</label>
          <textarea name="description" class="form-control" rows="4" placeholder="Describe the car — engine, comfort, driving experience..."><?= clean($_POST['description'] ?? '') ?></textarea>
        </div>
        <div>
          <label class="form-label">Key Features <small style="color:var(--text-muted);">(comma-separated)</small></label>
          <textarea name="features" class="form-control" rows="3" placeholder="Sunroof, Apple CarPlay, Rear Camera, ADAS, Wireless Charging, 6 Airbags"><?= clean($_POST['features'] ?? '') ?></textarea>
          <div style="color:var(--text-muted);font-size:0.75rem;margin-top:6px;">Separate features with commas. They'll appear as tags on the car page.</div>
        </div>
      </div>
    </div>

    <!-- Right: Price & Images -->
    <div class="col-lg-4">
      <!-- Pricing -->
      <div class="admin-form-card mb-4">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-rupee-sign me-2"></i>Pricing</h6>
        <div class="mb-3">
          <label class="form-label">Price Per Day (₹) *</label>
          <div class="position-relative">
            <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-weight:600;">₹</span>
            <input type="number" name="price_per_day" class="form-control" required min="100" max="100000"
                   placeholder="0.00" value="<?= $_POST['price_per_day'] ?? '' ?>" style="padding-left:32px;">
          </div>
          <div style="color:var(--text-muted);font-size:0.75rem;margin-top:6px;">Suggested: Hatchback ₹1500-2500 | Sedan ₹2000-3500 | SUV ₹3000-5000 | Luxury ₹5000+</div>
        </div>
        <!-- Live price preview -->
        <div style="background:var(--bg-primary);border-radius:10px;padding:14px;margin-top:8px;">
          <div style="color:var(--text-muted);font-size:0.78rem;margin-bottom:8px;">Price Preview</div>
          <div style="display:flex;justify-content:space-between;color:var(--text-secondary);font-size:0.85rem;margin-bottom:6px;">
            <span>1 Day</span><span id="price1">₹0</span>
          </div>
          <div style="display:flex;justify-content:space-between;color:var(--text-secondary);font-size:0.85rem;margin-bottom:6px;">
            <span>3 Days</span><span id="price3">₹0</span>
          </div>
          <div style="display:flex;justify-content:space-between;color:var(--accent);font-family:'Syne',sans-serif;font-weight:700;">
            <span>7 Days</span><span id="price7">₹0</span>
          </div>
        </div>
      </div>

      <!-- Image Upload -->
      <div class="admin-form-card">
        <h6 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:20px;color:var(--accent);"><i class="fas fa-images me-2"></i>Car Photos</h6>
        <div class="upload-area">
          <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp"
                 multiple class="img-upload-input" data-preview="previewImages">
          <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
          <div class="upload-text">Click or drag & drop photos here</div>
          <div class="upload-hint">JPG, PNG, WEBP — max 5MB each — multiple allowed</div>
          <div class="upload-hint" style="margin-top:6px;">First photo will be the main display image</div>
        </div>
        <div class="preview-images" id="previewImages"></div>
      </div>
    </div>

    <!-- Submit -->
    <div class="col-12 d-flex gap-3">
      <button type="submit" class="btn-admin btn-primary" style="padding:12px 32px;font-size:0.95rem;">
        <i class="fas fa-plus"></i>Add Car to Fleet
      </button>
      <a href="cars.php" class="btn-admin btn-outline" style="padding:12px 24px;">
        <i class="fas fa-times"></i>Cancel
      </a>
    </div>
  </div>
</form>

<script>
// Live price preview
const priceInput = document.querySelector('[name=price_per_day]');
if (priceInput) {
  priceInput.addEventListener('input', function() {
    const v = parseFloat(this.value) || 0;
    document.getElementById('price1').textContent = '₹' + v.toLocaleString('en-IN');
    document.getElementById('price3').textContent = '₹' + (v*3).toLocaleString('en-IN');
    document.getElementById('price7').textContent = '₹' + (v*7).toLocaleString('en-IN');
  });
}
</script>

<?php require_once 'includes/footer.php'; ?>

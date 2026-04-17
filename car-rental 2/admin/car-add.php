<?php
$pageTitle = 'Add New Car';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

$categories = $db->query("SELECT * FROM categories ORDER BY sort_order, name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = clean($_POST['name']        ?? '');
    $brand      = clean($_POST['brand']       ?? '');
    $model      = clean($_POST['model']       ?? '');
    $year       = (int)($_POST['year']        ?? date('Y'));
    $catId      = (int)($_POST['category_id'] ?? 0);
    $color      = clean($_POST['color']       ?? '');
    $seats      = (int)($_POST['seats']       ?? 5);
    $fuel       = clean($_POST['fuel_type']   ?? 'Petrol');
    $trans      = clean($_POST['transmission']?? 'Manual');
    $price      = (float)($_POST['price_per_day'] ?? 0);
    $mileage    = clean($_POST['mileage']     ?? '');
    $features   = clean($_POST['features']    ?? '');
    $desc       = clean($_POST['description'] ?? '');
    $regNo      = clean($_POST['registration_number'] ?? '');
    $purchDate  = clean($_POST['purchase_date']       ?? '');
    $insExp     = clean($_POST['insurance_expiry']    ?? '');
    $wpNum      = clean($_POST['whatsapp_number']     ?? $_SESSION['user_email'] ?? '');
    $phone      = clean($_POST['contact_phone']       ?? '');
    $city       = clean($_POST['pickup_city']         ?? '');

    if (!$name)   $errors[] = 'Car name is required.';
    if (!$brand)  $errors[] = 'Brand is required.';
    if (!$model)  $errors[] = 'Model is required.';
    if (!$catId)  $errors[] = 'Category is required.';
    if ($price <= 0) $errors[] = 'Valid price per day is required.';
    if (empty($_FILES['car_images']['name'][0]) && empty($_FILES['camera_image']['name'])) {
        $errors[] = 'At least one car image is required.';
    }

    if (empty($errors)) {
        // Insert car
        $stmt = $db->prepare("INSERT INTO cars (admin_id,category_id,name,brand,model,year,color,seats,fuel_type,transmission,price_per_day,mileage,features,description,registration_number,purchase_date,insurance_expiry,whatsapp_number,contact_phone,pickup_city,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'available')");
        $stmt->execute([$_SESSION['user_id'],$catId,$name,$brand,$model,$year,$color,$seats,$fuel,$trans,$price,$mileage,$features,$desc,$regNo,$purchDate ?: null,$insExp ?: null,$wpNum,$phone,$city]);
        $carId = $db->lastInsertId();

        // Upload directory
        $uploadDir = __DIR__ . '/../assets/uploads/cars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $uploadedImages = [];

        // Gallery images
        if (!empty($_FILES['car_images']['name'][0])) {
            foreach ($_FILES['car_images']['tmp_name'] as $i => $tmp) {
                if ($tmp && $_FILES['car_images']['error'][$i] === 0) {
                    $ext  = strtolower(pathinfo($_FILES['car_images']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                        $fname = 'car_' . $carId . '_' . time() . '_' . $i . '.' . $ext;
                        if (move_uploaded_file($tmp, $uploadDir . $fname)) {
                            $uploadedImages[] = 'assets/uploads/cars/' . $fname;
                        }
                    }
                }
            }
        }

        // Camera image
        if (!empty($_FILES['camera_image']['tmp_name']) && $_FILES['camera_image']['error'] === 0) {
            $ext   = strtolower(pathinfo($_FILES['camera_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $fname = 'car_' . $carId . '_cam_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['camera_image']['tmp_name'], $uploadDir . $fname)) {
                    $uploadedImages[] = 'assets/uploads/cars/' . $fname;
                }
            }
        }

        // Save images to DB
        foreach ($uploadedImages as $idx => $imgPath) {
            $db->prepare("INSERT INTO car_images (car_id,image_path,is_primary) VALUES (?,?,?)")->execute([$carId, $imgPath, $idx === 0 ? 1 : 0]);
        }

        // Update whatsapp_number from user profile if empty
        if (!$wpNum) {
            $u = $db->prepare("SELECT phone FROM users WHERE id=?"); $u->execute([$_SESSION['user_id']]); $u = $u->fetch();
            $db->prepare("UPDATE cars SET whatsapp_number=?,contact_phone=? WHERE id=?")->execute([$u['phone'],$u['phone'],$carId]);
        }

        setFlash('Car added successfully! It is now live on the website.', 'success');
        header('Location: cars.php'); exit;
    }
}

require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h5 style="font-weight:700;margin:0;">Add New Car</h5>
    <p style="color:#6b7280;font-size:.85rem;margin:0;">Fill in your car details. It will be live immediately after saving.</p>
  </div>
  <a href="cars.php" class="btn-g outline"><i class="fas fa-arrow-left me-1"></i>My Cars</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert-e"><?php foreach ($errors as $e): ?><div>• <?= $e ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <div class="row g-4">
    <div class="col-lg-8">

      <!-- Basic Info -->
      <div class="form-card">
        <h6><i class="fas fa-car me-2"></i>Car Information</h6>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Car Name <span style="color:#dc2626;">*</span><span style="color:#6b7280;font-weight:400;font-size:.75rem;"> (e.g., Maruti Swift LXi)</span></label>
            <input type="text" name="name" class="form-control" required value="<?= clean($_POST['name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Brand <span style="color:#dc2626;">*</span></label>
            <select name="brand" class="form-select" required>
              <option value="">Select Brand</option>
              <?php foreach (['Maruti Suzuki','Hyundai','Tata','Honda','Toyota','Kia','Mahindra','Renault','Nissan','Volkswagen','Skoda','MG','Jeep','Ford','Other'] as $b): ?>
              <option value="<?= $b ?>" <?= ($_POST['brand'] ?? '') == $b ? 'selected' : '' ?>><?= $b ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Model <span style="color:#dc2626;">*</span></label>
            <input type="text" name="model" class="form-control" required placeholder="e.g., Swift, Creta, City" value="<?= clean($_POST['model'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Year <span style="color:#dc2626;">*</span></label>
            <select name="year" class="form-select">
              <?php for ($y = date('Y'); $y >= 2010; $y--): ?>
              <option value="<?= $y ?>" <?= ($_POST['year'] ?? date('Y')) == $y ? 'selected' : '' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Color</label>
            <input type="text" name="color" class="form-control" placeholder="e.g., Pearl White" value="<?= clean($_POST['color'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Category <span style="color:#dc2626;">*</span></label>
            <select name="category_id" class="form-select" required>
              <option value="">Select Type</option>
              <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= ($_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= clean($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Fuel Type</label>
            <select name="fuel_type" class="form-select">
              <?php foreach (['Petrol','Diesel','CNG','Electric','Hybrid'] as $f): ?>
              <option value="<?= $f ?>" <?= ($_POST['fuel_type'] ?? 'Petrol') == $f ? 'selected' : '' ?>><?= $f ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Transmission</label>
            <select name="transmission" class="form-select">
              <option value="Manual" <?= ($_POST['transmission'] ?? '') == 'Manual' ? 'selected' : '' ?>>Manual</option>
              <option value="Automatic" <?= ($_POST['transmission'] ?? '') == 'Automatic' ? 'selected' : '' ?>>Automatic</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Number of Seats</label>
            <select name="seats" class="form-select">
              <?php foreach ([2,4,5,6,7,8,9] as $s): ?>
              <option value="<?= $s ?>" <?= ($_POST['seats'] ?? 5) == $s ? 'selected' : '' ?>><?= $s ?> Seats</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Mileage</label>
            <input type="text" name="mileage" class="form-control" placeholder="e.g., 20 km/L" value="<?= clean($_POST['mileage'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Pickup City</label>
            <input type="text" name="pickup_city" class="form-control" placeholder="e.g., Pune" value="<?= clean($_POST['pickup_city'] ?? '') ?>">
          </div>
        </div>
      </div>

      <!-- Pricing -->
      <div class="form-card">
        <h6><i class="fas fa-rupee-sign me-2"></i>Pricing & Rental</h6>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Price per Day (₹) <span style="color:#dc2626;">*</span></label>
            <input type="number" name="price_per_day" class="form-control" required min="200" max="50000" placeholder="e.g., 1500" value="<?= $_POST['price_per_day'] ?? '' ?>">
            <div style="font-size:.72rem;color:#9ca3af;margin-top:3px;">Typical: Hatchback ₹700-1200 | Sedan ₹1200-2000 | SUV ₹1800-3500</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Registration Number</label>
            <input type="text" name="registration_number" class="form-control" placeholder="MH12AB1234" value="<?= clean($_POST['registration_number'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Purchase Date</label>
            <input type="date" name="purchase_date" class="form-control" value="<?= clean($_POST['purchase_date'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Insurance Expiry</label>
            <input type="date" name="insurance_expiry" class="form-control" value="<?= clean($_POST['insurance_expiry'] ?? '') ?>">
          </div>
        </div>
      </div>

      <!-- Features -->
      <div class="form-card">
        <h6><i class="fas fa-list-check me-2"></i>Features & Description</h6>
        <div class="mb-3">
          <label class="form-label">Key Features <span style="color:#6b7280;font-weight:400;font-size:.75rem;">(comma separated)</span></label>
          <input type="text" name="features" class="form-control" placeholder="AC, Sunroof, Bluetooth, Reverse Camera, USB Charging" value="<?= clean($_POST['features'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="4" placeholder="Describe your car — condition, special features, why renters should choose it..."><?= clean($_POST['description'] ?? '') ?></textarea>
        </div>
      </div>

      <!-- Contact -->
      <div class="form-card">
        <h6><i class="fas fa-phone me-2"></i>Contact Details <span style="font-weight:400;color:#6b7280;font-size:.8rem;">(shown to customers who book your car)</span></h6>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">WhatsApp Number</label>
            <input type="tel" name="whatsapp_number" class="form-control" placeholder="+91 98765 43210" value="<?= clean($_POST['whatsapp_number'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Call Number</label>
            <input type="tel" name="contact_phone" class="form-control" placeholder="+91 98765 43210" value="<?= clean($_POST['contact_phone'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Image Upload -->
    <div class="col-lg-4">
      <div class="form-card" style="position:sticky;top:70px;">
        <h6><i class="fas fa-camera me-2"></i>Car Photos <span style="color:#dc2626;">*</span></h6>
        <p style="color:#6b7280;font-size:.8rem;margin-bottom:14px;">Upload photos from your gallery OR take a live photo with camera. First photo will be the main image.</p>

        <!-- Gallery Upload -->
        <div class="upload-zone" onclick="document.getElementById('car_images').click()">
          <i class="fas fa-images"></i>
          <div style="font-weight:600;font-size:.88rem;color:#374151;">Click to Upload from Gallery</div>
          <div style="font-size:.75rem;color:#6b7280;margin-top:4px;">JPG, PNG, WEBP • Multiple allowed</div>
        </div>
        <input type="file" id="car_images" name="car_images[]" accept="image/*" multiple data-preview="imgPreview" style="display:none;">

        <!-- Camera -->
        <div style="margin:12px 0;text-align:center;color:#9ca3af;font-size:.8rem;">— OR —</div>
        <button type="button" id="cameraCapBtn" class="btn-g w-100 justify-content-center" style="background:#2563eb;">
          <i class="fas fa-camera me-2"></i>Take Live Photo with Camera
        </button>
        <input type="file" id="cameraInput" name="camera_image" accept="image/*" capture="environment" data-preview="imgPreview" style="display:none;">

        <!-- Previews -->
        <div id="imgPreview" class="img-preview mt-3"></div>

        <div style="margin-top:16px;padding:12px;background:#f0fdf4;border-radius:8px;font-size:.75rem;color:#15803d;">
          <i class="fas fa-lightbulb me-1"></i><strong>Tips:</strong> Take photos in daylight. Show front, side, and interior. Clean car photos attract more bookings!
        </div>
      </div>
    </div>
  </div>

  <div style="margin-top:20px;display:flex;gap:12px;">
    <button type="submit" class="btn-g" style="padding:13px 32px;font-size:.95rem;"><i class="fas fa-plus-circle me-2"></i>Add Car — Go Live Immediately</button>
    <a href="cars.php" class="btn-g outline" style="padding:13px 24px;">Cancel</a>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>

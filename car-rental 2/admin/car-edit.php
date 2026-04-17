<?php
$pageTitle = 'Edit Car';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

$carId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$car   = $db->prepare("SELECT * FROM cars WHERE id=? AND admin_id=?");
$car->execute([$carId, $_SESSION['user_id']]);
$car   = $car->fetch();
if (!$car) { setFlash('Car not found.','error'); header('Location: cars.php'); exit; }

$categories = $db->query("SELECT * FROM categories ORDER BY sort_order,name")->fetchAll();
$existingImgs = $db->prepare("SELECT * FROM car_images WHERE car_id=? ORDER BY is_primary DESC,id ASC");
$existingImgs->execute([$carId]);
$existingImgs = $existingImgs->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = clean($_POST['name']        ?? '');
    $brand     = clean($_POST['brand']       ?? '');
    $model     = clean($_POST['model']       ?? '');
    $year      = (int)($_POST['year']        ?? date('Y'));
    $catId     = (int)($_POST['category_id'] ?? 0);
    $color     = clean($_POST['color']       ?? '');
    $seats     = (int)($_POST['seats']       ?? 5);
    $fuel      = clean($_POST['fuel_type']   ?? 'Petrol');
    $trans     = clean($_POST['transmission']?? 'Manual');
    $price     = (float)($_POST['price_per_day'] ?? 0);
    $mileage   = clean($_POST['mileage']     ?? '');
    $features  = clean($_POST['features']    ?? '');
    $desc      = clean($_POST['description'] ?? '');
    $regNo     = clean($_POST['registration_number'] ?? '');
    $purchDate = clean($_POST['purchase_date']       ?? '');
    $insExp    = clean($_POST['insurance_expiry']    ?? '');
    $wpNum     = clean($_POST['whatsapp_number']     ?? '');
    $phone     = clean($_POST['contact_phone']       ?? '');
    $city      = clean($_POST['pickup_city']         ?? '');
    $status    = clean($_POST['status']              ?? 'available');

    if (!$name)  $errors[] = 'Car name is required.';
    if ($price <= 0) $errors[] = 'Valid price is required.';

    if (empty($errors)) {
        $db->prepare("UPDATE cars SET category_id=?,name=?,brand=?,model=?,year=?,color=?,seats=?,fuel_type=?,transmission=?,price_per_day=?,mileage=?,features=?,description=?,registration_number=?,purchase_date=?,insurance_expiry=?,whatsapp_number=?,contact_phone=?,pickup_city=?,status=? WHERE id=? AND admin_id=?")
           ->execute([$catId,$name,$brand,$model,$year,$color,$seats,$fuel,$trans,$price,$mileage,$features,$desc,$regNo,$purchDate?:null,$insExp?:null,$wpNum,$phone,$city,$status,$carId,$_SESSION['user_id']]);

        // New images
        $uploadDir = __DIR__ . '/../assets/uploads/cars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        // Delete removed images
        if (!empty($_POST['delete_images'])) {
            foreach ($_POST['delete_images'] as $imgId) {
                $imgId = (int)$imgId;
                $img = $db->prepare("SELECT image_path FROM car_images WHERE id=? AND car_id=?");
                $img->execute([$imgId, $carId]); $img = $img->fetch();
                if ($img) { @unlink(__DIR__ . '/../' . $img['image_path']); $db->prepare("DELETE FROM car_images WHERE id=?")->execute([$imgId]); }
            }
        }

        // Upload new
        if (!empty($_FILES['new_images']['name'][0])) {
            foreach ($_FILES['new_images']['tmp_name'] as $i => $tmp) {
                if ($tmp && $_FILES['new_images']['error'][$i] === 0) {
                    $ext = strtolower(pathinfo($_FILES['new_images']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                        $fname = 'car_' . $carId . '_' . time() . '_' . $i . '.' . $ext;
                        if (move_uploaded_file($tmp, $uploadDir . $fname)) {
                            $hasPrimary = $db->query("SELECT COUNT(*) FROM car_images WHERE car_id=$carId AND is_primary=1")->fetchColumn();
                            $db->prepare("INSERT INTO car_images (car_id,image_path,is_primary) VALUES (?,?,?)")->execute([$carId,'assets/uploads/cars/'.$fname,$hasPrimary?0:1]);
                        }
                    }
                }
            }
        }

        // Camera
        if (!empty($_FILES['camera_image']['tmp_name']) && $_FILES['camera_image']['error']===0) {
            $ext = strtolower(pathinfo($_FILES['camera_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext,['jpg','jpeg','png','webp'])) {
                $fname = 'car_'.$carId.'_cam_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['camera_image']['tmp_name'], $uploadDir.$fname)) {
                    $hasPrimary = $db->query("SELECT COUNT(*) FROM car_images WHERE car_id=$carId AND is_primary=1")->fetchColumn();
                    $db->prepare("INSERT INTO car_images (car_id,image_path,is_primary) VALUES (?,?,?)")->execute([$carId,'assets/uploads/cars/'.$fname,$hasPrimary?0:1]);
                }
            }
        }

        setFlash('Car updated!', 'success');
        header('Location: cars.php'); exit;
    }
}

require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 style="font-weight:700;margin:0;">Edit Car: <?= clean($car['name']) ?></h5>
  <a href="cars.php" class="btn-g outline"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?><div class="alert-e"><?php foreach($errors as $e): ?><div>• <?= $e ?></div><?php endforeach; ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="form-card">
        <h6><i class="fas fa-car me-2"></i>Car Information</h6>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Car Name *</label><input type="text" name="name" class="form-control" required value="<?= clean($car['name']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Brand *</label>
            <select name="brand" class="form-select">
              <?php foreach(['Maruti Suzuki','Hyundai','Tata','Honda','Toyota','Kia','Mahindra','Renault','Nissan','Volkswagen','Skoda','MG','Jeep','Ford','Other'] as $b): ?>
              <option value="<?=$b?>" <?=$car['brand']==$b?'selected':''?>><?=$b?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Model</label><input type="text" name="model" class="form-control" value="<?= clean($car['model']) ?>"></div>
          <div class="col-md-3"><label class="form-label">Year</label>
            <select name="year" class="form-select"><?php for($y=date('Y');$y>=2010;$y--): ?><option value="<?=$y?>" <?=$car['year']==$y?'selected':''?>><?=$y?></option><?php endfor; ?></select>
          </div>
          <div class="col-md-3"><label class="form-label">Color</label><input type="text" name="color" class="form-control" value="<?= clean($car['color']) ?>"></div>
          <div class="col-md-4"><label class="form-label">Category</label>
            <select name="category_id" class="form-select"><?php foreach($categories as $cat): ?><option value="<?=$cat['id']?>" <?=$car['category_id']==$cat['id']?'selected':''?>><?=clean($cat['name'])?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4"><label class="form-label">Fuel Type</label>
            <select name="fuel_type" class="form-select"><?php foreach(['Petrol','Diesel','CNG','Electric','Hybrid'] as $f): ?><option value="<?=$f?>" <?=$car['fuel_type']==$f?'selected':''?>><?=$f?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4"><label class="form-label">Transmission</label>
            <select name="transmission" class="form-select"><option value="Manual" <?=$car['transmission']=='Manual'?'selected':''?>>Manual</option><option value="Automatic" <?=$car['transmission']=='Automatic'?'selected':''?>>Automatic</option></select>
          </div>
          <div class="col-md-4"><label class="form-label">Seats</label>
            <select name="seats" class="form-select"><?php foreach([2,4,5,6,7,8,9] as $s): ?><option value="<?=$s?>" <?=$car['seats']==$s?'selected':''?>><?=$s?> Seats</option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4"><label class="form-label">Mileage</label><input type="text" name="mileage" class="form-control" value="<?=clean($car['mileage'])?>"></div>
          <div class="col-md-4"><label class="form-label">Pickup City</label><input type="text" name="pickup_city" class="form-control" value="<?=clean($car['pickup_city'])?>"></div>
          <div class="col-md-4"><label class="form-label">Price/Day (₹) *</label><input type="number" name="price_per_day" class="form-control" required value="<?=$car['price_per_day']?>"></div>
          <div class="col-md-4"><label class="form-label">Registration No.</label><input type="text" name="registration_number" class="form-control" value="<?=clean($car['registration_number'])?>"></div>
          <div class="col-md-4"><label class="form-label">Status</label>
            <select name="status" class="form-select"><option value="available" <?=$car['status']=='available'?'selected':''?>>Available</option><option value="maintenance" <?=$car['status']=='maintenance'?'selected':''?>>Maintenance</option><option value="inactive" <?=$car['status']=='inactive'?'selected':''?>>Inactive</option></select>
          </div>
          <div class="col-md-6"><label class="form-label">Purchase Date</label><input type="date" name="purchase_date" class="form-control" value="<?=$car['purchase_date']?>"></div>
          <div class="col-md-6"><label class="form-label">Insurance Expiry</label><input type="date" name="insurance_expiry" class="form-control" value="<?=$car['insurance_expiry']?>"></div>
          <div class="col-md-6"><label class="form-label">WhatsApp Number</label><input type="tel" name="whatsapp_number" class="form-control" value="<?=clean($car['whatsapp_number'])?>"></div>
          <div class="col-md-6"><label class="form-label">Call Number</label><input type="tel" name="contact_phone" class="form-control" value="<?=clean($car['contact_phone'])?>"></div>
          <div class="col-12"><label class="form-label">Features (comma separated)</label><input type="text" name="features" class="form-control" value="<?=clean($car['features'])?>"></div>
          <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?=clean($car['description'])?></textarea></div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="form-card" style="position:sticky;top:70px;">
        <h6><i class="fas fa-images me-2"></i>Car Photos</h6>
        <?php if (!empty($existingImgs)): ?>
        <div style="margin-bottom:14px;">
          <p style="font-size:.78rem;color:#6b7280;margin-bottom:8px;">Current Photos (tick to delete):</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php foreach ($existingImgs as $img): ?>
            <label style="position:relative;cursor:pointer;">
              <img src="<?= SITE_URL . '/' . ltrim($img['image_path'],'/') ?>" style="width:80px;height:60px;object-fit:cover;border-radius:8px;border:2px solid <?=$img['is_primary']?'#16a34a':'#e5e7eb'?>;" onerror="this.style.display='none'">
              <input type="checkbox" name="delete_images[]" value="<?=$img['id']?>" style="position:absolute;top:3px;right:3px;accent-color:#dc2626;">
              <?php if ($img['is_primary']): ?><span style="position:absolute;bottom:2px;left:2px;background:#16a34a;color:white;font-size:.55rem;padding:1px 4px;border-radius:3px;">MAIN</span><?php endif; ?>
            </label>
            <?php endforeach; ?>
          </div>
          <p style="font-size:.72rem;color:#dc2626;margin-top:6px;"><i class="fas fa-info-circle me-1"></i>Tick photos to delete them</p>
        </div>
        <?php endif; ?>

        <div class="upload-zone" onclick="document.getElementById('new_images').click()">
          <i class="fas fa-plus-circle" style="font-size:1.5rem;margin-bottom:8px;"></i>
          <div style="font-size:.85rem;font-weight:600;color:#374151;">Add More Photos</div>
        </div>
        <input type="file" id="new_images" name="new_images[]" accept="image/*" multiple data-preview="newImgPreview" style="display:none;">
        <div style="margin:10px 0;text-align:center;color:#9ca3af;font-size:.8rem;">— or —</div>
        <button type="button" id="cameraCapBtn" class="btn-g w-100 justify-content-center" style="background:#2563eb;"><i class="fas fa-camera me-2"></i>Take Live Photo</button>
        <input type="file" id="cameraInput" name="camera_image" accept="image/*" capture="environment" data-preview="newImgPreview" style="display:none;">
        <div id="newImgPreview" class="img-preview mt-2"></div>
      </div>
    </div>
  </div>

  <div style="margin-top:20px;display:flex;gap:12px;">
    <button type="submit" class="btn-g" style="padding:12px 28px;"><i class="fas fa-save me-2"></i>Save Changes</button>
    <a href="cars.php" class="btn-g outline" style="padding:12px 22px;">Cancel</a>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>

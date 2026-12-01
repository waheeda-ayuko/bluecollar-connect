<?php
// Administration module: service categories and areas (FR7, NFR5)
require __DIR__ . '/_init.php';
require_role('admin');
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        switch ($_POST['action'] ?? '') {
            case 'add_service':
                if (mb_strlen(trim($_POST['service_name'] ?? '')) < 3) throw new InvalidArgumentException('Enter a service name.');
                $db->prepare('INSERT INTO services (service_name, description, indicative_cost) VALUES (?, ?, ?)')
                   ->execute([trim($_POST['service_name']), trim($_POST['description'] ?? ''), $_POST['indicative_cost'] !== '' ? (float)$_POST['indicative_cost'] : null]);
                flash('success', 'Service added.'); break;
            case 'toggle_service':
                $db->prepare('UPDATE services SET is_active = 1 - is_active WHERE service_id = ?')->execute([(int)$_POST['service_id']]);
                flash('success', 'Service updated.'); break;
            case 'add_area':
                $lat = (float)($_POST['latitude'] ?? 0); $lon = (float)($_POST['longitude'] ?? 0);
                if (mb_strlen(trim($_POST['area_name'] ?? '')) < 2 || $lat < -5 || $lat > 5 || $lon < 33 || $lon > 42) throw new InvalidArgumentException('Enter an area name and coordinates within Kenya.');
                $db->prepare('INSERT INTO areas (area_name, town, latitude, longitude) VALUES (?, ?, ?, ?)')->execute([trim($_POST['area_name']), trim($_POST['town'] ?: 'Nairobi'), $lat, $lon]);
                flash('success', 'Area added.'); break;
        }
    } catch (InvalidArgumentException $ex) { flash('error', $ex->getMessage()); }
    catch (PDOException $ex) { flash('error', 'That name already exists.'); }
    redirect('admin_services.php');
}
$services = $db->query('SELECT s.*, (SELECT COUNT(*) FROM provider_services ps WHERE ps.service_id = s.service_id) AS providers FROM services s ORDER BY service_name')->fetchAll();
$areas = $db->query('SELECT * FROM areas ORDER BY area_name')->fetchAll();
render_header('Services and areas');
?>
<h1>Services and Areas</h1>
<div class="grid2">
<section class="card"><h3>Service categories</h3>
<table class="list"><tr><th>Service</th><th>Providers</th><th>Indicative cost</th><th>Status</th><th></th></tr>
<?php foreach ($services as $s): ?><tr><td><?= e($s['service_name']) ?></td><td><?= (int)$s['providers'] ?></td><td><?= $s['indicative_cost'] !== null ? 'KSh ' . number_format((float)$s['indicative_cost']) : '—' ?></td><td><?= $s['is_active'] ? 'Active' : 'Inactive' ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_service"><input type="hidden" name="service_id" value="<?= $s['service_id'] ?>"><button class="btn small"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr><?php endforeach; ?>
</table>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_service"><div class="row3"><input name="service_name" placeholder="New service, e.g. Painter"><input name="description" placeholder="Description"><input name="indicative_cost" type="number" placeholder="Indicative cost (KSh)"></div><button class="btn primary">Add service</button></form>
</section>
<section class="card"><h3>Service areas</h3>
<table class="list"><tr><th>Area</th><th>Town</th><th>Latitude</th><th>Longitude</th></tr>
<?php foreach ($areas as $a): ?><tr><td><?= e($a['area_name']) ?></td><td><?= e($a['town']) ?></td><td><?= e($a['latitude']) ?></td><td><?= e($a['longitude']) ?></td></tr><?php endforeach; ?></table>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_area"><div class="row4"><input name="area_name" placeholder="Area"><input name="town" placeholder="Town" value="Nairobi"><input name="latitude" placeholder="Latitude"><input name="longitude" placeholder="Longitude"></div><button class="btn primary">Add area</button></form>
</section></div>
<?php render_footer();

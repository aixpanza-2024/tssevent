<?php
require_once __DIR__ . '/auth.php';
tn_admin_require_login(); // blocks the page and the CSV export unless logged in

require_once __DIR__ . '/../BusinessLogic.php';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

$filters = BusinessLogic::adminFilters($_GET);

try {
    $logic = new BusinessLogic();
} catch (Exception $ex) {
    http_response_code(500);
    exit('Database connection failed. Check the DB_* settings in config.php.');
}

// Save a lead's status + remark, then go back to the same list (filters/page kept)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_lead') {
    if (!hash_equals(tn_admin_csrf(), (string) ($_POST['csrf'] ?? ''))) {
        $result = 'Your session expired. Please try again.';
    } else {
        $result = $logic->updateLead((int) ($_POST['id'] ?? 0), $_POST);
    }
    $_SESSION['tn_flash'] = $result === true
        ? ['type' => 'success', 'msg' => BusinessLogic::refNo((int) $_POST['id']) . ' updated.']
        : ['type' => 'danger', 'msg' => $result];
    parse_str((string) ($_POST['return'] ?? ''), $back); // rebuilt, so it can only point at this page
    $back = array_intersect_key($back, array_flip(['q', 'programme', 'district', 'qualification', 'status', 'page']));
    header('Location: index.php' . ($back ? '?' . http_build_query($back) : '') . '#r' . (int) ($_POST['id'] ?? 0));
    exit;
}
$flash = $_SESSION['tn_flash'] ?? null;
unset($_SESSION['tn_flash']);

// CSV export (respects the current filters)
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transnational_registrations_' . date('Y-m-d_His') . '.csv"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names correctly
    foreach ($logic->exportToCSV($filters) as $row) { fputcsv($out, $row); }
    fclose($out);
    exit;
}

$data = $logic->fetchRegistrations($filters, (int) ($_GET['page'] ?? 1), 20);
$stats = $data['stats'];
$rows = $data['rows'];
$isFiltered = (bool) array_filter($filters);

function url(array $changes) {
    $q = array_merge($_GET, $changes);
    $q = array_filter($q, function ($v) { return $v !== '' && $v !== null; });
    return '?' . http_build_query($q);
}
function sel($value, $current) { return $value === $current ? ' selected' : ''; }
// badge colour per lead status
function statusClass($s) {
    $map = ['Pending' => 'st-pending', 'Contacted' => 'st-contacted', 'Follow Up' => 'st-follow', 'Confirmed' => 'st-confirmed', 'Not Interested' => 'st-notint', 'Rejected' => 'st-rejected'];
    return $map[$s] ?? 'st-pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Registrations | TransNational Admin</title>
    <link href="../assets/img/tn/favicon.png" rel="icon" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --tn-green: #107800; --tn-green-dark: #0b5a00; --tn-tint: #eef6ea; --tn-orange: #FF901F; --tn-orange-text: #c4650a; --tn-ink: #17321c; }
        body { background: #f6f8f4; color: var(--tn-ink); font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
        .sidebar { position: fixed; inset: 0 auto 0 0; width: 240px; background: var(--tn-green); color: #fff; padding: 22px 16px; display: flex; flex-direction: column; }
        .sidebar .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 28px; }
        .sidebar .brand img { width: 52px; height: 52px; background: #fff; border-radius: 50%; padding: 2px; }
        .sidebar .brand strong { font-size: 15px; line-height: 1.25; }
        .sidebar .brand small { display: block; color: #cfe6c8; font-weight: 400; }
        .sidebar .nav-link { color: #e6f2e2; border-radius: 8px; padding: 10px 12px; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: rgba(255, 255, 255, .14); color: #fff; }
        .sidebar .nav-link.active { box-shadow: inset 3px 0 0 var(--tn-orange); }
        .main { margin-left: 240px; padding: 28px 32px; }
        h1 { font-size: 26px; font-weight: 700; }
        .stat { background: #fff; border: 1px solid #e1e9de; border-radius: 12px; padding: 18px; height: 100%; }
        .stat .label { color: #66756a; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
        .stat .num { font-size: 30px; font-weight: 800; color: var(--tn-green); line-height: 1.2; }
        .stat .num.orange { color: var(--tn-orange-text); }
        .chip { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #d6e2d2; background: #fff; color: var(--tn-ink); border-radius: 999px; padding: 6px 14px; font-size: 14px; text-decoration: none; }
        .chip b { background: var(--tn-tint); color: var(--tn-green-dark); border-radius: 999px; padding: 0 8px; font-size: 13px; }
        .chip.active, .chip:hover { border-color: var(--tn-green); background: var(--tn-green); color: #fff; }
        .chip.active b, .chip:hover b { background: rgba(255, 255, 255, .25); color: #fff; }
        .panel { background: #fff; border: 1px solid #e1e9de; border-radius: 12px; }
        .btn-tn { background: var(--tn-green); border-color: var(--tn-green); color: #fff; }
        .btn-tn:hover { background: var(--tn-green-dark); border-color: var(--tn-green-dark); color: #fff; }
        .btn-tn-outline { border-color: var(--tn-orange); color: var(--tn-orange-text); }
        .btn-tn-outline:hover { background: var(--tn-orange); border-color: var(--tn-orange); color: #fff; }
        .form-control:focus, .form-select:focus { border-color: var(--tn-green); box-shadow: 0 0 0 .2rem rgba(16, 120, 0, .15); }
        table { font-size: 14px; }
        thead th { background: var(--tn-tint) !important; color: var(--tn-green-dark) !important; font-size: 12px; text-transform: uppercase; letter-spacing: .4px; white-space: nowrap; }
        .ref { font-weight: 700; color: var(--tn-green-dark); white-space: nowrap; }
        .prog { display: inline-block; background: #fff3e6; color: var(--tn-orange-text); border-radius: 6px; padding: 2px 8px; font-weight: 600; font-size: 12px; white-space: nowrap; }
        .wa { color: var(--tn-green); text-decoration: none; white-space: nowrap; font-weight: 600; }
        .details-row td { background: #fafcf9 !important; }
        .details-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px 24px; padding: 6px 4px; }
        .details-grid span { display: block; font-size: 11px; color: #74827a; text-transform: uppercase; letter-spacing: .4px; }
        .status { display: inline-block; border-radius: 999px; padding: 3px 10px; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .st-pending { background: #fff3e6; color: #a6530a; }
        .st-contacted { background: #e7f0fd; color: #1d4f9c; }
        .st-follow { background: #fdf5d8; color: #7a5d00; }
        .st-confirmed { background: #e3f4dd; color: #0b5a00; }
        .st-notint { background: #eceff1; color: #4a5560; }
        .st-rejected { background: #fde8e7; color: #a32019; }
        .chip .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
        .remark { max-width: 230px; margin-top: 4px; font-size: 12.5px; color: #4f5d54; white-space: pre-line; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .remark-full { white-space: pre-line; }
        tr:target td { background: #fffbea !important; }
        .pagination .page-link { color: var(--tn-green); }
        .pagination .active .page-link { background: var(--tn-green); border-color: var(--tn-green); color: #fff; }
        @media (max-width: 991.98px) {
            .sidebar { position: static; width: auto; flex-direction: row; align-items: center; justify-content: space-between; padding: 12px 16px; }
            .sidebar .brand { margin: 0; }
            .sidebar .nav { flex-direction: row !important; }
            .main { margin-left: 0; padding: 20px 16px; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <img src="../assets/img/tn/logo-240.png" alt="TransNational logo">
            <strong>TransNational Global<small>Registrations admin</small></strong>
        </div>
        <ul class="nav flex-column gap-1">
            <li class="nav-item"><a class="nav-link active" href="index.php"><i class="bi bi-people me-2"></i>Registrations</a></li>
            <li class="nav-item"><a class="nav-link" href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>View website</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>

    <main class="main">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="mb-1">Registrations</h1>
                <div class="text-muted">Leads from the &ldquo;Check Your Eligibility&rdquo; form</div>
            </div>
            <a class="btn btn-tn-outline" href="<?php echo e(url(['export' => 'csv', 'page' => null])); ?>">
                <i class="bi bi-download me-1"></i>Export CSV<?php echo $isFiltered ? ' (filtered)' : ''; ?>
            </a>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show" role="alert">
                <?php echo e($flash['msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3"><div class="stat"><div class="label">Total registrations</div><div class="num"><?php echo $stats['total']; ?></div></div></div>
            <div class="col-6 col-xl-3"><div class="stat"><div class="label">Today</div><div class="num orange"><?php echo $stats['today']; ?></div></div></div>
            <div class="col-6 col-xl-3"><div class="stat"><div class="label">Last 7 days</div><div class="num"><?php echo $stats['week']; ?></div></div></div>
            <div class="col-6 col-xl-3"><div class="stat"><div class="label">Added optional details</div><div class="num orange"><?php echo $stats['with_details']; ?></div></div></div>
        </div>

        <!-- By programme -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="chip<?php echo $filters['programme'] === '' ? ' active' : ''; ?>" href="<?php echo e(url(['programme' => null, 'page' => null])); ?>">All programmes <b><?php echo $stats['total']; ?></b></a>
            <?php foreach (BusinessLogic::PROGRAMMES as $p): ?>
                <a class="chip<?php echo $filters['programme'] === $p ? ' active' : ''; ?>" href="<?php echo e(url(['programme' => $p, 'page' => null])); ?>"><?php echo e($p); ?> <b><?php echo (int) ($stats['by_programme'][$p] ?? 0); ?></b></a>
            <?php endforeach; ?>
        </div>

        <!-- By status -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="chip<?php echo $filters['status'] === '' ? ' active' : ''; ?>" href="<?php echo e(url(['status' => null, 'page' => null])); ?>">All statuses <b><?php echo $stats['total']; ?></b></a>
            <?php foreach (BusinessLogic::STATUSES as $s): ?>
                <a class="chip<?php echo $filters['status'] === $s ? ' active' : ''; ?>" href="<?php echo e(url(['status' => $s, 'page' => null])); ?>"><span class="status <?php echo statusClass($s); ?>"><?php echo e($s); ?></span> <b><?php echo (int) ($stats['by_status'][$s] ?? 0); ?></b></a>
            <?php endforeach; ?>
        </div>

        <!-- Filters -->
        <form class="panel p-3 mb-3" method="get">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label class="form-label small fw-semibold mb-1">Search</label>
                    <input class="form-control" type="search" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Name, WhatsApp, email or remark">
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select class="form-select" name="status">
                        <option value="">All</option>
                        <?php foreach (BusinessLogic::STATUSES as $o): ?><option<?php echo sel($o, $filters['status']); ?>><?php echo e($o); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label small fw-semibold mb-1">Programme</label>
                    <select class="form-select" name="programme">
                        <option value="">All</option>
                        <?php foreach (BusinessLogic::PROGRAMMES as $o): ?><option<?php echo sel($o, $filters['programme']); ?>><?php echo e($o); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label small fw-semibold mb-1">District</label>
                    <select class="form-select" name="district">
                        <option value="">All</option>
                        <?php foreach (BusinessLogic::DISTRICTS as $o): ?><option<?php echo sel($o, $filters['district']); ?>><?php echo e($o); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label small fw-semibold mb-1">Qualification</label>
                    <select class="form-select" name="qualification">
                        <option value="">All</option>
                        <?php foreach (BusinessLogic::QUALIFICATIONS as $o): ?><option<?php echo sel($o, $filters['qualification']); ?>><?php echo e($o); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-auto d-flex gap-2">
                    <button class="btn btn-tn flex-grow-1" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <?php if ($isFiltered): ?><a class="btn btn-outline-secondary" href="index.php" title="Clear filters"><i class="bi bi-x-lg"></i></a><?php endif; ?>
                </div>
            </div>
        </form>

        <!-- Table -->
        <div class="panel">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <strong><?php echo $data['total']; ?> <?php echo $data['total'] === 1 ? 'registration' : 'registrations'; ?><?php echo $isFiltered ? ' match' : ''; ?></strong>
                <small class="text-muted">Newest first</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Ref</th><th>Registered</th><th>Name</th><th>WhatsApp</th><th style="min-width:200px">Status &amp; remark</th><th>Age</th>
                            <th>Qualification</th><th>Programme</th><th>Intake</th><th>District</th><th>German</th><th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="12" class="text-center text-muted py-5"><?php echo $isFiltered ? 'No registrations match these filters.' : 'No registrations yet.'; ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r): $rid = 'd' . (int) $r['id']; $st = $r['status'] ?? 'Pending'; ?>
                        <tr id="r<?php echo (int) $r['id']; ?>">
                            <td class="ref"><?php echo e(BusinessLogic::refNo($r['id'])); ?></td>
                            <td class="text-nowrap"><?php echo e(date('d M Y', strtotime($r['created_at']))); ?><br><small class="text-muted"><?php echo e(date('h:i A', strtotime($r['created_at']))); ?></small></td>
                            <td class="fw-semibold"><?php echo e($r['name']); ?></td>
                            <td><a class="wa" href="<?php echo e(BusinessLogic::waLink($r)); ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i><?php echo e(BusinessLogic::phone($r)); ?></a></td>
                            <td>
                                <span class="status <?php echo statusClass($st); ?>"><?php echo e($st); ?></span>
                                <?php if ($r['remark'] !== null && $r['remark'] !== ''): ?><span class="remark" title="<?php echo e($r['remark']); ?>"><?php echo e($r['remark']); ?></span><?php endif; ?>
                                <?php if ($r['status_updated_at']): ?><small class="text-muted d-block">Updated <?php echo e(date('d M, h:i A', strtotime($r['status_updated_at']))); ?></small><?php endif; ?>
                            </td>
                            <td><?php echo $r['age'] !== null ? (int) $r['age'] : '—'; ?></td>
                            <td><?php echo e($r['qualification'] ?: '—'); ?></td>
                            <td><span class="prog"><?php echo e($r['programme']); ?></span><?php if (!empty($r['programme_other'])): ?><small class="d-block mt-1"><?php echo e($r['programme_other']); ?></small><?php endif; ?></td>
                            <td><?php echo e($r['intake'] ?: '—'); ?></td>
                            <td><?php echo e($r['district'] ?: '—'); ?></td>
                            <td><?php echo e($r['german_level'] ?: '—'); ?></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-tn js-update" type="button" data-bs-toggle="modal" data-bs-target="#leadModal"
                                    data-id="<?php echo (int) $r['id']; ?>" data-ref="<?php echo e(BusinessLogic::refNo($r['id'])); ?>" data-name="<?php echo e($r['name']); ?>"
                                    data-status="<?php echo e($st); ?>" data-remark="<?php echo e($r['remark'] ?? ''); ?>"><i class="bi bi-pencil-square me-1"></i>Update</button>
                                <?php if ($r['details_added_at']): ?>
                                    <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $rid; ?>" aria-expanded="false" title="Optional details"><i class="bi bi-chevron-down"></i> Details</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($r['details_added_at']): ?>
                        <tr class="collapse details-row" id="<?php echo $rid; ?>">
                            <td colspan="12">
                                <div class="details-grid">
                                    <div><span>Email</span><?php echo $r['email'] ? '<a href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>' : '&mdash;'; ?></div>
                                    <div><span>Passing year</span><?php echo e($r['passing_year'] ?: '—'); ?></div>
                                    <div><span>Preferred field</span><?php echo e($r['preferred_field'] ?: '—'); ?></div>
                                    <div><span><?php echo in_array($r['programme'], array_merge(BusinessLogic::PROG_EXPERIENCE, ['Global Careers in Germany']), true) ? 'Experience (years)' : 'Academic %'; ?></span><?php echo e($r['experience_or_score'] ?? '—'); ?></div>
                                    <div><span>Destination</span><?php echo e($r['destination'] ?: '—'); ?></div>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($data['pages'] > 1): ?>
            <nav class="p-3 border-top" aria-label="Pages">
                <ul class="pagination pagination-sm mb-0 flex-wrap">
                    <li class="page-item<?php echo $data['page'] <= 1 ? ' disabled' : ''; ?>"><a class="page-link" href="<?php echo e(url(['page' => $data['page'] - 1])); ?>">&laquo; Prev</a></li>
                    <?php for ($i = max(1, $data['page'] - 3); $i <= min($data['pages'], $data['page'] + 3); $i++): ?>
                        <li class="page-item<?php echo $i === $data['page'] ? ' active' : ''; ?>"><a class="page-link" href="<?php echo e(url(['page' => $i])); ?>"><?php echo $i; ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item<?php echo $data['page'] >= $data['pages'] ? ' disabled' : ''; ?>"><a class="page-link" href="<?php echo e(url(['page' => $data['page'] + 1])); ?>">Next &raquo;</a></li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </main>

    <!-- Update status / remark -->
    <div class="modal fade" id="leadModal" tabindex="-1" aria-labelledby="leadModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="index.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="leadModalTitle">Update lead</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_lead">
                    <input type="hidden" name="csrf" value="<?php echo e(tn_admin_csrf()); ?>">
                    <input type="hidden" name="return" value="<?php echo e(http_build_query($_GET)); ?>">
                    <input type="hidden" name="id" id="leadId">
                    <p class="mb-3"><strong id="leadRef"></strong> &middot; <span id="leadName"></span></p>
                    <label class="form-label fw-semibold" for="leadStatus">Status</label>
                    <select class="form-select mb-3" name="status" id="leadStatus" required>
                        <?php foreach (BusinessLogic::STATUSES as $o): ?><option><?php echo e($o); ?></option><?php endforeach; ?>
                    </select>
                    <label class="form-label fw-semibold" for="leadRemark">Remark</label>
                    <textarea class="form-control" name="remark" id="leadRemark" rows="5" maxlength="<?php echo BusinessLogic::REMARK_MAX; ?>" placeholder="What did the customer say? e.g. Interested in March 2027, will send documents next week."></textarea>
                    <div class="form-text"><span id="leadCount">0</span> / <?php echo BusinessLogic::REMARK_MAX; ?> characters</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-tn"><i class="bi bi-check2 me-1"></i>Save</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // fill the update window from the row's button
        (function () {
            var modal = document.getElementById('leadModal');
            var remark = document.getElementById('leadRemark');
            var count = document.getElementById('leadCount');
            function updateCount() { count.textContent = remark.value.length; }
            remark.addEventListener('input', updateCount);
            modal.addEventListener('show.bs.modal', function (ev) {
                var b = ev.relatedTarget;
                if (!b) { return; }
                document.getElementById('leadId').value = b.getAttribute('data-id');
                document.getElementById('leadRef').textContent = b.getAttribute('data-ref');
                document.getElementById('leadName').textContent = b.getAttribute('data-name');
                document.getElementById('leadStatus').value = b.getAttribute('data-status');
                remark.value = b.getAttribute('data-remark');
                updateCount();
            });
            modal.addEventListener('shown.bs.modal', function () { remark.focus(); });
        })();
    </script>
</body>
</html>

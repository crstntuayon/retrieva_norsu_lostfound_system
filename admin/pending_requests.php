<?php
session_start();
if(!isset($_SESSION['email'])){
    header("Location: ../index.php");
    exit();
}
include '../config/db.php';

/**
 * AJAX POST handler for Approve/Reject actions
 * Expects: item_id (int), item_type ('Lost'|'Found'), action ('Approved'|'Rejected')
 * Returns JSON
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'], $_POST['item_type'], $_POST['action'])) {
    $itemId = intval($_POST['item_id']);
    $itemType = $_POST['item_type'] === 'Found' ? 'Found' : 'Lost'; // sanitize
    $action = ($_POST['action'] === 'Approved') ? 'Approved' : 'Rejected';

    if ($itemType === 'Lost') {
        $stmt = $conn->prepare("UPDATE lost_items SET status = ? WHERE id = ?");
    } else {
        $stmt = $conn->prepare("UPDATE found_items SET status = ? WHERE id = ?");
    }
    $stmt->bind_param("si", $action, $itemId);
    $ok = $stmt->execute();
    header('Content-Type: application/json');
    if ($ok) echo json_encode(['success' => true, 'message' => "Item marked as $action"]);
    else echo json_encode(['success' => false, 'message' => "Database error"]);
    exit;
}

/* ---------------------------
   GET: search & filters
   --------------------------- */
$searchRaw = isset($_GET['search']) ? trim($_GET['search']) : '';
$search = $conn->real_escape_string($searchRaw);
$filterCategory = isset($_GET['category']) ? $_GET['category'] : ''; // Lost|Found or ''
$filterType = isset($_GET['filter_type']) ? $conn->real_escape_string($_GET['filter_type']) : '';

/* helper to build WHERE snippet for both tables */
function build_where($status, $search, $filterType) {
    $clauses = [];
    $clauses[] = "status = '" . $status . "'";
    if ($search !== '') {
        $s = $search;
        $clauses[] = "(item_name LIKE '%$s%' OR description LIKE '%$s%' OR location_lost LIKE '%$s%' OR location_found LIKE '%$s%' OR user_email LIKE '%$s%')";
    }
    if ($filterType !== '') {
        $t = $filterType;
        $clauses[] = "(item_name LIKE '%$t%' OR description LIKE '%$t%')";
    }
    return implode(' AND ', $clauses);
}

/* Fetch combined rows by status */
function fetchItemsByStatus($conn, $status, $search, $filterType) {
    $where = build_where($status, $search, $filterType);
    $q = "
        SELECT 'Lost' AS type, id, item_name, description, location_lost AS location, date_reported AS date, status, image, user_email
        FROM lost_items
        WHERE $where
        UNION
        SELECT 'Found' AS type, id, item_name, description, location_found AS location, date_reported AS date, status, image, user_email
        FROM found_items
        WHERE $where
        ORDER BY date DESC
    ";
    return $conn->query($q);
}

$pendingItems = fetchItemsByStatus($conn, 'Pending', $search, $filterType);
$approvedItems = fetchItemsByStatus($conn, 'Approved', $search, $filterType);
$rejectedItems = fetchItemsByStatus($conn, 'Rejected', $search, $filterType);

/* helper: tag mapping for types (server-side) */
function type_to_tag($type_name) {
    $map = [
        'Phone' => 'Electronics',
        'ID'    => 'Document',
        'Wallet'=> 'Personal',
        'Bag'   => 'Bags',
        'Earphones' => 'Accessories',
    ];
    foreach ($map as $k => $v) {
        if (stripos($type_name, $k) !== false) return $v;
    }
    return 'Other';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Admin • Manage Items</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
  :root{
    --surface: #ffffff;
    --bg: #f6f7fb;
    --on-surface: #102a43;
    --muted: #6b7280;
    --primary: #6750A4;
    --secondary: #625B71;
    --success: #0f9d58;
    --danger: #d14343;
    --radius: 12px;
    --card-shadow: 0 8px 26px rgba(17,24,39,0.06);
  }
  body.dark {
    --surface:#0b1220;
    --bg:#071029;
    --on-surface:#e6eef8;
    --muted:#9aa7bf;
    --primary:#9b8cff;
    --card-shadow: 0 12px 36px rgba(0,0,0,0.5);
  }
  *{box-sizing:border-box}
  body{
    font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
    margin:0; padding:22px; background:var(--bg); color:var(--on-surface); transition: background .25s, color .25s;
  }

  /* Appbar */
  .appbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
  .brand{display:flex;gap:12px;align-items:center}
  .logo{width:52px;height:52px;border-radius:12px;background:linear-gradient(135deg,var(--primary),#7d5fb4);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;box-shadow:var(--card-shadow)}
  .title{font-size:18px;font-weight:700}
  .subtitle{font-size:13px;color:var(--muted)}

  /* search + controls */
  .controls{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px}
  .search{
    display:flex;align-items:center;gap:8px;background:var(--surface);padding:8px 10px;border-radius:12px;box-shadow:var(--card-shadow);min-width:320px
  }
  .search input{border:0;outline:none;background:transparent;padding:8px;color:var(--on-surface);width:280px;font-size:14px}

  .control{background:var(--surface);border:0;padding:10px 12px;border-radius:10px;box-shadow:var(--card-shadow);color:var(--on-surface)}
  .primary-btn{background:linear-gradient(90deg,var(--primary),#7d5fb4);color:#fff;border:0;padding:10px 12px;border-radius:10px;cursor:pointer;box-shadow:var(--card-shadow)}
  .chip{padding:8px 10px;border-radius:999px;border:1px solid rgba(0,0,0,0.05);font-size:13px;color:var(--muted);cursor:pointer;background:transparent}

  /* tabs */
  .tabs{display:flex;gap:8px;margin-left:auto}
  .tab{padding:8px 12px;border-radius:10px;cursor:pointer;background:transparent;color:var(--muted)}
  .tab.active{background:linear-gradient(90deg, rgba(103,80,164,0.12), rgba(125,95,180,0.08));color:var(--primary);font-weight:600;border:1px solid rgba(103,80,164,0.08)}

  /* grid & card */
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px}
  .card{background:var(--surface);border-radius:16px;overflow:hidden;box-shadow:var(--card-shadow);transition:transform .18s ease, box-shadow .18s ease;display:flex;flex-direction:column}
  .card:hover{transform:translateY(-6px)}
  .card-media{width:100%;height:180px;background:#eef2ff;display:flex;align-items:center;justify-content:center;overflow:hidden}
  .card-media img{width:100%;height:100%;object-fit:cover;display:block}
  .card-body{padding:14px 16px;display:flex;flex-direction:column;gap:10px}
  .title{font-weight:700;font-size:1rem;color:var(--on-surface)}
  .desc{color:var(--muted);font-size:13px;line-height:1.35;max-height:54px;overflow:hidden}
  .meta-row{display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap}
  .meta{font-size:13px;color:var(--muted)}
  .pills{display:flex;gap:8px;flex-wrap:wrap}
  .pill{background:linear-gradient(90deg, rgba(103,80,164,0.08), rgba(125,95,180,0.05));padding:6px 10px;border-radius:999px;font-size:12px;color:var(--primary);font-weight:600}
  .badge{padding:6px 10px;border-radius:8px;font-weight:700;font-size:12px}
  .badge.pending{background:#fff7e6;color:#ad5b00}
  .badge.approved{background:#ecfdf5;color:#0f9d58}
  .badge.rejected{background:#fff1f2;color:#c43434}

  .card-info{background:var(--bg);padding:10px;border-radius:10px;font-size:13px;color:var(--muted)}
  .card-actions{display:flex;gap:8px;margin-top:8px}
  .btn-approve{flex:1;background:linear-gradient(90deg,#2ecc71,#21a65b);border:0;color:#fff;padding:10px;border-radius:10px;cursor:pointer}
  .btn-reject{flex:1;background:linear-gradient(90deg,#ff7b7b,#d14343);border:0;color:#fff;padding:10px;border-radius:10px;cursor:pointer}

  /* modal */
  .modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,0.56);display:none;align-items:center;justify-content:center;z-index:200}
  .modal-box{width:94%;max-width:760px;background:var(--surface);border-radius:14px;overflow:hidden;box-shadow:0 20px 50px rgba(2,6,23,0.6);animation:zoomIn .22s ease}
  @keyframes zoomIn{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
  .modal-header img{width:100%;height:320px;object-fit:cover;display:block}
  .modal-content{padding:18px;display:flex;flex-direction:column;gap:12px}
  .modal-title{font-size:1.25rem;font-weight:700}
  .modal-desc{color:var(--muted);line-height:1.45}
  .modal-row{background:var(--bg);padding:12px;border-radius:10px;font-size:14px;color:var(--muted)}
  .modal-actions{display:flex;gap:8px;margin-top:10px}

  /* fade-out animation for remove */
  .fade-out{animation:fadeOutSlide .45s ease forwards}
  @keyframes fadeOutSlide{0%{opacity:1;transform:translateY(0)}100%{opacity:0;transform:translateY(18px)}}

  /* toast */
  .toast{position:fixed;right:20px;bottom:20px;padding:12px 16px;border-radius:10px;color:#fff;display:none;z-index:300}
  .toast.success{background:linear-gradient(90deg,#16a34a,#059669)}
  .toast.error{background:linear-gradient(90deg,#ef4444,#dc2626)}

  /* responsive tweaks */
  @media(max-width:720px){
    .search input{width:140px}
    .grid{grid-template-columns:repeat(auto-fill,minmax(240px,1fr))}
    .card-media{height:160px}
    .modal-header img{height:220px}
  }
</style>
</head>
<body>

  <!-- Appbar -->
  <div class="appbar" role="banner">
    <div class="brand">
      <div class="logo">AD</div>
      <div>
        <div class="title">Admin • Manage Items</div>
        <div class="subtitle">Approve or reject lost & found reports</div>
      </div>
    </div>

    <div style="display:flex;align-items:center;gap:10px">
      <div class="search" role="search" aria-label="Search items">
        <i class="fa fa-magnifying-glass" style="color:var(--muted)"></i>
        <input id="globalSearch" type="search" placeholder="Search items..." value="<?= htmlspecialchars($searchRaw) ?>">
      </div>
      <button id="themeToggle" class="chip" title="Toggle dark mode"><i class="fa fa-moon"></i></button>
    </div>
  </div>

  <!-- Controls -->
  <form id="filterForm" method="GET" style="margin-bottom:14px;">
    <div class="controls">
      <select name="category" class="control">
        <option value="">All categories</option>
        <option value="Lost" <?= $filterCategory==='Lost'?'selected':''; ?>>Lost</option>
        <option value="Found" <?= $filterCategory==='Found'?'selected':''; ?>>Found</option>
      </select>

      <select name="filter_type" class="control">
        <option value="">All types</option>
        <option value="Phone" <?= $filterType==='Phone'?'selected':''; ?>>Phone</option>
        <option value="ID" <?= $filterType==='ID'?'selected':''; ?>>ID</option>
        <option value="Wallet" <?= $filterType==='Wallet'?'selected':''; ?>>Wallet</option>
        <option value="Bag" <?= $filterType==='Bag'?'selected':''; ?>>Bag</option>
        <option value="Earphones" <?= $filterType==='Earphones'?'selected':''; ?>>Earphones</option>
      </select>

      <button type="submit" class="primary-btn">Apply filters</button>

      <div class="tabs" role="tablist" aria-label="Item status tabs">
        <div class="tab active" data-tab="pending">Pending</div>
        <div class="tab" data-tab="approved">Approved</div>
        <div class="tab" data-tab="rejected">Rejected</div>
      </div>
    </div>
  </form>

  <!-- PENDING -->
  <section id="pending" class="tab-panel">
    <div class="grid" id="pendingGrid">
      <?php
      if ($pendingItems && $pendingItems->num_rows > 0) {
          while($r = $pendingItems->fetch_assoc()) {
              // category filter
              if ($filterCategory === 'Lost' && strtolower($r['type']) !== 'lost') continue;
              if ($filterCategory === 'Found' && strtolower($r['type']) !== 'found') continue;

              $img = !empty($r['image']) ? "../uploads/".strtolower($r['type'])."_items/".htmlspecialchars($r['image'], ENT_QUOTES) : '';

              $imgTag = $img ? "<div class='card-media'><img src=\"$img\" alt=\"".htmlspecialchars($r['item_name'], ENT_QUOTES)."\"></div>" : "<div class='card-media'><i class='fa fa-box-open' style='font-size:28px;color:var(--muted)'></i></div>";
              $badge = "<div class='badge pending'>Pending</div>";
              $tag = type_to_tag($r['item_name']);

              // card (clickable opens modal)
              $jsTitle = addslashes($r['item_name']);
              $jsDesc  = addslashes($r['description']);
              $jsImg   = $img ? addslashes($img) : '';
              $jsType  = addslashes($r['type']);
              $jsLoc   = addslashes($r['location']);
              $jsDate  = addslashes($r['date']);
              $jsReporter = addslashes($r['user_email']);
              echo "<article class='card' data-id='{$r['id']}' data-type='{$r['type']}' onclick=\"openModal({
                      id: {$r['id']},
                      img: '{$jsImg}',
                      title: '{$jsTitle}',
                      description: '{$jsDesc}',
                      type: '{$jsType}',
                      location: '{$jsLoc}',
                      date: '{$jsDate}',
                      reporter: '{$jsReporter}',
                      status: 'Pending'
                    })\">
                      $imgTag
                      <div class='card-body'>
                        <div class='meta-row'>
                          <div>
                            <div class='title'>".htmlspecialchars($r['item_name'])."</div>
                            <div class='desc'>".htmlspecialchars($r['description'] ? (strlen($r['description'])>140?substr($r['description'],0,137).'...':$r['description']) : 'No description')."</div>
                          </div>
                          <div style='text-align:right'>
                            <div class='meta'>".htmlspecialchars($r['date'])."</div>
                            $badge
                          </div>
                        </div>

                        <div class='meta-row'>
                          <div class='pills'><span class='pill'>".htmlspecialchars($tag)."</span></div>
                          <div class='meta'>Location: <strong>".htmlspecialchars($r['location'])."</strong></div>
                        </div>

                        <div class='card-info'>
                          <div class='meta'><strong>Type:</strong> ".htmlspecialchars($r['type'])."</div>
                          <div class='meta'><strong>Reported by:</strong> ".htmlspecialchars($r['user_email'])."</div>
                        </div>

                        <div class='card-actions'>
                          <button class='btn-approve' onclick=\"event.stopPropagation(); updateStatus({$r['id']},'".htmlspecialchars($r['type'],ENT_QUOTES)."','Approved')\"><i class='fa fa-check' style='margin-right:8px'></i>Approve</button>
                          <button class='btn-reject' onclick=\"event.stopPropagation(); updateStatus({$r['id']},'".htmlspecialchars($r['type'],ENT_QUOTES)."','Rejected')\"><i class='fa fa-xmark' style='margin-right:8px'></i>Reject</button>
                        </div>
                      </div>
                    </article>";
          }
      } else {
          echo "<div style='grid-column:1/-1;text-align:center;color:var(--muted)'>No pending items found.</div>";
      }
      ?>
    </div>
  </section>

  <!-- APPROVED -->
  <section id="approved" class="tab-panel" style="display:none">
    <div class="grid" id="approvedGrid">
      <?php
      if ($approvedItems && $approvedItems->num_rows > 0) {
        while($r = $approvedItems->fetch_assoc()) {
            if ($filterCategory === 'Lost' && strtolower($r['type']) !== 'lost') continue;
            if ($filterCategory === 'Found' && strtolower($r['type']) !== 'found') continue;

           $img = !empty($r['image']) ? "../uploads/".strtolower($r['type'])."_items/".htmlspecialchars($r['image'], ENT_QUOTES) : '';

            $imgTag = $img ? "<div class='card-media'><img src=\"$img\" alt=\"".htmlspecialchars($r['item_name'], ENT_QUOTES)."\"></div>" : "<div class='card-media'><i class='fa fa-box-open' style='font-size:28px;color:var(--muted)'></i></div>";
            $badge = "<div class='badge approved'>Approved</div>";
            $tag = type_to_tag($r['item_name']);

            $jsTitle = addslashes($r['item_name']);
            $jsDesc  = addslashes($r['description']);
            $jsImg   = $img ? addslashes($img) : '';
            echo "<article class='card' data-id='{$r['id']}' data-type='{$r['type']}' onclick=\"openModal({
                    id: {$r['id']},
                    img: '{$jsImg}',
                    title: '{$jsTitle}',
                    description: '{$jsDesc}',
                    type: '".addslashes($r['type'])."',
                    location: '".addslashes($r['location'])."',
                    date: '".addslashes($r['date'])."',
                    reporter: '".addslashes($r['user_email'])."',
                    status: 'Approved'
                  })\">
                    $imgTag
                    <div class='card-body'>
                      <div class='meta-row'>
                        <div>
                          <div class='title'>".htmlspecialchars($r['item_name'])."</div>
                          <div class='desc'>".htmlspecialchars($r['description'] ? (strlen($r['description'])>140?substr($r['description'],0,137).'...':$r['description']) : 'No description')."</div>
                        </div>
                        <div style='text-align:right'>
                          <div class='meta'>".htmlspecialchars($r['date'])."</div>
                          $badge
                        </div>
                      </div>

                      <div class='meta-row'>
                        <div class='pills'><span class='pill'>".htmlspecialchars($tag)."</span></div>
                        <div class='meta'>Location: <strong>".htmlspecialchars($r['location'])."</strong></div>
                      </div>

                      <div class='card-info'>
                        <div class='meta'><strong>Type:</strong> ".htmlspecialchars($r['type'])."</div>
                        <div class='meta'><strong>Reported by:</strong> ".htmlspecialchars($r['user_email'])."</div>
                      </div>
                    </div>
                  </article>";
        }
      } else {
          echo "<div style='grid-column:1/-1;text-align:center;color:var(--muted)'>No approved items found.</div>";
      }
      ?>
    </div>
  </section>

  <!-- REJECTED -->
  <section id="rejected" class="tab-panel" style="display:none">
    <div class="grid" id="rejectedGrid">
      <?php
      if ($rejectedItems && $rejectedItems->num_rows > 0) {
        while($r = $rejectedItems->fetch_assoc()) {
            if ($filterCategory === 'Lost' && strtolower($r['type']) !== 'lost') continue;
            if ($filterCategory === 'Found' && strtolower($r['type']) !== 'found') continue;

           $img = !empty($r['image']) ? "../uploads/".strtolower($r['type'])."_items/".htmlspecialchars($r['image'], ENT_QUOTES) : '';

            $imgTag = $img ? "<div class='card-media'><img src=\"$img\" alt=\"".htmlspecialchars($r['item_name'], ENT_QUOTES)."\"></div>" : "<div class='card-media'><i class='fa fa-box-open' style='font-size:28px;color:var(--muted)'></i></div>";
            $badge = "<div class='badge rejected'>Rejected</div>";
            $tag = type_to_tag($r['item_name']);

            $jsTitle = addslashes($r['item_name']);
            $jsDesc  = addslashes($r['description']);
            $jsImg   = $img ? addslashes($img) : '';
            echo "<article class='card' data-id='{$r['id']}' data-type='{$r['type']}' onclick=\"openModal({
                    id: {$r['id']},
                    img: '{$jsImg}',
                    title: '{$jsTitle}',
                    description: '{$jsDesc}',
                    type: '".addslashes($r['type'])."',
                    location: '".addslashes($r['location'])."',
                    date: '".addslashes($r['date'])."',
                    reporter: '".addslashes($r['user_email'])."',
                    status: 'Rejected'
                  })\">
                    $imgTag
                    <div class='card-body'>
                      <div class='meta-row'>
                        <div>
                          <div class='title'>".htmlspecialchars($r['item_name'])."</div>
                          <div class='desc'>".htmlspecialchars($r['description'] ? (strlen($r['description'])>140?substr($r['description'],0,137).'...':$r['description']) : 'No description')."</div>
                        </div>
                        <div style='text-align:right'>
                          <div class='meta'>".htmlspecialchars($r['date'])."</div>
                          $badge
                        </div>
                      </div>

                      <div class='meta-row'>
                        <div class='pills'><span class='pill'>".htmlspecialchars($tag)."</span></div>
                        <div class='meta'>Location: <strong>".htmlspecialchars($r['location'])."</strong></div>
                      </div>

                      <div class='card-info'>
                        <div class='meta'><strong>Type:</strong> ".htmlspecialchars($r['type'])."</div>
                        <div class='meta'><strong>Reported by:</strong> ".htmlspecialchars($r['user_email'])."</div>
                      </div>
                    </div>
                  </article>";
        }
      } else {
          echo "<div style='grid-column:1/-1;text-align:center;color:var(--muted)'>No rejected items found.</div>";
      }
      ?>
    </div>
  </section>

  <div class="footer" style="margin-top:18px;text-align:center;color:var(--muted)">© <?= date("Y") ?> Lost & Found — Admin Panel</div>

  <!-- Modal (hidden by default) -->
  <div class="modal-backdrop" id="modal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle" aria-describedby="modalDesc">
      <div class="modal-header"><img id="modalImage" src="" alt=""></div>
      <div class="modal-content">
        <div class="modal-title" id="modalTitle"></div>
        <div class="modal-desc" id="modalDesc"></div>

        <div class="modal-row">
          <div><strong>Type:</strong> <span id="modalType"></span></div>
          <div><strong>Location:</strong> <span id="modalLocation"></span></div>
          <div><strong>Date:</strong> <span id="modalDate"></span></div>
          <div><strong>Reporter:</strong> <span id="modalReporter"></span></div>
        </div>

        <div class="modal-actions" id="modalActions"></div>

        <button class="primary-btn" onclick="closeModal()" style="margin-top:6px;">Close</button>
      </div>
    </div>
  </div>

  <div id="toast" class="toast" role="status" aria-live="polite"></div>

<script>
  /* Theme */
  const themeToggle = document.getElementById('themeToggle');
  const body = document.body;
  if (localStorage.getItem('theme') === 'dark') body.classList.add('dark');
  function updateThemeIcon(){ themeToggle.innerHTML = body.classList.contains('dark') ? '<i class=\"fa fa-sun\"></i>' : '<i class=\"fa fa-moon\"></i>'; }
  updateThemeIcon();
  themeToggle.addEventListener('click', () => { body.classList.toggle('dark'); localStorage.setItem('theme', body.classList.contains('dark') ? 'dark' : 'light'); updateThemeIcon(); });

  /* Tabs behavior */
  const tabs = document.querySelectorAll('.tab');
  tabs.forEach(t => t.addEventListener('click', () => {
    tabs.forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    const target = t.dataset.tab;
    document.querySelectorAll('.tab-panel').forEach(p => p.style.display='none');
    document.getElementById(target).style.display='block';
    applyClientSearch();
  }));

  /* Toast */
  const toastEl = document.getElementById('toast');
  function toast(msg, success=true){
    toastEl.textContent = msg;
    toastEl.className = 'toast ' + (success ? 'success' : 'error');
    toastEl.style.display = 'block';
    setTimeout(()=> toastEl.style.display='none', 3000);
  }

  /* AJAX update */
  async function updateStatus(id, type, action){
    try {
      const form = new URLSearchParams();
      form.append('item_id', id);
      form.append('item_type', type);
      form.append('action', action);
      const res = await fetch('', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: form.toString()
      });
      const data = await res.json();
      if (data.success) {
        toast(data.message, true);
        const card = document.querySelector(`[data-id='${id}']`);
        if (card) {
          card.classList.add('fade-out');
          setTimeout(()=> card.remove(), 420);
        }
      } else {
        toast(data.message || 'Error', false);
      }
    } catch(e) {
      toast('Network error', false);
    }
  }

  /* Modal */
  const modal = document.getElementById('modal');
  function openModal(item) {
    document.getElementById('modalImage').src = item.img || '';
    document.getElementById('modalTitle').textContent = item.title || '';
    document.getElementById('modalDesc').textContent = item.description || 'No description';
    document.getElementById('modalType').textContent = item.type || '';
    document.getElementById('modalLocation').textContent = item.location || '';
    document.getElementById('modalDate').textContent = item.date || '';
    document.getElementById('modalReporter').textContent = item.reporter || '';
    const actions = document.getElementById('modalActions');
    actions.innerHTML = '';
    if (item.status === 'Pending') {
      actions.innerHTML = `<button class="btn-approve" onclick="modalUpdate(${item.id}, '${item.type}', 'Approved')"><i class="fa fa-check" style="margin-right:8px"></i>Approve</button>
                           <button class="btn-reject" onclick="modalUpdate(${item.id}, '${item.type}', 'Rejected')"><i class="fa fa-xmark" style="margin-right:8px"></i>Reject</button>`;
    }
    modal.style.display = 'flex';
  }
  function closeModal() { modal.style.display = 'none'; }

  function modalUpdate(id, type, action){
    updateStatus(id, type, action);
    const card = document.querySelector(`[data-id='${id}']`);
    if (card) {
      card.classList.add('fade-out');
      setTimeout(()=> card.remove(), 420);
    }
    closeModal();
  }

  /* Client-side search (real-time) */
  const globalSearch = document.getElementById('globalSearch');
  globalSearch.addEventListener('input', applyClientSearch);

  function applyClientSearch(){
    const q = globalSearch.value.trim().toLowerCase();
    const activeTab = document.querySelector('.tab.active').dataset.tab;
    const grid = document.getElementById(activeTab + 'Grid');
    if(!grid) return;
    grid.querySelectorAll('.card').forEach(card => {
      const title = (card.querySelector('.title')?.textContent || '').toLowerCase();
      const desc = (card.querySelector('.desc')?.textContent || '').toLowerCase();
      const meta = Array.from(card.querySelectorAll('.meta')).map(n => n.textContent.toLowerCase()).join(' ');
      const combined = (title + ' ' + desc + ' ' + meta).replace(/\s+/g,' ');
      card.style.display = (q === '' || combined.includes(q)) ? '' : 'none';
    });
  }

  if(globalSearch.value.trim() !== '') applyClientSearch();

  /* close modal on backdrop click or ESC */
  modal.addEventListener('click', (e)=>{ if(e.target === modal) closeModal(); });
  document.addEventListener('keydown', (e)=> { if(e.key === 'Escape') closeModal(); });

 // Save active tab to localStorage before submitting filters
  const filterForm = document.getElementById('filterForm');
  filterForm.addEventListener('submit', () => {
    const activeTab = document.querySelector('.tab.active')?.dataset.tab || 'pending';
    localStorage.setItem('lastActiveTab', activeTab);
  });

  // On page load, restore tab
  window.addEventListener('DOMContentLoaded', () => {
    const lastTab = localStorage.getItem('lastActiveTab');
    if(lastTab){
      tabs.forEach(t => t.classList.remove('active'));
      const targetTab = document.querySelector(`.tab[data-tab='${lastTab}']`);
      if(targetTab) targetTab.classList.add('active');

      document.querySelectorAll('.tab-panel').forEach(p => p.style.display='none');
      const panel = document.getElementById(lastTab);
      if(panel) panel.style.display = 'block';
    }
  });
</script>
</body>
</html>

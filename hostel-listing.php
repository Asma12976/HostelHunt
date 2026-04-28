<?php
/* ══════════════════════════════════════════════════════════
   HostelHunt — Hostel Listing Page
   All hostel data is fetched dynamically from the database.
   Requires: db_connection.php  (provides $conn — MySQLi)
   ══════════════════════════════════════════════════════════ */
require_once 'db_connection.php';

/* ── Fetch everything in 6 flat queries (no N+1) ────────── */
$hostels = $conn->query(
    "SELECT * FROM hostels ORDER BY id ASC"
)->fetch_all(MYSQLI_ASSOC);

// Pre-index related rows by hostel_id
$allImages = $allRooms = $allFacilities = $allStaff = $allContacts = [];

foreach ($conn->query("SELECT * FROM hostel_images")->fetch_all(MYSQLI_ASSOC) as $r)
    $allImages[$r['hostel_id']][] = $r;

foreach ($conn->query("SELECT * FROM rooms ORDER BY id")->fetch_all(MYSQLI_ASSOC) as $r)
    $allRooms[$r['hostel_id']][] = $r;

foreach ($conn->query("SELECT * FROM hostel_facilities ORDER BY id")->fetch_all(MYSQLI_ASSOC) as $r)
    $allFacilities[$r['hostel_id']][] = $r;

foreach ($conn->query("SELECT * FROM staff ORDER BY id")->fetch_all(MYSQLI_ASSOC) as $r)
    $allStaff[$r['hostel_id']][] = $r;

foreach ($conn->query("SELECT * FROM hostel_contacts")->fetch_all(MYSQLI_ASSOC) as $r)
    $allContacts[$r['hostel_id']] = $r;

/* ── SVG icon lookup for facilities ─────────────────────── */
function facilityIcon(string $k): string {
    static $map = [
        'wifi'         => '<path d="M5 12.55a11 11 0 0114.08 0M1.42 9a16 16 0 0121.16 0M8.53 16.11a6 6 0 016.95 0M12 20h.01"/>',
        'kitchen'      => '<path d="M3 11l19-9-9 19-2-8-8-2z"/>',
        'laundry'      => '<circle cx="12" cy="12" r="10"/><path d="M8.56 2.75c4.37 6.03 6.02 9.42 8.03 17.72m2.54-15.38c-3.72 4.35-8.94 5.66-16.88 5.85m19.5 1.9c-3.5-.93-6.63-.82-8.94 0-2.58.92-5.01 2.86-7.44 6.32"/>',
        'parking'      => '<rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 3v5h-7V8zM1 16l4-4"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'gym'          => '<path d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 1v3M10 1v3M14 1v3"/>',
        'lockers'      => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>',
        'ac'           => '<path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>',
        'hotwater'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'pool'         => '<path d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>',
        'breakfast'    => '<path d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 1v3M10 1v3M14 1v3"/>',
        'airport_drop' => '<rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 3v5h-7V8zM1 16l4-4"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'ups'          => '<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>',
        'generator'    => '<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>',
        'study_room'   => '<path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
        'chai'         => '<path d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 1v3M10 1v3M14 1v3"/>',
    ];
    $paths = $map[$k] ?? '<circle cx="12" cy="12" r="10"/>';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">' . $paths . '</svg>';
}


/* ── Star rating renderer ────────────────────────────────── */
function renderStars(float $rating): string {
    $html = '';
    for ($i = 1; $i <= 5; $i++)
        $html .= '<span class="' . ($i <= round($rating) ? 'star' : 'star empty') . '">★</span>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>KarachiStay — Hostel Listings</title>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Teko:wght@600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
  :root {
    --navy: #0a1628;
    --navy-mid: #132040;
    --navy-light: #1e3060;
    --navy-soft: #243a72;
    --white: #ffffff;
    --off-white: #f4f6fa;
    --yellow: #f5c518;
    --yellow-light: #fff7d6;
    --yellow-dark: #c49a00;
    --gray-light: #e8ecf4;
    --gray-mid: #9aa3b8;
    --text-dark: #0a1628;
    --text-muted: #5a6580;
    --radius: 16px;
    --radius-sm: 10px;
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }

  html, body { height: 100%; }
  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--off-white);
    color: var(--text-dark);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
  }

  .page-content { flex: 1 0 auto; display: flex; flex-direction: column; }

  footer { flex-shrink: 0; width: 100%; margin: 0; padding: 0; display: block; }

  /* ── HERO SLIDESHOW ── */
  .hero { position: relative; height: 520px; overflow: hidden; }
  .slide { position: absolute; inset: 0; opacity: 0; transition: opacity 1.2s ease; background-size: cover; background-position: center; }
  .slide.active { opacity: 1; }
  .slide::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(10,22,40,0.45) 0%, rgba(10,22,40,0.72) 60%, rgba(10,22,40,0.9) 100%); }
  .slide-1 { background-image: url('https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=1400&q=85'); }
  .slide-2 { background-image: url('https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=1400&q=85'); }
  .slide-3 { background-image: url('https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=1400&q=85'); }
  .slide-4 { background-image: url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1400&q=85'); }

  .hero-content { position: absolute; inset: 0; z-index: 10; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2rem; text-align: center; }
  .hero-eyebrow { display: inline-flex; align-items: center; gap: 8px; background: rgba(245,197,24,0.15); border: 1px solid rgba(245,197,24,0.4); color: var(--yellow); font-size: 0.75rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; padding: 6px 18px; border-radius: 30px; margin-bottom: 1.2rem; animation: fadeUp 0.8s ease 0.2s both; }
  .hero-eyebrow-dot { width: 6px; height: 6px; background: var(--yellow); border-radius: 50%; animation: pulse 2s infinite; }
  @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.5;transform:scale(0.7)} }

  .hero-title { font-family: 'Playfair Display', serif; font-size: 3.4rem; color: var(--white); line-height: 1.1; margin-bottom: 1rem; animation: fadeUp 0.8s ease 0.4s both; max-width: 700px; }
  .hero-title em { font-style: normal; color: var(--yellow); position: relative; }
  .hero-title em::after { content: ''; position: absolute; bottom: 2px; left: 0; right: 0; height: 3px; background: var(--yellow); border-radius: 2px; opacity: 0.5; }
  .hero-sub { color: rgba(255,255,255,0.7); font-size: 1.05rem; margin-bottom: 2rem; animation: fadeUp 0.8s ease 0.55s both; max-width: 480px; line-height: 1.6; }
  .hero-stats { display: flex; gap: 2.5rem; margin-bottom: 2.2rem; animation: fadeUp 0.8s ease 0.7s both; }
  .hero-stat { text-align: center; }
  .hero-stat-num { font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--yellow); font-weight: 700; line-height: 1; }
  .hero-stat-label { font-size: 0.72rem; color: rgba(255,255,255,0.55); letter-spacing: 0.5px; margin-top: 4px; }
  .hero-divider { width: 1px; background: rgba(255,255,255,0.15); height: 40px; align-self: center; }

  .filter-bar { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; animation: fadeUp 0.8s ease 0.85s both; }
  .filter-btn { background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.18); color: rgba(255,255,255,0.85); padding: 8px 20px; border-radius: 30px; font-size: 0.82rem; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.25s; backdrop-filter: blur(6px); }
  .filter-btn:hover, .filter-btn.active { background: var(--yellow); color: var(--navy); border-color: var(--yellow); font-weight: 600; }

  .slide-dots { position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 11; display: flex; gap: 8px; }
  .slide-dot { width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.35); border: none; cursor: pointer; transition: all 0.3s; padding: 0; }
  .slide-dot.active { background: var(--yellow); width: 24px; border-radius: 4px; }

  @keyframes fadeUp { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }

  /* ── LISTINGS ── */
  .listings { width: 100%; margin: 2.5rem 0; padding: 0 2rem; display: flex; flex-direction: column; gap: 2rem; }

  /* ── HOSTEL CARD ── */
  .hostel-card { background: var(--white); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--gray-light); transition: box-shadow 0.25s; }
  .hostel-card:hover { box-shadow: 0 8px 32px rgba(10,22,40,0.1); }

  .card-header { display: grid; grid-template-columns: 1fr 320px; min-height: 200px; }
  .card-info { padding: 1.6rem 1.8rem; display: flex; flex-direction: column; gap: 0.7rem; background: var(--navy); position: relative; }
  .hostel-name { font-family: 'Playfair Display', serif; font-size: 1.5rem; color: var(--white); line-height: 1.2; }
  .hostel-area { display: flex; align-items: center; gap: 6px; color: var(--yellow); font-size: 0.83rem; font-weight: 500; }
  .hostel-area svg { width: 13px; height: 13px; fill: var(--yellow); }
  .hostel-rating { display: flex; align-items: center; gap: 6px; }
  .stars { display: flex; gap: 2px; }
  .star { color: var(--yellow); font-size: 13px; }
  .star.empty { color: rgba(255,255,255,0.2); }
  .rating-num { font-size: 0.82rem; color: var(--gray-mid); }
  .price-range { margin-top: auto; display: flex; align-items: baseline; gap: 6px; }
  .price-label { font-size: 0.75rem; color: var(--gray-mid); }
  .price-val { font-size: 1.1rem; font-weight: 600; color: var(--yellow); }
  .card-image { position: relative; overflow: hidden; }
  .card-image img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .card-image .img-overlay { position: absolute; inset: 0; background: linear-gradient(to left, transparent 60%, rgba(10,22,40,0.3)); pointer-events: none; }
  .verified-badge { position: absolute; top: 12px; right: 12px; background: var(--yellow); color: var(--navy); font-size: 0.7rem; font-weight: 700; padding: 4px 10px; border-radius: 12px; letter-spacing: 0.4px; }

  /* ── TAB BUTTONS ── */
  .tab-row { display: flex; border-top: 1px solid var(--gray-light); background: var(--off-white); }
  .tab-btn { flex: 1; padding: 13px; border: none; background: transparent; font-family: 'DM Sans', sans-serif; font-size: 0.85rem; font-weight: 500; color: var(--text-muted); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; position: relative; transition: all 0.2s; border-right: 1px solid var(--gray-light); }
  .tab-btn:last-child { border-right: none; }
  .tab-btn:hover { background: var(--gray-light); color: var(--navy); }
  .tab-btn.active { background: var(--white); color: var(--navy); font-weight: 600; }
  .tab-btn.active::after { content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 3px; background: var(--yellow); border-radius: 2px 2px 0 0; }
  .tab-icon { width: 16px; height: 16px; flex-shrink: 0; opacity: 0.7; }
  .tab-btn.active .tab-icon { opacity: 1; }
  .tab-count { background: var(--navy); color: var(--yellow); font-size: 0.7rem; font-weight: 700; padding: 2px 7px; border-radius: 10px; }
  .tab-btn.active .tab-count { background: var(--yellow); color: var(--navy); }

  /* ── PANEL ── */
  .panel { display: none; background: var(--white); padding: 1.5rem 1.8rem 1.8rem; border-top: 1px solid var(--gray-light); animation: slideDown 0.3s ease; }
  .panel.open { display: block; }
  @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

  /* ── ROOMS PANEL ── */
  .room-type-tabs { display: flex; gap: 8px; margin-bottom: 1.2rem; flex-wrap: wrap; }
  .rtype-btn { padding: 7px 16px; border-radius: 25px; border: 1.5px solid var(--gray-light); background: transparent; font-family: 'DM Sans', sans-serif; font-size: 0.82rem; font-weight: 500; color: var(--text-muted); cursor: pointer; transition: all 0.18s; }
  .rtype-btn:hover { border-color: var(--navy); color: var(--navy); }
  .rtype-btn.active { background: var(--navy); color: var(--white); border-color: var(--navy); }
  .rooms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px; }
  .room-card { border-radius: var(--radius-sm); overflow: hidden; border: 1.5px solid var(--gray-light); cursor: pointer; transition: all 0.2s; }
  .room-card:hover { border-color: var(--yellow); transform: translateY(-2px); box-shadow: 0 6px 16px rgba(10,22,40,0.1); }
  .room-card img { width: 100%; height: 120px; object-fit: cover; display: block; }
  .room-card-body { padding: 10px 12px; }
  .room-card-name { font-size: 0.83rem; font-weight: 600; color: var(--navy); }
  .room-card-price { font-size: 0.78rem; color: var(--text-muted); margin-top: 3px; }
  .room-card-price strong { color: var(--yellow-dark); font-weight: 600; }
  .room-vip-label { display: inline-block; background: var(--yellow-light); color: var(--yellow-dark); font-size: 0.68rem; font-weight: 700; padding: 2px 7px; border-radius: 6px; margin-top: 5px; }
  .room-normal-label { display: inline-block; background: var(--gray-light); color: var(--text-muted); font-size: 0.68rem; font-weight: 600; padding: 2px 7px; border-radius: 6px; margin-top: 5px; }

  /* ── SERVICES PANEL ── */
  .services-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
  .service-item { background: var(--off-white); border: 1px solid var(--gray-light); border-radius: var(--radius-sm); padding: 16px 12px 14px; text-align: center; transition: all 0.18s; position: relative; }
  .service-item:hover { background: var(--yellow-light); border-color: var(--yellow); }
  .svc-icon { width: 36px; height: 36px; background: var(--white); border: 1px solid var(--gray-light); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; transition: all 0.18s; }
  .service-item:hover .svc-icon { background: var(--yellow); border-color: var(--yellow); }
  .service-item:hover .svc-icon svg { stroke: var(--navy); }
  .svc-icon svg { width: 17px; height: 17px; stroke: var(--navy-light); transition: stroke 0.18s; }
  .service-name { font-size: 0.8rem; font-weight: 600; color: var(--navy); }
  .service-detail { font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; }

  /* ── STAFF PANEL ── */
  .staff-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
  .staff-card { border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--gray-light); text-align: center; transition: all 0.2s; }
  .staff-card:hover { box-shadow: 0 4px 16px rgba(10,22,40,0.1); border-color: var(--navy-soft); }
  .staff-card img { width: 100%; height: 130px; object-fit: cover; display: block; }
  .staff-body { padding: 10px 12px 14px; }
  .staff-name { font-size: 0.85rem; font-weight: 600; color: var(--navy); }
  .staff-role { font-size: 0.74rem; color: var(--text-muted); margin-top: 3px; }
  .staff-available-dot { display: inline-flex; align-items: center; gap: 5px; font-size: 0.7rem; color: #22c55e; font-weight: 600; margin-top: 6px; }
  .staff-available-dot::before { content: ''; display: inline-block; width: 6px; height: 6px; background: #22c55e; border-radius: 50%; }

  /* ── CONTACT PANEL ── */
  .contact-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; }
  .contact-item { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; background: var(--off-white); border-radius: var(--radius-sm); border: 1px solid var(--gray-light); }
  .contact-icon { font-size: 18px; flex-shrink: 0; margin-top: 1px; }
  .contact-label { font-size: 0.72rem; color: var(--text-muted); font-weight: 500; }
  .contact-val { font-size: 0.85rem; font-weight: 600; color: var(--navy); margin-top: 2px; }
  .book-btn { margin-top: 1.2rem; background: var(--navy); color: var(--white); border: none; padding: 12px 28px; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
  .book-btn:hover { background: var(--yellow); color: var(--navy); }
  .book-btn::after { content: '→'; }

  /* ── ROOM MODAL ── */
  .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(10,22,40,0.7); z-index: 999; align-items: center; justify-content: center; padding: 1rem; }
  .modal-overlay.open { display: flex; }
  .modal-box { background: var(--white); border-radius: var(--radius); max-width: 520px; width: 100%; overflow: hidden; animation: popIn 0.2s ease; }
  @keyframes popIn { from { transform: scale(0.92); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  .modal-header { background: var(--navy); padding: 1.2rem 1.5rem; display: flex; align-items: center; justify-content: space-between; }
  .modal-title { font-family: 'Playfair Display', serif; font-size: 1.2rem; color: var(--white); }
  .modal-close { background: rgba(255,255,255,0.1); border: none; color: var(--white); width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-size: 1rem; display: flex; align-items: center; justify-content: center; transition: background 0.15s; }
  .modal-close:hover { background: var(--yellow); color: var(--navy); }
  .modal-img { width: 100%; height: 200px; object-fit: cover; }
  .modal-body { padding: 1.4rem 1.5rem; }
  .modal-type-select { display: flex; gap: 8px; margin-bottom: 1rem; flex-wrap: wrap; }
  .mtype-btn { flex: 1; min-width: 110px; padding: 10px 8px; border-radius: var(--radius-sm); border: 1.5px solid var(--gray-light); background: var(--off-white); font-family: 'DM Sans', sans-serif; font-size: 0.82rem; font-weight: 500; color: var(--text-muted); cursor: pointer; text-align: center; transition: all 0.18s; }
  .mtype-btn:hover { border-color: var(--navy); color: var(--navy); background: var(--white); }
  .mtype-btn.active { border-color: var(--navy); background: var(--navy); color: var(--white); }
  .category-select { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 0.8rem; }
  .cat-btn { padding: 10px; border-radius: var(--radius-sm); border: 1.5px solid var(--gray-light); background: var(--off-white); font-family: 'DM Sans', sans-serif; font-size: 0.82rem; font-weight: 500; cursor: pointer; text-align: center; transition: all 0.18s; }
  .cat-btn.vip { border-color: var(--yellow); background: var(--yellow-light); color: var(--yellow-dark); font-weight: 700; }
  .cat-btn.normal { color: var(--text-muted); }
  .cat-btn:hover { box-shadow: 0 2px 10px rgba(10,22,40,0.12); }
  .cat-btn.active.vip { background: var(--yellow); color: var(--navy); }
  .cat-btn.active.normal { background: var(--navy); color: var(--white); border-color: var(--navy); }
  .price-display { margin-top: 1.2rem; padding: 1rem; background: var(--off-white); border-radius: var(--radius-sm); border: 1px solid var(--gray-light); display: none; }
  .price-display.show { display: block; }
  .price-display-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
  .price-display-label { font-size: 0.82rem; color: var(--text-muted); }
  .price-display-val { font-size: 1.1rem; font-weight: 700; color: var(--navy); }
  .price-per { font-size: 0.7rem; color: var(--text-muted); }
  .modal-book-btn { width: 100%; margin-top: 1rem; background: var(--navy); color: var(--white); border: none; padding: 13px; border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.2s; }
  .modal-book-btn:hover { background: var(--yellow); color: var(--navy); }

  .section-label { font-size: 0.72rem; font-weight: 700; color: var(--text-muted); letter-spacing: 1px; text-transform: uppercase; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
  .section-label::after { content: ''; flex: 1; height: 1px; background: var(--gray-light); }

  /* ── FOOTER ── */
  .footer-curve { width: 100%; margin: 0; padding: 0; display: block; }
  .footer-body { width: 100%; margin: 0; padding: 40px 0 24px 0; }

  @media (max-width: 700px) {
    .card-header { grid-template-columns: 1fr; }
    .card-image { height: 180px; }
    .hero-title { font-size: 1.7rem; }
  }
</style>
</head>
<body>

<div class="page-content">

  <div class="top-bar">
    <div class="container">
      <div class="top-left">
        <div class="social-icons">
          <a href="https://www.facebook.com"><i class="fab fa-facebook-f"></i></a>
                    <a href="http://www.linkedin.com/"><i class="fab fa-linkedin-in"></i></a>
                    <a href="https://www.google.com"><i class="fab fa-google-plus-g"></i></a>
                </div>
                <span class="v-divider">|</span>
                <a href="https://mail.google.com" class="email">contact@pkhostels.com</a>
            </div>
      <div class="top-right">
        <a href="login.php" class="auth-btn">Login</a>
        <a href="signup.php" class="auth-btn">Sign Up</a>
      </div>
    </div>
  </div>

  <nav class="nav-bar">
    <div class="container">
      <div class="logo">
        <a href="#" class="logo-text">
          <img src="images/logo-removebg-preview.png" alt="Hostel Logo" class="logo-icon-img">
          HostelHunt
        </a>
      </div>
      <ul class="nav-links">
        <li><a href="index.php">HOME</a></li>
        <li><a href="hostel-listing.php">HOSTEL LISTING</a></li>
        <li><a href="contact_us.php">CONTACT US</a></li>
        <li><a href="about_us.php">ABOUT US</a></li>
      </ul>
    </div>
    <hr class="header-bottom-line">
  </nav>

  <!-- ── HERO ─────────────────────────────────────────────── -->
  <div class="hero">
    <div class="slide slide-1 active"></div>
    <div class="slide slide-2"></div>
    <div class="slide slide-3"></div>
    <div class="slide slide-4"></div>

    <div class="hero-content">
      <div class="hero-eyebrow"><div class="hero-eyebrow-dot"></div> Karachi's #1 Hostel Directory</div>
      <h1 class="hero-title">Your Home Away<br>From <em>Home</em></h1>
      <p class="hero-sub">Discover verified, affordable hostels across every neighbourhood in Karachi — from beachside Clifton to student-friendly Gulshan.</p>
      <div class="hero-stats">
        <div class="hero-stat"><div class="hero-stat-num"><?= count($hostels) ?>+</div><div class="hero-stat-label">Verified Hostels</div></div>
        <div class="hero-divider"></div>
        <div class="hero-stat"><div class="hero-stat-num">6</div><div class="hero-stat-label">City Areas</div></div>
        <div class="hero-divider"></div>
        <div class="hero-stat"><div class="hero-stat-num">1.2k</div><div class="hero-stat-label">Happy Guests</div></div>
      </div>
      <div class="filter-bar">
        <button class="filter-btn active" onclick="filterHostels('all',this)">All Areas</button>
        <button class="filter-btn" onclick="filterHostels('clifton',this)">Clifton</button>
        <button class="filter-btn" onclick="filterHostels('defence',this)">Defence</button>
        <button class="filter-btn" onclick="filterHostels('gulshan',this)">Gulshan</button>
        <button class="filter-btn" onclick="filterHostels('saddar',this)">Saddar</button>
        <button class="filter-btn" onclick="filterHostels('north',this)">North Karachi</button>
      </div>
    </div>

    <div class="slide-dots">
      <button class="slide-dot active" onclick="goSlide(0)"></button>
      <button class="slide-dot" onclick="goSlide(1)"></button>
      <button class="slide-dot" onclick="goSlide(2)"></button>
      <button class="slide-dot" onclick="goSlide(3)"></button>
    </div>
  </div>

  <!-- ── LISTINGS (dynamically rendered from DB) ───────── -->
  <div class="listings" id="listings">

  <?php foreach ($hostels as $h):
    $hid        = (int) $h['id'];
    $rooms      = $allRooms[$hid]      ?? [];
    $facilities = $allFacilities[$hid] ?? [];
    $staffList  = $allStaff[$hid]      ?? [];
    $contact    = $allContacts[$hid]   ?? [];

    // Main card image (is_main = 1)
    $mainImg = '';
    foreach ($allImages[$hid] ?? [] as $img)
        if ($img['is_main']) { $mainImg = $img['image_url']; break; }

    // Tab badge counts from live data
    $roomCount     = count($rooms);
    $facilityCount = count($facilities);
    $staffCount    = count($staffList);

    // Which room types exist for this hostel?
    $hasType = ['single' => false, 'double' => false, 'multiple' => false];
    foreach ($rooms as $r) $hasType[$r['room_type']] = true;

    $slug = htmlspecialchars($h['area_slug']);
    $name = htmlspecialchars($h['name']);
    $area = htmlspecialchars($h['area']);
  ?>

  <!-- ══ HOSTEL: <?= $name ?> ══ -->
  <div class="hostel-card" data-area="<?= $slug ?>">

    <!-- Card Header: Info + Image -->
    <div class="card-header">
      <div class="card-info">
        <div class="hostel-name"><?= $name ?></div>
        <div class="hostel-area">
          <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
          <?= $area ?>
        </div>
        <div class="hostel-rating">
          <div class="stars"><?= renderStars((float)$h['rating']) ?></div>
          <span class="rating-num"><?= number_format((float)$h['rating'], 1) ?> · <?= number_format($h['reviews_count']) ?> reviews</span>
        </div>
        <div class="price-range">
          <span class="price-label">Starting from</span>
          <span class="price-val">PKR <?= number_format($h['min_price']) ?> / Month</span>
        </div>
      </div>
      <div class="card-image">
        <img src="<?= htmlspecialchars($mainImg) ?>" alt="<?= $name ?>">
        <div class="img-overlay"></div>
        <?php if ($h['is_verified']): ?>
          <div class="verified-badge">✓ Verified</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Tab Row -->
    <div class="tab-row">
      <button class="tab-btn" onclick="togglePanel(this,'rooms-<?= $hid ?>')">
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M3 12h18M3 12V7a2 2 0 012-2h14a2 2 0 012 2v5M3 12v5a2 2 0 002 2h14a2 2 0 002-2v-5M7 12V9h10v3"/>
        </svg>
        Rooms <span class="tab-count"><?= $roomCount ?></span>
      </button>
      <button class="tab-btn" onclick="togglePanel(this,'services-<?= $hid ?>')">
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Services <span class="tab-count"><?= $facilityCount ?></span>
      </button>
      <button class="tab-btn" onclick="togglePanel(this,'staff-<?= $hid ?>')">
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
        </svg>
        Staff <span class="tab-count"><?= $staffCount ?></span>
      </button>
      <button class="tab-btn" onclick="togglePanel(this,'contact-<?= $hid ?>')">
        <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
        </svg>
        Contact
      </button>
    </div>

    <!-- ─── PANEL: ROOMS ─────────────────────────────────── -->
    <div class="panel" id="rooms-<?= $hid ?>">
      <div class="section-label">Select Room Type</div>
      <div class="room-type-tabs">
        <button class="rtype-btn active" onclick="filterRooms(this,'all','rooms-<?= $hid ?>')">All Rooms</button>
        <?php if ($hasType['single']): ?>
          <button class="rtype-btn" onclick="filterRooms(this,'single','rooms-<?= $hid ?>')">Single</button>
        <?php endif; ?>
        <?php if ($hasType['double']): ?>
          <button class="rtype-btn" onclick="filterRooms(this,'double','rooms-<?= $hid ?>')">Double</button>
        <?php endif; ?>
        <?php if ($hasType['multiple']): ?>
          <button class="rtype-btn" onclick="filterRooms(this,'multiple','rooms-<?= $hid ?>')">Multiple</button>
        <?php endif; ?>
      </div>

      <div class="rooms-grid" id="rooms-<?= $hid ?>-grid">
    <?php foreach ($rooms as $room):
        $normalPrice = $room['category'] === 'normal' ? $room['price_night'] : '—';
        $vipPrice    = $room['category'] === 'vip'    ? $room['price_night'] : '—';
        $thumbUrl    = str_replace('w=600', 'w=400', $room['image_url']);
        $isVip       = $room['category'] === 'vip';
        
        // Escape for JavaScript
        $roomNameJs = addslashes($room['room_name']);
        $roomImgJs = addslashes($room['image_url']);
    ?>
    <div class="room-card"
         data-type="<?= htmlspecialchars($room['room_type']) ?>"
         onclick="openModal('<?= $roomNameJs ?>', '<?= $roomImgJs ?>', '<?= $normalPrice ?>', '<?= $vipPrice ?>')">
        <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="<?= htmlspecialchars($room['room_name']) ?>">
        <div class="room-card-body">
            <div class="room-card-name"><?= htmlspecialchars($room['room_name']) ?></div>
            <div class="room-card-price">From <strong>PKR <?= number_format($room['price_night']) ?></strong></div>
            <?php if ($isVip): ?>
                <div class="room-vip-label">⭐ VIP</div>
            <?php else: ?>
                <div class="room-normal-label">Normal</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
    
    </div>

    <!-- ─── PANEL: SERVICES ──────────────────────────────── -->
    <div class="panel" id="services-<?= $hid ?>">
      <div class="section-label">Available Services</div>
      <div class="services-grid">
        <?php foreach ($facilities as $f): ?>
        <div class="service-item">
          <div class="svc-icon"><?= facilityIcon($f['facility_icon']) ?></div>
          <div class="service-name"><?= htmlspecialchars($f['facility_name']) ?></div>
          <div class="service-detail"><?= htmlspecialchars($f['detail_text']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ─── PANEL: STAFF ─────────────────────────────────── -->
    <div class="panel" id="staff-<?= $hid ?>">
      <div class="section-label">Meet Our Team</div>
      <div class="staff-grid">
        <?php foreach ($staffList as $s): ?>
        <div class="staff-card">
          <img src="<?= htmlspecialchars($s['image_url']) ?>" alt="<?= htmlspecialchars($s['staff_name']) ?>">
          <div class="staff-body">
            <div class="staff-name"><?= htmlspecialchars($s['staff_name']) ?></div>
            <div class="staff-role"><?= htmlspecialchars($s['role']) ?></div>
            <?php if ($s['is_available']): ?>
              <div class="staff-available-dot">On Duty</div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ─── PANEL: CONTACT ───────────────────────────────── -->
    <div class="panel" id="contact-<?= $hid ?>">
      <div class="section-label">Contact &amp; Location</div>
      <div class="contact-grid">
        <?php if (!empty($contact['phone'])): ?>
        <div class="contact-item">
          <div class="contact-icon">📞</div>
          <div>
            <div class="contact-label">Phone</div>
            <div class="contact-val"><?= htmlspecialchars($contact['phone']) ?></div>
          </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($contact['whatsapp'])): ?>
        <div class="contact-item">
          <div class="contact-icon">📱</div>
          <div>
            <div class="contact-label">WhatsApp</div>
            <div class="contact-val"><?= htmlspecialchars($contact['whatsapp']) ?></div>
          </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($contact['email'])): ?>
        <div class="contact-item">
          <div class="contact-icon">✉️</div>
          <div>
            <div class="contact-label">Email</div>
            <div class="contact-val"><?= htmlspecialchars($contact['email']) ?></div>
          </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($contact['checkin_time'])): ?>
        <div class="contact-item">
          <div class="contact-icon">🕐</div>
          <div>
            <div class="contact-label">Check-in / Out</div>
            <div class="contact-val">
              <?= htmlspecialchars($contact['checkin_time']) ?> / <?= htmlspecialchars($contact['checkout_time']) ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
<a href="signup.php?hostel_id=<?= $hid ?>" class="book-btn">Book Now</a>    </div>

  </div><!-- /hostel-card -->
  <?php endforeach; ?>

  </div><!-- /listings -->

  <!-- ── ROOM BOOKING MODAL ────────────────────────────── -->
  <div class="modal-overlay" id="roomModal" onclick="closeModalOutside(event)">
    <div class="modal-box">
      <div class="modal-header">
        <div class="modal-title" id="modal-room-name">Room Name</div>
        <button class="modal-close" onclick="closeModal()">✕</button>
      </div>
      <img id="modal-room-img" src="" alt="Room" class="modal-img">
      <div class="modal-body">
        <div class="section-label">Choose Room Type</div>
        <div class="modal-type-select">
          <button class="mtype-btn active" onclick="selectType(this,'single')">Single Bed</button>
          <button class="mtype-btn" onclick="selectType(this,'double')">Double Bed</button>
          <button class="mtype-btn" onclick="selectType(this,'multiple')">Dormitory</button>
        </div>
        <div class="section-label" style="margin-top:1rem">Choose Category</div>
        <div class="category-select">
          <button class="cat-btn normal active" onclick="selectCat(this,'normal')">Standard</button>
          <button class="cat-btn vip" onclick="selectCat(this,'vip')">VIP Premium</button>
        </div>
        <div class="price-display" id="price-display">
          <div class="price-display-row">
            <div class="price-display-label">Selected:</div>
            <div id="price-selection" style="font-size:0.82rem;font-weight:600;color:var(--navy)"></div>
          </div>
          <div class="price-display-row">
            <div class="price-display-label">Price per night</div>
            <div><span class="price-display-val" id="price-val">PKR —</span> <span class="price-per">/ night</span></div>
          </div>
        </div>
<button class="modal-book-btn" onclick="window.location.href='signup.php';">Confirm &amp; Book</button>      </div>
    </div>
  </div>

</div><!-- /page-content -->

<!-- ── FOOTER ────────────────────────────────────────────── -->
 <footer>
        <svg class="footer-curve" viewBox="0 0 1200 60" preserveAspectRatio="none">
            <path d="M0,60 Q600,0 1200,60 L1200,60 L0,60 Z" fill="#00204a"/>
        </svg>
        <div class="footer-body">
            <div class="footer-main">
                <div class="footer-col">
                    <h4>Browse Hostels</h4>
                    <ul>
                        <li><a href="signup.php">Starter Kits</a></li>
                        <li><a href="hostel-listing.php">Budget Stays</a></li>
                        <li><a href="about_us.php">Premium PG</a></li>
                        <li><a href="hostel-listing.php">Hostel Essentials</a></li>
                        <li><a href="hostel-listing.php">View All</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Learn</h4>
                    <ul>
                        <li><a href="about_us.php">Our Story</a></li>
                        <li><a href="hostel-listing.php">Hostel Living Guide</a></li>
                        <li><a href="about_us.php">Safety Tips</a></li>
                        <li><a href="about_us.php">Health &amp; Wellbeing</a></li>
                        <li><a href="about_us.php">FAQs</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>More from Hostel Hunt</h4>
                    <ul>
                        <li><a href="login.php">Sign In</a></li>
                        <li><a href="hostel-listing.php">Affiliate Program</a></li>
                        <li><a href="contact_us.php">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Follow Us</h4>
                    <div class="social-media-icons">
                        <a href="https://www.facebook.com"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com"><i class="fab fa-instagram"></i></a>
                        <a href="https://www.youtube.com"><i class="fab fa-youtube"></i></a>
                        <a href="https://www.whatsapp.com"><i class="fab fa-whatsapp"></i></a>
                        <a href="https://twitter.com"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            <hr class="footer-divider" />
            <div class="footer-bottom">
                <span class="copy">2026 hostelhunt.co</span>
                <div class="bottom-links">
                    <a href="about_us.php">Terms of Service</a>
                    <a href="about_us.php">Privacy Policy</a>
                    <a href="about_us.php">Refund Policy</a>
                    <a href="about_us.php">Accessibility Policy</a>
                </div>
            </div>
        </div>
    </footer>

<script>
  // ── SLIDESHOW ───────────────────────────────────────────
  let slideIdx = 0;
  const slides = document.querySelectorAll('.slide');
  const dots   = document.querySelectorAll('.slide-dot');
  function goSlide(n) {
    slides[slideIdx].classList.remove('active');
    dots[slideIdx].classList.remove('active');
    slideIdx = (n + slides.length) % slides.length;
    slides[slideIdx].classList.add('active');
    dots[slideIdx].classList.add('active');
  }
  setInterval(() => goSlide(slideIdx + 1), 4500);

  // ── AREA FILTER ─────────────────────────────────────────
  function filterHostels(area, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.hostel-card').forEach(card => {
      card.style.display = (area === 'all' || card.dataset.area === area) ? '' : 'none';
    });
  }

  // ── TAB PANEL TOGGLE ────────────────────────────────────
  function togglePanel(btn, panelId) {
    const card      = btn.closest('.hostel-card');
    const allPanels = card.querySelectorAll('.panel');
    const allBtns   = card.querySelectorAll('.tab-btn');
    const panel     = document.getElementById(panelId);
    const isOpen    = panel.classList.contains('open');
    allPanels.forEach(p => p.classList.remove('open'));
    allBtns.forEach(b => b.classList.remove('active'));
    if (!isOpen) {
      panel.classList.add('open');
      btn.classList.add('active');
      setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 60);
    }
  }

  // ── ROOM TYPE FILTER ────────────────────────────────────
  function filterRooms(btn, type, panelId) {
    const panel = document.getElementById(panelId);
    panel.querySelectorAll('.rtype-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const grid = document.getElementById(panelId + '-grid');
    grid.querySelectorAll('.room-card').forEach(c => {
      c.style.display = (type === 'all' || c.dataset.type === type) ? '' : 'none';
    });
  }

  // ── MODAL ───────────────────────────────────────────────
  let currentNormalPrice = '0';
  let currentVipPrice    = '0';
  let selectedType       = 'single';
  let selectedCat        = 'normal';

  function openModal(name, img, normalPrice, vipPrice) {
    currentNormalPrice = normalPrice;
    currentVipPrice    = vipPrice;
    selectedType = 'single';
    selectedCat  = 'normal';
    document.getElementById('modal-room-name').textContent = name;
    document.getElementById('modal-room-img').src = img;
    document.querySelectorAll('.mtype-btn').forEach((b, i) => b.classList.toggle('active', i === 0));
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    document.querySelector('.cat-btn.normal').classList.add('active');
    document.getElementById('price-display').classList.remove('show');
    document.getElementById('roomModal').classList.add('open');
  }

  function closeModal() { document.getElementById('roomModal').classList.remove('open'); }
  function closeModalOutside(e) { if (e.target.id === 'roomModal') closeModal(); }

  function selectType(btn, type) {
    selectedType = type;
    document.querySelectorAll('.mtype-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    updatePrice();
  }

  function selectCat(btn, cat) {
    selectedCat = cat;
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    updatePrice();
  }

  function updatePrice() {
    const price     = selectedCat === 'vip' ? currentVipPrice : currentNormalPrice;
    const typeLabel = selectedType.charAt(0).toUpperCase() + selectedType.slice(1);
    const catLabel  = selectedCat === 'vip' ? 'VIP Premium' : 'Standard';
    document.getElementById('price-selection').textContent = typeLabel + ' · ' + catLabel;
    const priceEl = document.getElementById('price-val');
    if (!price || price === '—') {
      priceEl.textContent = 'Not Available';
      priceEl.style.color = 'var(--text-muted)';
    } else {
      priceEl.textContent = 'PKR ' + parseInt(price).toLocaleString();
      priceEl.style.color = 'var(--navy)';
    }
    document.getElementById('price-display').classList.add('show');
  }
</script>

</body>
</html>
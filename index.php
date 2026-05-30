<?php
require_once __DIR__.'/config.php';
$pdo = getDB();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$search   = trim($_GET['q']   ?? '');
$cat_slug = trim($_GET['cat'] ?? '');

$where = ['1=1']; $params = [];
if ($search !== '') {
    $where[] = '(b.title LIKE :s OR b.author LIKE :s)';
    $params[':s'] = '%'.$search.'%';
}
if ($cat_slug !== '' && $cat_slug !== 'all') {
    $where[] = 'c.slug = :cs';
    $params[':cs'] = $cat_slug;
}

$stmt = $pdo->prepare('
    SELECT b.*, c.name AS cat_name, c.slug AS cat_slug, c.color AS cat_color
    FROM books b LEFT JOIN categories c ON b.category_id = c.id
    WHERE '.implode(' AND ',$where).'
    ORDER BY b.uploaded_at DESC
');
$stmt->execute($params);
$books = $stmt->fetchAll();
$total = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();

$active_cat_name = 'All Books';
foreach ($categories as $c) {
    if ($c['slug'] === $cat_slug) { $active_cat_name = $c['name']; break; }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= SITE_NAME ?> — Free Book Library</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}

:root{
  --bg0:#000;
  --bg1:#0c0c0c;
  --bg2:#111;
  --bg3:#181818;
  --border:rgba(255,255,255,.07);
  --border2:rgba(255,255,255,.13);
  --t1:#f0f0f0;
  --t2:#888;
  --t3:#444;
  --r:10px;--r-sm:7px;
}

html{scroll-behavior:smooth;}
body{
  font-family:'DM Sans',sans-serif;
  background:var(--bg0);
  color:var(--t1);
  min-height:100vh;
  -webkit-font-smoothing:antialiased;
  display: flex;
  flex-direction: column;
}
::-webkit-scrollbar{width:5px;}
::-webkit-scrollbar-track{background:#000;}
::-webkit-scrollbar-thumb{background:#222;border-radius:3px;}

/* ═══════════════════════════════════════════
   HEADER — black, image logo, admin button
═══════════════════════════════════════════ */
.hdr{
  position:sticky;top:0;z-index:500;
  background:#000;
  border-bottom:1px solid rgba(255,255,255,.06);
  height:64px;padding:0 28px;
  display:flex;align-items:center;
  justify-content:space-between;
  gap:16px;
}

/* Logo */
.logo{
  display:flex;align-items:center;
  text-decoration:none;flex-shrink:0;
  margin-left: 30px; /* لوگو را بیشتر به سمت راست هدایت می‌کند */
}
.logo img{
  height:35px;
  width:auto;
  display:block;
}

/* Search */
.hdr-mid{flex:1;max-width:380px;display:flex;margin:0 auto;}
.s-form{display:flex;width:100%;gap:0;}
.s-wrap{position:relative;flex:1;}
.s-wrap svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);opacity:.25;pointer-events:none;}
.s-wrap input{
  width:100%;height:38px;padding:0 12px 0 37px;
  background:#0a0a0a;
  border:1px solid rgba(255,255,255,.1);
  border-right:none;
  border-radius:var(--r-sm) 0 0 var(--r-sm);
  font-family:'DM Sans',sans-serif;font-size:13.5px;
  color:var(--t1);outline:none;
  transition:border-color .15s;
}
.s-wrap input::placeholder{color:var(--t3);}
.s-wrap input:focus{border-color:rgba(255,255,255,.22);}
.s-btn{
  height:38px;padding:0 16px;
  background:#1a1a1a;
  border:1px solid rgba(255,255,255,.1);
  border-radius:0 var(--r-sm) var(--r-sm) 0;
  color:rgba(255,255,255,.75);
  font-family:'DM Sans',sans-serif;font-size:13px;font-weight:500;
  cursor:pointer;white-space:nowrap;
  transition:background .15s,border-color .15s;
}
.s-btn:hover{background:#242424;border-color:rgba(255,255,255,.2);color:#fff;}

/* Admin button */
.btn-contact{
  display:inline-flex;align-items:center;
  height:36px;padding:0 18px;
  background:#1c1c1c;
  border:1px solid rgba(255,255,255,.16);
  border-radius:var(--r-sm);
  color:rgba(255,255,255,.8);
  font-family:'DM Sans',sans-serif;font-size:13px;font-weight:400;
  text-decoration:none;
  transition:background .15s,border-color .2s,color .15s;
  white-space:nowrap;flex-shrink:0;
}
.btn-contact:hover{background:#272727;border-color:rgba(255,255,255,.28);color:#fff;}

/* ═══════════════════════════════════════════
   CATEGORY PILLS
═══════════════════════════════════════════ */
.pills-bar{
  background:var(--bg1);
  border-bottom:1px solid var(--border);
  padding:0 28px;height:46px;
  display:flex;align-items:center;gap:3px;
  overflow-x:auto;scrollbar-width:none;
}
.pills-bar::-webkit-scrollbar{display:none;}
.pill{
  display:inline-flex;align-items:center;gap:6px;
  padding:5px 15px;border-radius:999px;
  font-size:12.5px;font-weight:400;
  white-space:nowrap;text-decoration:none;
  color:var(--t2);border:1px solid transparent;
  transition:all .15s;
}
.pill:hover{background:rgba(255,255,255,.05);border-color:var(--border2);color:var(--t1);}
.pill.active{background:rgba(255,255,255,.08);border-color:var(--border2);color:var(--t1);}
.pill-dot{width:6px;height:6px;border-radius:50%;flex-shrink:0;}

/* ═══════════════════════════════════════════
   MAIN / GRID
═══════════════════════════════════════════ */
.main{
  max-width:1260px;
  margin:0 auto;
  padding:42px 28px 90px;
  flex: 1;
  width: 100%;
}

.rrow{
  display:flex;align-items:baseline;
  justify-content:space-between;
  margin-bottom:30px;flex-wrap:wrap;gap:10px;
}
.rttl{
  font-family:'Syne',sans-serif;
  font-size:25px;font-weight:700;
  letter-spacing:-.2px;color:var(--t1);
}
.rttl span{color:var(--t2);font-weight:400;}
.rcnt{font-size:12px;color:var(--t3);letter-spacing:.2px;}

.grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(168px,1fr));
  gap:22px;
}

/* Card */
.card{text-decoration:none;color:inherit;display:flex;flex-direction:column;}

.cover{
  position:relative;
  aspect-ratio:2/3;
  border-radius:var(--r);
  overflow:hidden;
  background:var(--bg2);
  border:1px solid var(--border);
  box-shadow:0 2px 12px rgba(0,0,0,.6);
  transition:transform .22s cubic-bezier(.25,.46,.45,.94),
             box-shadow .22s ease,
             border-color .22s ease;
}
.card:hover .cover{
  transform:translateY(-8px) scale(1.018);
  box-shadow:0 30px 64px rgba(0,0,0,.75),0 0 0 1px rgba(255,255,255,.09);
  border-color:rgba(255,255,255,.15);
}
.cover img{
  width:100%;height:100%;
  object-fit:cover;display:block;
  transition:filter .22s;
}
.card:hover .cover img{filter:brightness(.75);}

.no-cover{
  width:100%;height:100%;
  display:flex;flex-direction:column;
  align-items:center;justify-content:center;
  gap:12px;padding:20px;text-align:center;
  background:linear-gradient(155deg,#0e0e0e 0%,#1a1a1a 100%);
}
.no-cover svg{opacity:.18;}
.no-cover-ttl{
  font-family:'Syne',sans-serif;
  font-size:12px;color:var(--t2);line-height:1.4;
}

/* Hover overlay */
.overlay{
  position:absolute;inset:0;
  background:rgba(0,0,0,.55);
  display:flex;flex-direction:column;
  align-items:center;justify-content:center;gap:10px;
  opacity:0;transition:opacity .18s;
  backdrop-filter:blur(3px);
}
.card:hover .overlay{opacity:1;}
.dl-ring{
  width:52px;height:52px;border-radius:50%;
  border:1.5px solid rgba(255,255,255,.65);
  display:flex;align-items:center;justify-content:center;
  transition:border-color .15s,transform .15s;
}
.card:hover .dl-ring{border-color:#fff;transform:scale(1.06);}
.dl-lbl{
  font-size:10.5px;color:rgba(255,255,255,.75);
  letter-spacing:.9px;text-transform:uppercase;font-weight:500;
}

/* Category badge */
.cbadge{
  position:absolute;top:9px;left:9px;
  padding:3px 9px;border-radius:999px;
  font-size:10px;font-weight:600;
  letter-spacing:.2px;line-height:1.5;
}

/* Info below card */
.info{margin-top:11px;}
.info-ttl{
  font-family:'Syne',sans-serif;
  font-size:13px;font-weight:600;color:var(--t1);
  line-height:1.4;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}
.info-auth{font-size:12px;color:var(--t2);margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.info-meta{font-size:11px;color:var(--t3);margin-top:4px;display:flex;gap:8px;}

/* Empty */
.empty{grid-column:1/-1;text-align:center;padding:100px 20px;}
.empty svg{opacity:.1;display:block;margin:0 auto 22px;}
.empty h3{font-family:'Syne',sans-serif;font-size:20px;margin-bottom:8px;}
.empty p{font-size:14px;color:var(--t2);}
.empty a{color:var(--t1);text-decoration:underline;text-underline-offset:3px;}

/* Footer */
footer{
  border-top:1px solid var(--border);
  text-align:center;padding:26px 28px;
  font-size:12px;color:var(--t3);letter-spacing:.2px;
}
footer .ft-wrap{
  display:flex;
  align-items:center;
  justify-content:center;
  gap:10px;
  flex-wrap:wrap;
}
footer a{color:var(--t2);text-decoration:none;}
footer a:hover{color:var(--t1);}
.github-icon svg{
  fill:currentColor;
  display:block;
  transition:transform 0.2s ease;
}
.github-icon:hover svg{
  transform:scale(1.15);
}
</style>
</head>
<body>

<header class="hdr">

  <a class="logo" href="index.php">
    <img src="logo.png" alt="OpenShelf Logo">
  </a>

  <div class="hdr-mid">
    <form class="s-form" method="get" action="index.php">
      <?php if($cat_slug): ?>
        <input type="hidden" name="cat" value="<?=htmlspecialchars($cat_slug)?>">
      <?php endif; ?>
      <div class="s-wrap">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2">
          <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
        </svg>
        <input type="text" name="q" placeholder="Search books or authors…"
               value="<?=htmlspecialchars($search)?>" autocomplete="off">
      </div>
      <button class="s-btn" type="submit">Search</button>
    </form>
  </div>

  <a class="btn-contact" href="admin/login.php">Admin Panel</a>

</header>

<nav class="pills-bar">
  <?php
  $is_all = ($cat_slug===''||$cat_slug==='all');
  ?>
  <a class="pill <?=$is_all?'active':''?>"
     href="index.php<?=$search?'?q='.urlencode($search):''?>">All Books</a>

  <?php foreach($categories as $c):
    $cs     = cat_style($c['color']);
    $active = ($cat_slug===$c['slug']);
    $href   = 'index.php?cat='.urlencode($c['slug']).($search?'&q='.urlencode($search):'');
  ?>
  <a class="pill <?=$active?'active':''?>" href="<?=$href?>">
    <span class="pill-dot" style="background:<?=$cs[1]?>"></span>
    <?=htmlspecialchars($c['name'])?>
  </a>
  <?php endforeach; ?>
</nav>

<main class="main">
  <div class="rrow">
    <h1 class="rttl">
      <?php if($search && !$is_all): ?>
        <?=htmlspecialchars($active_cat_name)?> &mdash; <span>"<?=htmlspecialchars($search)?>"</span>
      <?php elseif($search): ?>
        Results for <span>"<?=htmlspecialchars($search)?>"</span>
      <?php elseif(!$is_all): ?>
        <?=htmlspecialchars($active_cat_name)?>
      <?php else: ?>
        The Library
      <?php endif; ?>
    </h1>
    <span class="rcnt">
      <?=count($books)?> <?=count($books)===1?'book':'books'?>
      <?=($is_all&&!$search)?' &bull; '.$total.' total':''?>
    </span>
  </div>

  <div class="grid">
    <?php if(empty($books)): ?>
      <div class="empty">
        <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1">
          <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
          <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
        </svg>
        <h3>No books found</h3>
        <p>
          <?=$search?'Try different keywords.':'Nothing uploaded yet.'?>
          <?php if($search||!$is_all): ?>
            &nbsp;<a href="index.php">Clear filters</a>
          <?php endif; ?>
        </p>
      </div>
    <?php else:
      foreach($books as $b):
        $cs = cat_style($b['cat_color']??'gray');
    ?>
    <a class="card" href="download.php?id=<?=$b['id']?>"
       title="<?=htmlspecialchars($b['title'])?>">

      <div class="cover">
        <?php if($b['cover_path']&&file_exists(UPLOAD_DIR.'covers/'.basename($b['cover_path']))): ?>
          <img src="uploads/covers/<?=htmlspecialchars(basename($b['cover_path']))?>"
               alt="<?=htmlspecialchars($b['title'])?>" loading="lazy">
        <?php else: ?>
          <div class="no-cover">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.1">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            <span class="no-cover-ttl"><?=htmlspecialchars($b['title'])?></span>
          </div>
        <?php endif; ?>

        <?php if($b['cat_name']): ?>
        <span class="cbadge"
              style="background:<?=$cs[0]?>;color:<?=$cs[1]?>;border:1px solid <?=$cs[1]?>30">
          <?=htmlspecialchars($b['cat_name'])?>
        </span>
        <?php endif; ?>

        <div class="overlay">
          <div class="dl-ring">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.1">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
              <polyline points="7 10 12 15 17 10"/>
              <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
          </div>
          <span class="dl-lbl">Download</span>
        </div>
      </div>

      <div class="info">
        <div class="info-ttl"><?=htmlspecialchars($b['title'])?></div>
        <div class="info-auth"><?=htmlspecialchars($b['author'])?></div>
        <div class="info-meta">
          <span><?=format_size($b['file_size'])?></span>
          <span><?=(int)$b['downloads']?> dl</span>
        </div>
      </div>

    </a>
    <?php endforeach; endif; ?>
  </div>
</main>

<footer>
  <div class="ft-wrap">
    <span>All rights reserved to Amir4by4</span>
    <span>&bull;</span>
    <span><?=$total?> books</span>
    <span>&bull;</span>
    <span><?=count($categories)?> categories</span>
    <span>&nbsp;|&nbsp;</span>
    <a href="admin/login.php">Admin</a>
    <span>&nbsp;|&nbsp;</span>
    <a class="github-icon" href="https://github.com/Amir4by4" target="_blank" title="GitHub Profile">
      <svg width="16" height="16" viewBox="0 0 24 24">
        <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
      </svg>
    </a>
  </div>
</footer>

</body>
</html>
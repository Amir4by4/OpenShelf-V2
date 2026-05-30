<?php
require_once __DIR__.'/../config.php';
require_admin();

$pdo        = getDB();
$books      = $pdo->query('
    SELECT b.*, c.name AS cat_name, c.color AS cat_color
    FROM books b LEFT JOIN categories c ON b.category_id=c.id
    ORDER BY b.uploaded_at DESC
')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$total_dl   = (int)$pdo->query('SELECT COALESCE(SUM(downloads),0) FROM books')->fetchColumn();
$total_sz   = (int)$pdo->query('SELECT COALESCE(SUM(file_size),0) FROM books')->fetchColumn();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin — <?=SITE_NAME?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --bg0:#000;--bg1:#0c0c0c;--bg2:#111;--bg3:#181818;
  --border:rgba(255,255,255,.07);--border2:rgba(255,255,255,.12);
  --t1:#f0f0f0;--t2:#888;--t3:#444;
  --r:10px;--r-sm:7px;
}
body{font-family:'DM Sans',sans-serif;background:var(--bg0);color:var(--t1);min-height:100vh;-webkit-font-smoothing:antialiased;}
::-webkit-scrollbar{width:5px;}::-webkit-scrollbar-track{background:#000;}::-webkit-scrollbar-thumb{background:#222;border-radius:3px;}

/* Header */
.hdr{
  background:#000;border-bottom:1px solid rgba(255,255,255,.06);
  height:62px;padding:0 26px;
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:200;gap:16px;
}
.logo{display:flex;align-items:center;gap:7px;text-decoration:none;}
.logo-wm{font-family:'Syne',sans-serif;font-size:17px;font-weight:800;color:#fff;letter-spacing:2px;text-transform:uppercase;}
.logo-wm em{font-style:normal;color:rgba(255,255,255,.3);font-weight:600;}
.logo-sub{font-size:10px;color:var(--t3);letter-spacing:1px;text-transform:uppercase;font-weight:400;margin-left:8px;font-family:'DM Sans',sans-serif;}
.hdr-r{display:flex;align-items:center;gap:9px;}
.hdr-name{font-size:13px;color:var(--t3);}
.hdr-btn{
  display:inline-flex;align-items:center;height:33px;padding:0 14px;
  background:#141414;border:1px solid rgba(255,255,255,.1);
  border-radius:var(--r-sm);color:rgba(255,255,255,.65);
  font-family:'DM Sans',sans-serif;font-size:12px;text-decoration:none;
  transition:background .15s,border-color .15s,color .15s;
}
.hdr-btn:hover{background:#1e1e1e;border-color:rgba(255,255,255,.2);color:#fff;}

/* Layout */
.wrap{max-width:1160px;margin:0 auto;padding:30px 24px;display:grid;grid-template-columns:350px 1fr;gap:24px;align-items:start;}
@media(max-width:800px){.wrap{grid-template-columns:1fr;}}

/* Stats */
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:9px;margin-bottom:20px;}
.stat{background:var(--bg2);border:1px solid var(--border);border-radius:var(--r-sm);padding:13px 16px;}
.stat-n{font-family:'Syne',sans-serif;font-size:22px;font-weight:700;color:var(--t1);}
.stat-l{font-size:11px;color:var(--t3);margin-top:2px;text-transform:uppercase;letter-spacing:.4px;}

/* Card */
.card{background:var(--bg1);border:1px solid var(--border);border-radius:var(--r);padding:24px;}
.card-ttl{font-family:'Syne',sans-serif;font-size:16px;font-weight:700;letter-spacing:.2px;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid var(--border);}

/* Form */
.fg{margin-bottom:15px;}
.lbl{display:block;font-size:11px;font-weight:500;color:var(--t2);margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px;}
.inp{
  width:100%;padding:9px 12px;
  background:#080808;border:1px solid rgba(255,255,255,.1);
  border-radius:var(--r-sm);
  font-family:'DM Sans',sans-serif;font-size:13.5px;
  color:var(--t1);outline:none;transition:border-color .15s;
}
.inp:focus{border-color:rgba(255,255,255,.25);}
select.inp{cursor:pointer;}
.fzone{
  border:1.5px dashed rgba(255,255,255,.1);border-radius:var(--r-sm);
  padding:17px;text-align:center;position:relative;cursor:pointer;
  background:#060606;transition:border-color .15s,background .15s;
}
.fzone:hover{border-color:rgba(255,255,255,.22);background:rgba(255,255,255,.02);}
.fzone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.fzone-ico{font-size:20px;margin-bottom:5px;}
.fzone p{font-size:12px;color:var(--t3);}
.fchosen{font-size:12px;color:var(--t2);font-weight:500;margin-top:5px;display:none;}
.prev{width:64px;height:96px;object-fit:cover;border-radius:5px;border:1px solid var(--border);margin-top:8px;display:none;}
.btn-up{
  width:100%;padding:11px;
  background:#1a1a1a;
  border:1px solid rgba(255,255,255,.13);border-radius:var(--r-sm);
  font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;
  color:var(--t1);cursor:pointer;
  transition:background .15s,border-color .15s,color .15s;
}
.btn-up:hover{background:#252525;border-color:rgba(255,255,255,.24);color:#fff;}

/* Flash */
.flash-ok{background:rgba(74,222,128,.08);border:1px solid rgba(74,222,128,.2);border-radius:8px;color:#4ade80;font-size:13px;padding:10px 14px;margin-bottom:18px;}
.flash-er{background:rgba(251,113,133,.08);border:1px solid rgba(251,113,133,.2);border-radius:8px;color:#fb7185;font-size:13px;padding:10px 14px;margin-bottom:18px;}

/* Book list */
.blist{display:flex;flex-direction:column;gap:8px;}
.brow{
  display:flex;align-items:center;gap:12px;
  background:var(--bg2);border:1px solid var(--border);
  border-radius:var(--r-sm);padding:10px 13px;
  transition:border-color .15s;
}
.brow:hover{border-color:var(--border2);}
.bthumb{width:36px;height:54px;object-fit:cover;border-radius:4px;flex-shrink:0;}
.bthumb-ph{
  width:36px;height:54px;background:#181818;border-radius:4px;flex-shrink:0;
  display:flex;align-items:center;justify-content:center;
}
.binfo{flex:1;min-width:0;}
.bttl{font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.bmeta{font-size:11px;color:var(--t3);margin-top:3px;}
.bcbadge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:600;margin-top:4px;}
.del-btn{
  background:transparent;
  border:1px solid var(--border);border-radius:6px;
  padding:7px 8px;cursor:pointer;
  color:var(--t3);font-size:13px;flex-shrink:0;
  transition:all .15s;line-height:1;
}
.del-btn:hover{border-color:rgba(251,113,133,.35);color:#fb7185;background:rgba(251,113,133,.08);}
.empty-list{text-align:center;padding:40px 20px;color:var(--t3);font-size:13px;}
</style>
</head>
<body>

<header class="hdr">
  <a class="logo" href="index.php">
    <svg width="20" height="22" viewBox="0 0 20 22" fill="none">
      <path d="M2 19 C2 19, 0 11, 6 5 C11 0, 18 1, 18 1" stroke="white" stroke-width="1.7" stroke-linecap="round" fill="none"/>
      <path d="M18 1 C18 1, 9 4, 6 10 C4 15, 6 18, 6 18" stroke="white" stroke-width=".85" stroke-linecap="round" fill="none" opacity=".35"/>
    </svg>
    <span class="logo-wm">OPEN<em>SHELF</em></span>
    <span class="logo-sub">Admin</span>
  </a>
  <div class="hdr-r">
    <span class="hdr-name">Hi, <?=htmlspecialchars($_SESSION['admin_username'])?></span>
    <a class="hdr-btn" href="../index.php" target="_blank">View site ↗</a>
    <a class="hdr-btn" href="logout.php">Log out</a>
  </div>
</header>

<div class="wrap">

  <!-- Upload form -->
  <div>
    <div class="card">
      <div class="card-ttl">Upload a Book</div>

      <?php if($flash): ?>
        <div class="<?=$flash['type']==='ok'?'flash-ok':'flash-er'?>"><?=htmlspecialchars($flash['text'])?></div>
      <?php endif; ?>

      <form method="post" action="upload.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?=csrf_token()?>">

        <div class="fg">
          <label class="lbl" for="title">Title *</label>
          <input class="inp" id="title" type="text" name="title" required placeholder="e.g. Atomic Habits">
        </div>
        <div class="fg">
          <label class="lbl" for="author">Author</label>
          <input class="inp" id="author" type="text" name="author" placeholder="e.g. James Clear">
        </div>
        <div class="fg">
          <label class="lbl" for="cat">Category</label>
          <select class="inp" id="cat" name="category_id">
            <option value="">— No category —</option>
            <?php foreach($categories as $c): ?>
            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="fg">
          <label class="lbl">Cover Image <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--t3)">(optional)</span></label>
          <div class="fzone">
            <input type="file" id="cover-inp" name="cover" accept="image/jpeg,image/png,image/webp,image/gif">
            <div class="fzone-ico">🖼</div>
            <p>Click to choose a cover</p>
            <p class="fchosen" id="cover-name"></p>
          </div>
          <img class="prev" id="cover-prev" alt="">
        </div>
        <div class="fg">
          <label class="lbl">Book File * <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--t3)">(PDF, EPUB, etc.)</span></label>
          <div class="fzone">
            <input type="file" id="file-inp" name="book_file" accept=".pdf,.epub,.mobi,.txt,.docx" required>
            <div class="fzone-ico">📄</div>
            <p>Click to choose the book file</p>
            <p class="fchosen" id="file-name"></p>
          </div>
        </div>
        <button class="btn-up" type="submit">Upload Book</button>
      </form>
    </div>
  </div>

  <!-- Right: stats + list -->
  <div>
    <div class="stats">
      <div class="stat"><div class="stat-n"><?=count($books)?></div><div class="stat-l">Books</div></div>
      <div class="stat"><div class="stat-n"><?=$total_dl?></div><div class="stat-l">Downloads</div></div>
      <div class="stat"><div class="stat-n"><?=format_size($total_sz)?></div><div class="stat-l">Storage</div></div>
    </div>
    <div class="card">
      <div class="card-ttl">All Books (<?=count($books)?>)</div>
      <?php if(empty($books)): ?>
        <div class="empty-list">No books uploaded yet.</div>
      <?php else: ?>
      <div class="blist">
        <?php foreach($books as $b):
          $cs = cat_style($b['cat_color']??'gray');
        ?>
        <div class="brow">
          <?php if($b['cover_path']&&file_exists(__DIR__.'/../uploads/covers/'.basename($b['cover_path']))): ?>
            <img class="bthumb" src="../uploads/covers/<?=htmlspecialchars(basename($b['cover_path']))?>" alt="">
          <?php else: ?>
            <div class="bthumb-ph">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="1.4">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
              </svg>
            </div>
          <?php endif; ?>
          <div class="binfo">
            <div class="bttl"><?=htmlspecialchars($b['title'])?></div>
            <div class="bmeta">
              <?=htmlspecialchars($b['author'])?> &middot;
              <?=format_size($b['file_size'])?> &middot;
              <?=(int)$b['downloads']?> dl &middot;
              <?=date('d M Y',strtotime($b['uploaded_at']))?>
            </div>
            <?php if($b['cat_name']): ?>
              <span class="bcbadge"
                    style="background:<?=$cs[0]?>;color:<?=$cs[1]?>">
                <?=htmlspecialchars($b['cat_name'])?>
              </span>
            <?php endif; ?>
          </div>
          <form method="post" action="delete.php"
                onsubmit="return confirm('Delete «<?=addslashes(htmlspecialchars($b['title']))?>»?')">
            <input type="hidden" name="csrf_token" value="<?=csrf_token()?>">
            <input type="hidden" name="id" value="<?=$b['id']?>">
            <button class="del-btn" type="submit">🗑</button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<script>
function wire(inputId,nameId,prevId){
  const inp=document.getElementById(inputId);
  const nm=document.getElementById(nameId);
  const pv=prevId?document.getElementById(prevId):null;
  inp.addEventListener('change',function(){
    const f=this.files[0];if(!f)return;
    nm.textContent=f.name;nm.style.display='block';
    if(pv&&f.type.startsWith('image/')){
      const r=new FileReader();
      r.onload=e=>{pv.src=e.target.result;pv.style.display='block';};
      r.readAsDataURL(f);
    }
  });
}
wire('cover-inp','cover-name','cover-prev');
wire('file-inp','file-name',null);
</script>
</body>
</html>

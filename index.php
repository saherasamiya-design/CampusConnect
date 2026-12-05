<?php
require 'config.php';
$page=$_GET['page']??'home';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) { http_response_code(403); exit('Invalid request token'); }
 $a=$_POST['action']??''; $id=(int)($_POST['id']??0);
 try {
 if ($a==='signup') {
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $pw=$_POST['password']??'';
  if (!$name || strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || strlen($pw)<8 || strlen($pw)>72) flash('Enter valid details and a password of 8–72 bytes.','signup');
  if(q('SELECT id FROM users WHERE email=?',[$email])->fetch()) flash('Email already registered.','signup');
  q('INSERT INTO users(name,email,password) VALUES(?,?,?)',[$name,$email,password_hash($pw,PASSWORD_DEFAULT)]); flash('Account created. Please sign in.','login');
 }
 if ($a==='login') {
  $u=q('SELECT * FROM users WHERE email=?',[trim($_POST['email']??'')])->fetch();
  if (!$u || !password_verify($_POST['password']??'',$u['password'])) flash('Invalid email or password.','login');
  session_regenerate_id(true); $_SESSION['uid']=$u['id']; flash('Welcome, '.$u['name'].'!');
 }
 if (!$user) flash('Please sign in first.','login');
 if ($a==='logout') { session_unset(); session_destroy(); go(); }
 if ($a==='register') {
  if($admin) flash('Use a student account to register.');
  $s=q('INSERT IGNORE INTO registrations(user_id,event_id) SELECT ?,id FROM events WHERE id=? AND starts_at>NOW()',[$user['id'],$id]);
  flash($s->rowCount()?'Registration successful.':'Already registered or event unavailable.','mine');
 }
 if ($a==='cancel') { q('DELETE FROM registrations WHERE user_id=? AND event_id=?',[$user['id'],$id]); flash('Registration removed.','mine'); }
 if (!$admin) { http_response_code(403); exit('Admin access required'); }
 if ($a==='delete') { q('DELETE FROM events WHERE id=?',[$id]); flash('Event deleted.','admin'); }
 if ($a==='save') {
  $v=array_map(fn($k)=>trim($_POST[$k]??''),['title','category','description','venue','starts_at']);
  $dt=DateTime::createFromFormat('Y-m-d\TH:i',$v[4]);
  if(in_array('',$v,true)||strlen($v[0])>150||strlen($v[1])>60||strlen($v[3])>150||!$dt||$dt->format('Y-m-d\TH:i')!==$v[4]) flash('Please enter valid event details.','admin');
  $v[4]=$dt->format('Y-m-d H:i:s');
  if($id) q('UPDATE events SET title=?,category=?,description=?,venue=?,starts_at=? WHERE id=?',[...$v,$id]);
  else q('INSERT INTO events(title,category,description,venue,starts_at) VALUES(?,?,?,?,?)',$v);
  flash('Event saved.','admin');
 }
 } catch(PDOException $ex) { flash('Unable to complete the request. Check your details and try again.'); }
 go();
}
if ($page==='confirm'&&!$user) go('login');
if ($page==='mine'&&!$user) go('login');
if ($page==='admin'&&!$admin) { http_response_code(403); exit('Admin access required'); }
function actionForm($action,$id,$label,$class='') { echo '<form method="post" class="inline">'.token().'<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="id" value="'.e($id).'"><button class="'.e($class).'">'.e($label).'</button></form>'; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>CampusConnect | Events</title><link rel="stylesheet" href="style.css"></head><body>
<header><nav><a class="brand" href="index.php">Campus<span>Connect</span></a><div class="links"><a href="index.php">Events</a><?php if($user): ?><a href="?page=mine">My registrations</a><?php if($admin): ?><a href="?page=admin">Admin</a><?php endif; actionForm('logout',0,'Sign out','secondary'); else: ?><a href="?page=login">Sign in</a><a href="?page=signup">Create account</a><?php endif; ?></div></nav></header><main>
<?php if(isset($_SESSION['flash'])): ?><p class="notice" role="status"><?=e($_SESSION['flash'])?></p><?php unset($_SESSION['flash']); endif; ?>
<?php if($page==='home'): ?>
<section class="hero"><small>ULAB • STUDENT LIFE</small><h1>Make campus life count.</h1><p>Discover upcoming workshops, seminars and cultural events in one place.</p></section>
<h2>Upcoming events</h2><form class="filters" method="get"><input aria-label="Search events" name="search" placeholder="Search events" value="<?=e($_GET['search']??'')?>"><select aria-label="Category" name="category"><option value="">All categories</option><?php foreach(q('SELECT DISTINCT category FROM events ORDER BY category') as $c): ?><option <?=($c['category']===($_GET['category']??''))?'selected':''?>><?=e($c['category'])?></option><?php endforeach; ?></select><button>Search</button></form>
<?php $search='%'.($_GET['search']??'').'%'; $cat=$_GET['category']??''; $events=q('SELECT * FROM events WHERE starts_at>NOW() AND (title LIKE ? OR description LIKE ?) AND (? = \'\' OR category=?) ORDER BY starts_at',[$search,$search,$cat,$cat])->fetchAll(); ?>
<div class="cards"><?php foreach($events as $ev): ?><article><span class="tag"><?=e($ev['category'])?></span><h3><?=e($ev['title'])?></h3><p><?=e(date('d M Y, g:i A',strtotime($ev['starts_at'])))?> · <?=e($ev['venue'])?></p><p><?=e($ev['description'])?></p><?php if($user&&!$admin): actionForm('register',$ev['id'],'Register'); elseif(!$user): ?><a class="button" href="?page=login">Sign in to register</a><?php endif; ?></article><?php endforeach; if(!$events) echo '<p>No upcoming events found.</p>'; ?></div>
<?php elseif($page==='login'||$page==='signup'): ?><section class="panel narrow"><h1><?=$page==='login'?'Sign in':'Create student account'?></h1><form method="post"><?=token()?><input type="hidden" name="action" value="<?=e($page)?>"><?php if($page==='signup'): ?><label>Name<input name="name" required maxlength="100"></label><?php endif; ?><label>Email<input name="email" type="email" required maxlength="190"></label><label>Password<input name="password" type="password" required <?=$page==='signup'?'minlength="8"':''?>></label><button>Continue</button></form></section>
<?php elseif($page==='mine'): ?><h1>My registrations</h1><div class="cards"><?php $rows=q('SELECT e.* FROM events e JOIN registrations r ON e.id=r.event_id WHERE r.user_id=? ORDER BY e.starts_at',[$user['id']])->fetchAll(); foreach($rows as $ev): ?><article><h3><?=e($ev['title'])?></h3><p><?=e($ev['starts_at'])?> · <?=e($ev['venue'])?></p><?php echo '<a class="button danger" href="?page=confirm&amp;kind=cancel&amp;id='.(int)$ev['id'].'">Cancel registration</a>'; ?></article><?php endforeach; if(!$rows) echo '<p>No registrations yet.</p>'; ?></div>
<?php elseif($page==='confirm'):
$kind=$_GET['kind']??''; $id=(int)($_GET['id']??0);
$target=false;
if($kind==='delete' && $admin) $target=q('SELECT title FROM events WHERE id=?',[$id])->fetch();
if($kind==='cancel') $target=q('SELECT e.title FROM events e JOIN registrations r ON e.id=r.event_id WHERE e.id=? AND r.user_id=?',[$id,$user['id']])->fetch();
if(!$target): ?><h1>Action unavailable</h1><p>Event not found or access denied.</p><a href="index.php">Return to events</a>
<?php else: ?><section class="panel narrow"><h1>Confirm <?=$kind==='delete'?'event deletion':'registration cancellation'?></h1><p><?=e($target['title'])?></p><p><?=$kind==='delete'?'This will also remove all registrations for this event.':'This will remove your registration.'?></p><?php actionForm($kind,$id,'Yes, confirm','danger'); ?> <a class="button secondary" href="?page=<?=$kind==='delete'?'admin':'mine'?>">Go back</a></section><?php endif; ?>
<?php elseif($page==='admin'): $edit=q('SELECT * FROM events WHERE id=?',[(int)($_GET['edit']??0)])->fetch(); ?><h1>Event administration</h1><section class="panel"><h2><?=$edit?'Edit event':'Add event'?></h2><form method="post"><?=token()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id']??0)?>"><?php foreach(['title'=>'Title','category'=>'Category','venue'=>'Venue'] as $k=>$label): ?><label><?=$label?><input name="<?=$k?>" required maxlength="<?=$k==='category'?60:150?>" value="<?=e($edit[$k]??'')?>"></label><?php endforeach; ?><label>Date and time<input type="datetime-local" name="starts_at" required value="<?=e(isset($edit['starts_at'])?date('Y-m-d\TH:i',strtotime($edit['starts_at'])):'')?>"></label><label>Description<textarea name="description" required><?=e($edit['description']??'')?></textarea></label><button>Save event</button></form></section><h2>All events</h2><div class="cards"><?php foreach(q('SELECT e.*, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id) AS total FROM events e ORDER BY starts_at') as $ev): ?><article><h3><?=e($ev['title'])?></h3><p><?=e($ev['starts_at'])?> · <?=e($ev['total'])?> registrations</p><a class="button secondary" href="?page=admin&edit=<?=$ev['id']?>">Edit</a> <?php echo '<a class="button danger" href="?page=confirm&amp;kind=delete&amp;id='.(int)$ev['id'].'">Delete</a>'; ?></article><?php endforeach; ?></div>
<?php else: ?><h1>Page not found</h1><?php endif; ?></main><footer>CampusConnect · Academic demonstration project · All times in Dhaka</footer></body></html>

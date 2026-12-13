<?php
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private,no-store');
function out($data){echo json_encode($data);exit;}
function fail($msg){out(['error'=>$msg]);}
if($_SERVER['REQUEST_METHOD']!=='POST'||($_SERVER['HTTP_X_SCIPLUS']??'')!=='1') fail('Open the SciPlus home page.');
if(empty($_SERVER['HTTPS']) && !in_array($_SERVER['SERVER_NAME'],['localhost','127.0.0.1']))fail('Use https:// to open SciPlus.');
ini_set('session.use_strict_mode','1');
session_name('sciplus');
session_set_cookie_params(['secure'=>!empty($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Lax','path'=>'/']);
if(!session_start())fail('Hosting sessions unavailable. Check PHP session settings.');
if(!is_file(__DIR__.'/config.php'))fail('Upload config.php from your personalized ZIP.');
$c=require __DIR__.'/config.php';
function run($sql,...$args){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function existsRow($sql,...$args){return (bool)run($sql,...$args)->fetchColumn();}
try{
$db=new PDO("mysql:host={$c['host']};dbname={$c['db']};charset=utf8mb4",$c['login'],$c['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
if(empty($_SESSION['ready'])){
$db->exec("CREATE TABLE IF NOT EXISTS sp_accounts (uname VARCHAR(30) PRIMARY KEY,secret VARCHAR(255) NOT NULL) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS sp_rooms (code CHAR(12) PRIMARY KEY,grade VARCHAR(12) NOT NULL) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS sp_members (uname VARCHAR(30),code CHAR(12),PRIMARY KEY(uname,code)) ENGINE=InnoDB");
$db->exec("CREATE TABLE IF NOT EXISTS sp_work (seq BIGINT AUTO_INCREMENT PRIMARY KEY,uname VARCHAR(30),subject_id TINYINT,kind VARCHAR(20),payload TEXT,room CHAR(12),target VARCHAR(30),created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(uname),INDEX(target)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS sp_attempts (ip CHAR(64) PRIMARY KEY,n INT,started INT) ENGINE=InnoDB");
$_SESSION['ready']=true;
}
}catch(Throwable $e){fail('Cannot open MySQL. Check the four hosting details in the setup form and replace config.php.');}
try{
$d=json_decode(file_get_contents('php://input',false,null,0,25000),true);
$a=$d['action']??'';
if($a==='logout'){session_destroy();out(['user'=>null]);}
if(in_array($a,['login','register'],true)){
$ip=hash('sha256',$_SERVER['REMOTE_ADDR']);
run('INSERT INTO sp_attempts VALUES(?,1,UNIX_TIMESTAMP()) ON DUPLICATE KEY UPDATE n=IF(started<UNIX_TIMESTAMP()-600,1,n+1),started=IF(started<UNIX_TIMESTAMP()-600,UNIX_TIMESTAMP(),started)',$ip);
if(existsRow('SELECT 1 FROM sp_attempts WHERE ip=? AND n>50',$ip))fail('Please wait ten minutes before trying again.');
$u=strtolower(trim($d['name']));$p=$d['password'];
if(!preg_match('/^[a-z][a-z0-9_]{2,29}$/D',$u)||$u==='admin')fail('Use 3–30 letters, numbers or underscores. Start with a letter.');
if(!is_string($p)||strlen($p)<10||strlen($p)>72)fail('Use a password of 10–72 bytes.');
if($a==='register'){
$code=strtolower(trim($d['code']));
if(!existsRow('SELECT 1 FROM sp_rooms WHERE code=?',$code))fail('Check the class code with your teacher.');
if($u==='teacher'||existsRow('SELECT 1 FROM sp_accounts WHERE uname=?',$u))fail('Username taken. Sign in or choose another username.');
$db->beginTransaction();
run('INSERT INTO sp_accounts VALUES (?,?)',$u,password_hash($p,PASSWORD_DEFAULT));
run('INSERT INTO sp_members VALUES (?,?)',$u,$code);
$db->commit();
}else{
$valid=$u==='teacher'?hash_equals($c['key'],hash('sha256',$p)):password_verify($p,run('SELECT secret FROM sp_accounts WHERE uname=?',$u)->fetchColumn()?:'');
if(!$valid)fail('Check your username and password.');
}
session_regenerate_id(true);$_SESSION['who']=$u;$_SESSION['key']=$c['key'];
}
$u=$_SESSION['who']??null;
if(!$u||($_SESSION['key']??null)!==$c['key'])out(['user'=>null]);
$t=$u==='teacher';
if($a==='save'){
if(($d['user']??'')!==$u)fail('Account changed. Reload this page.');
$k=$d['k'];$m=$d['m'];$v=$d['v'];$room=null;$target=null;
if(!in_array($m,[0,1],true))fail('Unknown lesson.');
if($k==='Class'&&$t){
if(!in_array($v['grade'],['Grade 9','Grade 10'],true))fail('Choose a grade.');
run('INSERT INTO sp_rooms VALUES (?,?)',bin2hex(random_bytes(6)),$v['grade']);
}elseif($k==='Joined'&&!$t){
if(!existsRow('SELECT 1 FROM sp_rooms WHERE code=?',$v))fail('Check the class code and try again.');
run('INSERT IGNORE INTO sp_members VALUES (?,?)',$u,$v);
}else{
if($k==='Assigned'&&$t){
$room=$v;
if(!existsRow('SELECT 1 FROM sp_rooms WHERE code=?',$room))fail('Unknown classroom.');
}elseif($k==='Feedback'&&$t){
$target=$v['name'];$room=$v['code'];
if(!existsRow('SELECT 1 FROM sp_members WHERE uname=? AND code=?',$target,$room)||!is_string($v['text'])||strlen($v['text'])>6000)fail('Check student and feedback length.');
}elseif(in_array($k,['Watch','Practice','Diagnostic','Assess'],true)){
if(!is_int($v)||$v<0||$v>['Watch'=>4,'Practice'=>10,'Diagnostic'=>5,'Assess'=>5][$k])fail('Check score.');
}elseif(!in_array($k,['Predict','Trial','Explain','Reflect'],true)||!is_string($v)||strlen($v)>6000)fail('Invalid entry or response too long.');
run('INSERT INTO sp_work(uname,subject_id,kind,payload,room,target) VALUES (?,?,?,?,?,?)',$u,$m,$k,json_encode($v),$room,$target);
}
}
$rows=[];
foreach(($t?run('SELECT * FROM sp_rooms'):run('SELECT r.* FROM sp_rooms r JOIN sp_members m ON m.code=r.code WHERE m.uname=?',$u)) as $r)$rows[]=['u'=>'teacher','k'=>'Class','v'=>['code'=>$r['code'],'grade'=>$r['grade']]];
foreach(($t?run('SELECT * FROM sp_members ORDER BY uname'):run('SELECT * FROM sp_members WHERE uname=?',$u)) as $r)$rows[]=['u'=>$r['uname'],'k'=>'Joined','v'=>$r['code']];
$work=$t?run('SELECT * FROM sp_work ORDER BY seq'):run("SELECT * FROM sp_work WHERE uname=? OR target=? OR (kind='Assigned' AND room IN (SELECT code FROM sp_members WHERE uname=?)) ORDER BY seq",$u,$u,$u);
foreach($work as $r)$rows[]=['u'=>$r['uname'],'k'=>$r['kind'],'m'=>(int)$r['subject_id'],'v'=>json_decode($r['payload'],true)];
out(['user'=>$u,'events'=>$rows]);
}catch(Throwable $e){fail('Could not process the request. Refresh and try again.');}

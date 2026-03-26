<?php
define('DB_HOST','localhost');define('DB_USER','root');define('DB_PASS','');define('DB_NAME','swiftdrop_db');
function getDB():mysqli{static $c=null;if(!$c){$c=new mysqli(DB_HOST,DB_USER,DB_PASS,DB_NAME);$c->set_charset('utf8mb4');if($c->connect_error)die('DB Error: '.$c->connect_error);}return $c;}
if(session_status()===PHP_SESSION_NONE)session_start();
function e(string $v):string{return htmlspecialchars(strip_tags(trim($v)),ENT_QUOTES,'UTF-8');}
function auth():bool{return isset($_SESSION['user_id']);}
function guard(string $r='../auth/login.php'):void{if(!auth()){header("Location:$r");exit;}}
function me():?array{return $_SESSION['user']??null;}
function role():string{return $_SESSION['user']['role']??'';}
function uploadFile(string $field,string $dir,string $prefix='',array $exts=['jpg','jpeg','png','webp'],int $max=4000000):?string{
  if(empty($_FILES[$field]['tmp_name']))return null;
  $ext=strtolower(pathinfo($_FILES[$field]['name'],PATHINFO_EXTENSION));
  if(!in_array($ext,$exts)||$_FILES[$field]['size']>$max)return null;
  @mkdir($dir,0755,true);
  $name=$prefix.'_'.time().'_'.rand(100,999).'.'.$ext;
  return move_uploaded_file($_FILES[$field]['tmp_name'],$dir.$name)?$name:null;
}

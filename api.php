<?php
session_start();
header('Content-Type: application/json');
try {
 require 'db.php';
 if ($_SERVER['REQUEST_METHOD'] === 'GET') { echo json_encode(['data'=>$pdo->query('SELECT * FROM students ORDER BY id DESC')->fetchAll()]); exit; }
 if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['token']) || !hash_equals($_SESSION['token'], $_POST['token'] ?? '')) { http_response_code(403); echo json_encode(['error'=>'Invalid request. Refresh the page.']); exit; }
 $action = $_POST['action'] ?? '';
 $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
 if ($action === 'delete') {
  if (!$id || $id < 1) throw new InvalidArgumentException('Invalid student ID.');
  $pdo->prepare('DELETE FROM students WHERE id=?')->execute([$id]);
 } elseif (in_array($action,['add','edit'],true)) {
  $fields=['roll_no','full_name','email','phone','gender','dob','department','semester','admission_date','status'];
  $values=[]; foreach($fields as $f) { $v=trim($_POST[$f] ?? ''); if($v==='') throw new InvalidArgumentException('All fields are required.'); $values[]=$v; }
  if(!filter_var($_POST['email'],FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email.');
  foreach(['dob','admission_date'] as $f) { $d=DateTime::createFromFormat('!Y-m-d',$_POST[$f]); if(!$d || $d->format('Y-m-d')!==$_POST[$f]) throw new InvalidArgumentException('Invalid date.'); }
  if(!in_array($_POST['status'],['Active','Inactive','Graduated'],true) || !in_array($_POST['gender'],['Female','Male','Other','Prefer not to say'],true) || !in_array($_POST['semester'],array_map('strval',range(1,8)),true)) throw new InvalidArgumentException('Invalid selection.');
  if($action==='add') $pdo->prepare('INSERT INTO students ('.implode(',',$fields).') VALUES ('.implode(',',array_fill(0,10,'?')).')')->execute($values);
  else { if(!$id || $id<1) throw new InvalidArgumentException('Invalid student ID.'); $values[]=$id; $pdo->prepare('UPDATE students SET '.implode('=?,',$fields).'=? WHERE id=?')->execute($values); }
 } else throw new InvalidArgumentException('Unknown action.');
 echo json_encode(['success'=>true]);
} catch (InvalidArgumentException $e) { http_response_code(422); echo json_encode(['error'=>$e->getMessage()]); }
catch (PDOException $e) { http_response_code(500); echo json_encode(['error'=>$e->getCode()==='23000'?'Roll number already exists.':'Database operation failed. Check database setup and field lengths.']); }

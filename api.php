<?php
session_start(); require_once __DIR__.'/db.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['loggedin'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorised']); exit; }
$input=json_decode((string)file_get_contents('php://input'),true) ?: $_POST;
$entity=$input['entity'] ?? $_GET['entity'] ?? '';
$action=$input['action'] ?? $_GET['action'] ?? 'list';
$allowed=['patients','dentists','appointments','services'];
if(!in_array($entity,$allowed,true)){http_response_code(400);echo json_encode(['error'=>'Invalid entity']);exit;}
try {
  if($action==='list'){echo json_encode(records_all($entity));exit;}
  if($action==='create' || $action==='update'){
    $id=(int)($input['id']??0); $fields=[];
    if($entity==='patients') $fields=['name'=>trim($input['name']??''),'type'=>$input['type']??'new','contact'=>trim($input['contact']??''),'address'=>trim($input['address']??''),'next_visit'=>$input['next_visit']??'','archived'=>!empty($input['archived']),'history'=>$input['history']??[]];
    if($entity==='dentists') $fields=['name'=>trim($input['name']??''),'specialization'=>trim($input['specialization']??''),'contact'=>trim($input['contact']??''),'email'=>trim($input['email']??''),'status'=>$input['status']??'active'];
    if($entity==='appointments') $fields=['patient'=>trim($input['patient']??''),'type'=>$input['type']??'new','service'=>trim($input['service']??''),'datetime'=>$input['datetime']??'','status'=>$input['status']??'pending'];
    if($entity==='services') $fields=['name'=>trim($input['name']??''),'description'=>trim($input['description']??''),'price'=>trim($input['price']??''),'category'=>trim($input['category']??''),'archived'=>!empty($input['archived'])];
    if (($entity==='appointments' && ($fields['patient']==='' || $fields['service']==='')) || ($entity!=='appointments' && ($fields['name']??'')==='')) throw new RuntimeException('Required fields are missing');
    $result=$action==='create'?record_insert($entity,$fields):record_update($entity,$id,$fields);
    if($entity==='patients' && $fields['next_visit']!=='') foreach(records_all('appointments') as $a) if(strcasecmp($a['patient'],$fields['name'])===0) record_update('appointments',(int)$a['id'],['datetime'=>$fields['next_visit']]);
    echo json_encode(['ok'=>(bool)$result,'id'=>$result]); exit;
  }
  if($action==='status' || $action==='archive'){
    $id=(int)($input['id']??0); $fields=$action==='status'?['status'=>$input['status']??'pending']:($entity==='dentists'?['status'=>'archived']:['archived'=>true]);
    if($entity==='appointments' && ($fields['status']??'')==='done'){
      $a=record_find('appointments',$id); if($a){foreach(records_all('patients') as $p) if(strcasecmp($p['name'],$a['patient'])===0){$h=$p['history']??[];$h[]=date('Y-m-d').': '.$a['service'];record_update('patients',(int)$p['id'],['history'=>$h,'type'=>'existing']);}}
    }
    echo json_encode(['ok'=>record_update($entity,$id,$fields)]); exit;
  }
  if($action==='delete'){echo json_encode(['ok'=>record_delete($entity,(int)($input['id']??0))]);exit;}
  throw new RuntimeException('Invalid action');
} catch(Throwable $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}

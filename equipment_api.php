<?php
require_once 'auth.php'; require_login();
header('Content-Type: application/json; charset=utf-8');
$action=$_GET['action']??''; $shop=trim($_GET['shop_code']??'');
if($action==='equipment') {
    $st=$conn->prepare("SELECT DISTINCT eqpt_code,eqpt_name FROM equipment_master WHERE shop_code=? AND is_demo=0 ORDER BY eqpt_name");
    $st->bind_param('s',$shop);$st->execute();$res=$st->get_result();$out=[];
    while($r=$res->fetch_assoc())$out[]=$r;
    echo json_encode($out);
} elseif($action==='sub_equipment') {
    $code=trim($_GET['eqpt_code']??'');
    $st=$conn->prepare("SELECT id,COALESCE(NULLIF(sub_eqpt_name,''),'Main equipment') label FROM equipment_master WHERE shop_code=? AND eqpt_code=? AND is_demo=0 ORDER BY label");
    $st->bind_param('ss',$shop,$code);$st->execute();$res=$st->get_result();$out=[];
    while($r=$res->fetch_assoc())$out[]=$r;
    echo json_encode($out);
} else { http_response_code(400); echo json_encode(['error'=>'Invalid action']); }

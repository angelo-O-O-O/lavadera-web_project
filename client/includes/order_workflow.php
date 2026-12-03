<?php
declare(strict_types=1);

function lavadera_order_notice(mysqli $db,int $userId,int $orderId,string $title,string $message):void{
    try{$type='order';$s=$db->prepare('INSERT INTO notifications(user_id,order_id,type,title,message,is_read,created_at) VALUES(?,?,?,?,?,0,NOW())');$s->bind_param('iisss',$userId,$orderId,$type,$title,$message);$s->execute();}
    catch(Throwable $e){error_log('Order notification failed: '.$e->getMessage());}
}

function lavadera_next_available_machine(mysqli $db,string $type):?array{
    $s=$db->prepare("SELECT machine_id,machine_name FROM washing_machines WHERE LOWER(machine_type)=LOWER(?) AND status='Available' ORDER BY machine_id LIMIT 1 FOR UPDATE");$s->bind_param('s',$type);$s->execute();$row=$s->get_result()->fetch_assoc();return $row?:null;
}

function lavadera_resequence_queues(mysqli $db):void{
    $rows=$db->query("SELECT order_id,queue_lane FROM laundry_orders WHERE order_status IN ('Pending','Confirmed','Waiting for Dryer') AND queue_position IS NOT NULL ORDER BY created_at,order_id")->fetch_all(MYSQLI_ASSOC);$positions=[];$update=$db->prepare('UPDATE laundry_orders SET queue_position=? WHERE order_id=?');
    foreach($rows as $row){$lane=(string)$row['queue_lane'];$positions[$lane]=($positions[$lane]??0)+1;$position=$positions[$lane];$orderId=(int)$row['order_id'];$update->bind_param('ii',$position,$orderId);$update->execute();}
}

function lavadera_assign_queued_orders(mysqli $db):void{
    $orders=$db->query("SELECT order_id,user_id,tracking_no,order_status,queue_lane FROM laundry_orders WHERE order_status IN ('Pending','Confirmed','Waiting for Dryer') AND queue_position IS NOT NULL ORDER BY created_at,order_id FOR UPDATE")->fetch_all(MYSQLI_ASSOC);
    foreach($orders as $order){$lane=(string)$order['queue_lane'];$needsWasher=in_array($lane,['Washer','Washer + Dryer'],true);$needsDryer=in_array($lane,['Dryer','Washer + Dryer'],true);$washer=null;$dryer=null;if($needsWasher){$washer=lavadera_next_available_machine($db,'Washer');if(!$washer)continue;}if($needsDryer){$dryer=lavadera_next_available_machine($db,'Dryer');if(!$dryer)continue;}
        foreach([$washer,$dryer] as $machine){if(!$machine)continue;$machineId=(int)$machine['machine_id'];$s=$db->prepare("UPDATE washing_machines SET status='In Use',cycle_started_at=NULL,cycle_finished_at=NULL WHERE machine_id=? AND status='Available'");$s->bind_param('i',$machineId);$s->execute();}
        $washerId=$washer?(int)$washer['machine_id']:null;$dryerId=$dryer?(int)$dryer['machine_id']:null;$legacyMachineId=$washerId??$dryerId;$orderId=(int)$order['order_id'];$nextStatus=$order['order_status']==='Waiting for Dryer'?'Drying':$order['order_status'];$s=$db->prepare('UPDATE laundry_orders SET machine_id=?,washer_machine_id=?,dryer_machine_id=?,order_status=?,queue_lane=NULL,queue_position=NULL WHERE order_id=?');$s->bind_param('iiisi',$legacyMachineId,$washerId,$dryerId,$nextStatus,$orderId);$s->execute();
        $notice=$order['order_status']==='Waiting for Dryer'?'A dryer is now assigned to your booking '.$order['tracking_no'].'. Your laundry is moving to the drying stage.':'Your booking '.$order['tracking_no'].' has moved forward in the queue. Machines are reserved for your laundry.';lavadera_order_notice($db,(int)$order['user_id'],$orderId,'Machine assigned',$notice);
    }
    lavadera_resequence_queues($db);
}

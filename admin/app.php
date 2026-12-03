<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
$valid = ['dashboard','orders','customers','services','machines','reports','settings'];
$section = (string)($_GET['page'] ?? 'dashboard');
if ($section === 'machine-statuses') { header('Location: actions.php?action=machine-statuses'); exit; }
if (!in_array($section, $valid, true)) { http_response_code(404); $section = 'dashboard'; }
$name = (string)($_SESSION['full_name'] ?? 'Administrator');
$data = ['section'=>$section,'name'=>$name,'rows'=>[],'orders'=>[],'salesPeriod'=>'monthly','salesLabels'=>[],'salesValues'=>[]];
try {
    $db = admin_db();
    if ($section === 'dashboard') {
        $sql = 'SELECT o.order_id,o.tracking_no,o.total_price,o.order_status,o.created_at,u.full_name,s.service_name FROM laundry_orders o LEFT JOIN users u ON u.user_id=o.user_id LEFT JOIN services s ON s.service_id=o.service_id ORDER BY o.created_at DESC';
        $sql .= ' LIMIT 8';
        $data['orders'] = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    if ($section === 'orders') {
        $sql = "SELECT o.order_id,o.tracking_no,o.weight_load,o.total_price,o.order_status,o.created_at,o.delivery_method,o.delivery_address,o.washer_machine_id,o.dryer_machine_id,o.needs_washer,o.needs_dryer,o.needs_folding,o.queue_lane,o.queue_position,o.confirmed_at,u.full_name,s.service_name,s.price service_price,s.pricing_unit,COALESCE(oa.addon_names,'') addon_names,COALESCE(oa.addon_total,0) addon_total,wm.machine_name washer_name,dm.machine_name dryer_name FROM laundry_orders o LEFT JOIN users u ON u.user_id=o.user_id LEFT JOIN services s ON s.service_id=o.service_id LEFT JOIN (SELECT order_id,GROUP_CONCAT(addon_name ORDER BY addon_name SEPARATOR ', ') addon_names,SUM(price) addon_total FROM laundry_order_addons GROUP BY order_id) oa ON oa.order_id=o.order_id LEFT JOIN washing_machines wm ON wm.machine_id=o.washer_machine_id LEFT JOIN washing_machines dm ON dm.machine_id=o.dryer_machine_id ORDER BY o.created_at DESC";
        $data['orders'] = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    if ($section === 'dashboard') {
        $data['total']=(int)$db->query('SELECT COUNT(*) n FROM laundry_orders')->fetch_assoc()['n'];
        $data['pending']=(int)$db->query("SELECT COUNT(*) n FROM laundry_orders WHERE order_status='Pending'")->fetch_assoc()['n'];
        $data['customers']=(int)$db->query("SELECT COUNT(*) n FROM users WHERE role='customer'")->fetch_assoc()['n'];
        $data['revenue']=(float)$db->query("SELECT COALESCE(SUM(total_price),0) n FROM laundry_orders WHERE order_status<>'Cancelled' AND created_at >= DATE_FORMAT(CURRENT_DATE,'%Y-%m-01') AND created_at < DATE_ADD(DATE_FORMAT(CURRENT_DATE,'%Y-%m-01'),INTERVAL 1 MONTH)")->fetch_assoc()['n'];
        $period=(string)($_GET['period']??'monthly'); if(!in_array($period,['weekly','monthly','yearly'],true))$period='monthly'; $data['salesPeriod']=$period;
        if($period==='weekly'){$start=date('Y-m-d',strtotime('monday this week'));$end=date('Y-m-d',strtotime($start.' +7 days'));$labels=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];$expr='WEEKDAY(created_at)+1';$count=7;$offset=1;}
        elseif($period==='yearly'){$start=date('Y-01-01');$end=date('Y-01-01',strtotime('+1 year'));$labels=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];$expr='MONTH(created_at)';$count=12;$offset=1;}
        else{$start=date('Y-m-01');$end=date('Y-m-01',strtotime('+1 month'));$labels=['Week 1','Week 2','Week 3','Week 4'];$expr='CEIL(DAYOFMONTH(created_at)/8)';$count=4;$offset=1;}
        $data['salesLabels']=$labels;$data['salesValues']=array_fill(0,$count,0.0);$stmt=$db->prepare("SELECT $expr bucket,SUM(total_price) revenue FROM laundry_orders WHERE order_status<>'Cancelled' AND created_at>=? AND created_at<? GROUP BY bucket");$stmt->bind_param('ss',$start,$end);$stmt->execute();foreach($stmt->get_result() as $r){$i=(int)$r['bucket']-$offset;if(isset($data['salesValues'][$i]))$data['salesValues'][$i]=(float)$r['revenue'];}$stmt->close();
    }
    if ($section === 'machines') $data['rows']=$db->query('SELECT machine_id,machine_name,machine_type,status,cycle_finished_at,estimated_cycle_minutes FROM washing_machines ORDER BY machine_id')->fetch_all(MYSQLI_ASSOC);
    if ($section === 'services') {
        $column=$db->query("SHOW COLUMNS FROM services LIKE 'estimated_time_minutes'");
        if ($column->num_rows===0) $db->query('ALTER TABLE services ADD COLUMN estimated_time_minutes SMALLINT UNSIGNED DEFAULT NULL');
        $data['rows']=$db->query('SELECT service_id,service_name,laundry_category,price,pricing_unit,description,is_active,estimated_time_minutes FROM services ORDER BY service_id DESC')->fetch_all(MYSQLI_ASSOC);
        $data['addons']=$db->query('SELECT addon_id,addon_name,price,is_active FROM service_addons ORDER BY addon_id')->fetch_all(MYSQLI_ASSOC);
    }
    if ($section === 'customers') {
        $data['rows']=$db->query("SELECT u.user_id,u.full_name,u.email,u.phone,u.created_at,u.is_active,(SELECT COUNT(*) FROM laundry_orders o WHERE o.user_id=u.user_id) total_orders,(SELECT COALESCE(SUM(o.total_price),0) FROM laundry_orders o WHERE o.user_id=u.user_id AND o.order_status<>'Cancelled') total_spent FROM users u WHERE u.role='customer' ORDER BY u.created_at DESC")->fetch_all(MYSQLI_ASSOC);
        $data['totalCustomers']=count($data['rows']); $data['activeCustomers']=count(array_filter($data['rows'],fn($r)=>(int)$r['is_active']===1));
        $data['customerRevenue']=(float)$db->query("SELECT COALESCE(SUM(total_price),0) n FROM laundry_orders WHERE order_status<>'Cancelled'")->fetch_assoc()['n'];
    }
    if ($section === 'settings') {
        $id=(int)$_SESSION['user_id']; $st=$db->prepare("SELECT full_name,email,phone FROM users WHERE user_id=? AND role='admin'"); $st->bind_param('i',$id); $st->execute(); $data['adminProfile']=$st->get_result()->fetch_assoc() ?: ['full_name'=>'','email'=>'','phone'=>'']; $st->close();
        $db->query("CREATE TABLE IF NOT EXISTS system_settings (setting_key varchar(100) NOT NULL PRIMARY KEY, setting_value text DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $rs=$db->query('SELECT setting_key,setting_value FROM system_settings'); $data['shopSettings']=[]; foreach($rs as $r) $data['shopSettings'][$r['setting_key']]=$r['setting_value'];
    }
    if ($section === 'reports') {
        $period=(string)($_GET['period']??'monthly'); if(!in_array($period,['weekly','monthly','yearly'],true))$period='monthly'; $data['salesPeriod']=$period;
        if($period==='weekly'){$start=date('Y-m-d',strtotime('monday this week'));$end=date('Y-m-d',strtotime($start.' +7 days'));$labels=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];$expr='WEEKDAY(created_at)';$count=7;$offset=0;}
        elseif($period==='yearly'){$start=date('Y-01-01');$end=date('Y-01-01',strtotime('+1 year'));$labels=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];$expr='MONTH(created_at)';$count=12;$offset=1;}
        else{$start=date('Y-m-01');$end=date('Y-m-01',strtotime('+1 month'));$labels=['Week 1','Week 2','Week 3','Week 4','Week 5'];$expr='FLOOR((DAYOFMONTH(created_at)-1)/7)';$count=5;$offset=0;}
        $data['reportLabels']=$labels; $data['reportRows']=array_fill(0,$count,['orders'=>0,'sales'=>0.0]);
        $stmt=$db->prepare("SELECT $expr bucket,COUNT(*) orders,SUM(total_price) sales FROM laundry_orders WHERE order_status='Completed' AND created_at>=? AND created_at<? GROUP BY bucket");$stmt->bind_param('ss',$start,$end);$stmt->execute();foreach($stmt->get_result() as $r){$i=(int)$r['bucket']-$offset;if(isset($data['reportRows'][$i]))$data['reportRows'][$i]=['orders'=>(int)$r['orders'],'sales'=>(float)$r['sales']];}$stmt->close();
        $data['revenue']=array_sum(array_column($data['reportRows'],'sales'));$data['completedOrders']=array_sum(array_column($data['reportRows'],'orders'));
        $stmt=$db->prepare("SELECT COUNT(*) n FROM laundry_orders WHERE order_status='Cancelled' AND created_at>=? AND created_at<?");$stmt->bind_param('ss',$start,$end);$stmt->execute();$data['cancelledOrders']=(int)$stmt->get_result()->fetch_assoc()['n'];$stmt->close();
        $data['salesValues']=array_column($data['reportRows'],'sales');$data['salesLabels']=$labels;
        $data['popularServices']=$db->query("SELECT s.service_name,COUNT(*) orders FROM laundry_orders o LEFT JOIN services s ON s.service_id=o.service_id WHERE o.order_status='Completed' GROUP BY o.service_id ORDER BY orders DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    }
} catch (Throwable $e) { error_log('Admin page query failed: '.$e->getMessage()); $data['error']='This page could not load because of a database error. Check the database configuration.'; }
extract($data, EXTR_SKIP);
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
$pageFiles=['dashboard'=>'dashboard.php','orders'=>'laundry_orders.php','customers'=>'customers.php','services'=>'services_pricing.php','machines'=>'washing.machines.php','reports'=>'reports_sales.php','settings'=>'settings.php'];
include __DIR__ . '/pages/' . $pageFiles[$section];
include __DIR__ . '/includes/footer.php';

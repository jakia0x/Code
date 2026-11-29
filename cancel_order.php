<?php
session_start();
require_once "functions.php";
if($_SERVER['REQUEST_METHOD']==='POST') {
    $id=$_POST['order_id']??'';
    $orders=getOrders();
    foreach($orders as &$order) {
        if($order['id']===$id && ($order['customer_id']??'')===session_id() && $order['status']==='Placed') {
            $order['status']='Cancelled';
            break;
        }
    }
    unset($order);
    saveOrders($orders);
}
header("Location: orders.php");
exit;
?>

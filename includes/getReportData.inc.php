<?php
session_start();
date_default_timezone_set('Asia/Dhaka');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_SESSION['admin_access_token'], $_SESSION['csrf_token'], $_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token'])) {
    http_response_code(403);
    echo "<div class='alert alert-danger'>Unauthorized request. Please log in again.</div>";
    exit;
}

if (($_SESSION['admin_access_roll'] ?? '') !== 'SuperAdmin') {
    $now = date('H:i:s');
    if (!isset($_SESSION['logintime'], $_SESSION['logouttime']) ||
        $now < $_SESSION['logintime'] || $now > $_SESSION['logouttime']) {
        http_response_code(403);
        echo "<div class='alert alert-danger'>Outside permitted login hours.</div>";
        exit;
    }
}

include_once "autoloader.inc.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $report_type = $_POST['report_type'] ?? '';
    $date_from = $_POST['date_from'] ?? '';
    $date_to = $_POST['date_to'] ?? '';
    $relatedid = $_POST['relatedid'] ?? '';
    $report_name = $_POST['report_name'] ?? '';


    if ($report_type === '') {
        echo "<div class='alert alert-danger'>Select Report Type</div>";
        exit;
    }


    if ($report_name == 'Product Movement Report') {

        $info = new ProductMovementContr($report_type,$relatedid, $date_from, $date_to); 
     
    }
    
    
    if ($report_name == 'Customer Due Report') {

        $info = new CustomerDueReportContr($report_type,$relatedid, $date_from, $date_to); 
     
    }


       if ($report_name == 'Supplier Due Report') {

        $info = new SupplierDueReportContr($report_type,$relatedid, $date_from, $date_to); 
    }


    if ($report_name == 'Voucher Wise Report') {

    $info = new VoucherReportContr($report_type,$relatedid, $date_from, $date_to); 
    
    }


    if ($report_name == 'Purchase Report') {

    $info = new PurchaseReportContr($report_type, $date_from, $date_to); 
    
    }


    if ($report_name == 'Sales Report') {

    $info = new SalesReportContr($relatedid,$report_type, $date_from, $date_to); 
    
    }

    if ($report_name == 'Sales Return Report') {

    $info = new SalesReturnReportContr($relatedid,$report_type, $date_from, $date_to); 
    
    }


    if ($report_name == 'Stock Report') {

    $info = new StockContr($report_type, $date_from, $date_to); 
    
    }

     if ($report_name == 'Cashbook Report') {

    $info = new CashbookContr($report_type, $date_from); 
    
    }


     if ($report_name == 'Log Report') {

    $info = new LogContr($report_type, $relatedid , $date_from, $date_to); 
    
    }


     if ($report_name == 'Sales Return') {

    $info = new SalesReturnContr($report_type, $relatedid , $date_from, $date_to); 
    
    }
    
    









         $results = $info->Report(); 

        echo $results ;
        exit();


        $reportData = "<div class='alert alert-danger'>Invalid report type</div>";
    
    echo $reportData;
} else {
    echo "<div class='alert alert-danger'>Invalid request method</div>";
}
?>

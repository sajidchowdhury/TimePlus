<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['admin_access_token'])) {
    // Redirect to login if user is not logged in
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['admin_access_token']; // Safe to use

// Now you can proceed to access the session data specific to the user
if (!isset($_SESSION['sales_cart'][$user_id])) {
    $_SESSION['sales_cart'][$user_id] = []; // Initialize the cart if it doesn't exist
}


if (isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {


    $product_id = $_POST['product_id']; 
    $qty = $_POST['qty'];               
    $rate = $_POST['rate'];        
    $invoice = $_POST['invoice'];            
    $customer_id = $_POST['customer_id'];       
    $user_id = $_POST['user_id'];            
    $prev_invoice_date = $_POST['prev_invoice_date'];            
    $invoice_date = $_POST['invoice_date'];            
    $expiry_date  = $_POST['product_stock_select']; // expiry date            
    $product_stock = $_POST['selected_stock']; // current available stock
    $related_id = $_POST['related_id']; 
    $sales_person = $_POST['sales_person'];                 
    $discount = $_POST['discount']; 
    $receive_now = $_POST['receive_now'];                 
    $transaction_by_id = $_POST['transaction_by_id'];      



// Basic validation
if ($product_id == '' || $qty == '' || $rate == '') {   
    echo json_encode(['status' => 'error', 'message' => 'Fill up all data']);
    exit;
}

// Stock check
if ($product_stock < $qty) {
    echo json_encode(['status' => 'error', 'message' => 'Not enough in stock']);
    exit;
}


if($related_id  == 'New'){


$product_key = $product_id . '___' . $expiry_date;


if (!isset($_SESSION['sales_cart'][$user_id])) {
    $_SESSION['sales_cart'][$user_id] = [];
}


    // Check if product already exists in cart
if (!isset($_SESSION['sales_cart'][$user_id][$product_key])) {

        $_SESSION['sales_cart'][$user_id][$product_key] = [
        'product_id' => $product_id,
        'expiry_date' => $expiry_date,
        'quantity' => $qty,
        'price' => $rate
    ];
        echo json_encode(['status' => 'success', 'message' => 'Item added to cart.']);
    } else {
    echo json_encode(['status' => 'error', 'message' => 'Item with same expiry already exists.']);
    }

 exit();


}else{


    $cart_data = [
        [
            'product_id' => $product_id,
            'quantity' => $qty,
            'price' => $rate,
            'expiry_date' => $expiry_date,
            'invoice_id' => $related_id 

        ]
    ];



    include "autoloader.inc.php"; // Include the autoloader for classes


$sales = new SalesContr($related_id, $invoice, $customer_id, $receive_now ,$transaction_by_id , $sales_person , $prev_invoice_date,  $invoice_date ,$discount , $cart_data, $user_id);
$result = json_encode($sales->Action()); 

echo $result;
exit();
}

 

}


if (isset($_POST['action']) && $_POST['action'] == 'delete_from_cart') {


    $item_id = $_POST['item_id']; // Get product ID from AJAX request
    $invoice_id = $_POST['invoice_id']; 
    

if($invoice_id  == 'New'){

 // Check if the product exists in the cart
    if (isset($_SESSION['sales_cart'][$user_id][$item_id])) {
        unset($_SESSION['sales_cart'][$user_id][$item_id]); // Remove the product from the session cart
        echo json_encode(['status' => 'success', 'message' => 'Item removed from cart.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Item not found in cart.']);
    }


}else{

    include "autoloader.inc.php"; // Include the autoloader for classes


$sales = new SalesContr($item_id);
echo json_encode($sales->DeleteAction()); 
 exit();

     

}
  

}


if (isset($_POST['action']) && $_POST['action'] == 'delete_invoice') {


$invoice_id = $_POST['related_id'];


include "autoloader.inc.php"; // Include the autoloader for classes


$sales = new SalesContr($invoice_id);
echo json_encode($sales->DeleteFullInvoice()); 
 exit();


}




if (isset($_POST['action']) && $_POST['action'] == 'submit_cart') {


    $invoice = $_POST['invoice'];          // Get invoice number from form
    $customer_id = $_POST['customer_id'];  // Get supplier name from form
    $user_id = $_SESSION['admin_access_token']; // Get logged-in user ID
    $related_id = $_POST['related_id']; 
    $prev_invoice_date = $_POST['prev_invoice_date']; 
    $invoice_date = $_POST['invoice_date']; 
    $discount = $_POST['discount']; 
    $sales_person = $_POST['sales_person'];                 

    $receive_now = $_POST['receive_now'];                 
    $transaction_by_id = $_POST['transaction_by_id'];                 


if($related_id == 'New' ){

    if (!isset($_SESSION['sales_cart'][$user_id]) || empty($_SESSION['sales_cart'][$user_id])) {
        echo json_encode(['status' => 'error', 'message' => 'No items in the cart.']);
        exit;
    }
  
    // Send cart data to the controller
    $cart_data = $_SESSION['sales_cart'][$user_id];


}else{


    if (!isset($_SESSION['sales_edit_cart'][$user_id]) || empty($_SESSION['sales_edit_cart'][$user_id])) {
        echo json_encode(['status' => 'error', 'message' => 'No items in the cart.']);
        exit;
    }
  
    // Send cart data to the controller
    $cart_data = $_SESSION['sales_edit_cart'][$user_id];



}



    include "autoloader.inc.php"; // Include the autoloader for classes
 
    // Create a new sales Controller object

    $sales = new SalesContr($related_id, $invoice, $customer_id, $receive_now ,$transaction_by_id , $sales_person, $prev_invoice_date,$invoice_date,$discount, $cart_data,$user_id);

        unset($_SESSION['sales_cart'][$user_id]);
        echo $result = json_encode($sales->Action()); 
        exit();

}


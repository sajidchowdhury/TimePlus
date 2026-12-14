<?php 

class Sales extends Dbh {
 
        use SharedFunctionalityTrait;

   protected function CreateData($invoice, $customer_id, $receive_now , $transaction_by_id , $sales_person , $invoice_date, $discount , $cart_data, $user_id) {
    try {
        // Start a transaction
        $pdo = $this->connect();
        if (!$pdo) {
            throw new Exception("Database connection failed.");
        }

        $pdo->beginTransaction(); // ✅ Ensure transaction starts

        // Step 1: Generate new `code`
        $code = $this->generateCode();
        // Step 2: Create `invoice_no`
        $invoice_no =   date("Ymd") . '-' . $code ;



        // Step 3: Insert data into `sales_invoices`
        $created_date = date("Y-m-d H:i:s");
        $time = time() ; 
        $poster = $_SESSION['admin_access_token'] ?? 'system';
        $total_amount = $this->calculateTotalAmount($cart_data);

        $stmt = $pdo->prepare("INSERT INTO sales_invoices (code, invoice_no, customer_id, created_date, sales_person, poster, invoice_date, discount , total_amount,time) 
                                VALUES (:code, :invoice_no, :customer_id, :created_date, :sales_person, :poster, :invoice_date, :discount, :total_amount, :time )");
        $stmt->execute([
            ':code' => $code,
            ':invoice_no' => $invoice_no,
            ':customer_id' => $customer_id,
            ':created_date' => $created_date,
            ':sales_person' => $sales_person,
            ':poster' => $poster,
            ':invoice_date' => $invoice_date,
            ':discount' => $discount,
            ':total_amount' => $total_amount,
            ':time' => $time

        ]);

        // Get the last inserted invoice ID
        $invoice_id = $pdo->lastInsertId();

        // Step 4: Insert data into `sales_invoices_items`
        foreach ($cart_data as  $item) {

            $qty = $item['quantity'];
            $rate = $item['price'];
            $total_price = $qty * $rate;
            $product_id = $item['product_id'];
            $expiry_date = $item['expiry_date'];

            $stmt = $pdo->prepare("INSERT INTO sales_invoices_items (invoice_id, product_id, quantity, price, expiry_date, poster, total_price) 
                                    VALUES (:invoice_id, :product_id, :quantity, :price, :expiry_date , :poster, :total_price)");
            $stmt->execute([
                ':invoice_id' => $invoice_id,
                ':product_id' => $product_id,
                ':quantity' => $qty,
                ':price' => $rate,
                ':expiry_date' => $expiry_date,
                ':poster' => $poster,
                ':total_price' => $total_price
            ]);
        }

      


          // Step 5: Insert transaction and retrieve transaction_id
        $TR = new Transaction();
        $transaction_result = $TR->insertTransaction(
            'debit',
            $total_amount,
            3, // Ledger ID for customer payment
            $customer_id,
            'customer',
            'Cash',
            'Cash',
            'Customer Purchase',
            $invoice_date,
            $invoice_id,
            $time
        );


          
        if ($transaction_result['status'] !== 'success') {
            throw new Exception("Transaction failed: " . $transaction_result['message']);
        }

        $transaction_id = $transaction_result['transaction_id']; // Retrieve transaction_id


        $discount_transaction_id = null;

            if ($discount > 0) {

            $discount  = $total_amount*($discount/100);
            $disTR = new Transaction();
            $discount_result = $disTR->insertTransaction(
                'debit',
                $discount,
                2,
                $customer_id,
                'customer',
                'Cash',
                'Cash',
                'Discount',
                $invoice_date,
                $invoice_id,
                $time
            );

            if ($discount_result['status'] !== 'success') {
                throw new Exception("Discount transaction failed: " . $discount_result['message']);
            }

            $discount_transaction_id = $discount_result['transaction_id'] ?? null;

            }




         $receive_now_id = null;

            if ($receive_now > 0) {

            $transaction_by = ($transaction_by_id == 0 ) ? 'Cash' : 'Bank' ;
            $transaction_by_id = ($transaction_by_id == 0 ) ? NULL : $transaction_by_id ;

            $reVnow = new Transaction();
            $reVnow_result = $reVnow->insertTransaction(

                'credit',                  
                $receive_now,            
                1,                         // Ledger ID for customer payment
                $customer_id,       
                'customer', 
                $transaction_by,
                $transaction_by_id,               
                'Invoice wise receive', 
                $invoice_date,
                $invoice_id,
                $time

            );

            if ($reVnow_result['status'] !== 'success') {
                throw new Exception("transaction failed: " . $reVnow_result['message']);
            }

            $receive_now_id = $reVnow_result['transaction_id'] ?? null;

            }





        // Step 6: Update sales_invoices with transaction_id
        $stmt = $pdo->prepare("UPDATE sales_invoices SET transaction_id = :transaction_id ,  discount_transaction_id = :discount_transaction_id ,  receive_now_id = :receive_now_id  WHERE id = :invoice_id");
        $stmt->execute([
            ':transaction_id' => $transaction_id,
            ':discount_transaction_id' => $discount_transaction_id,
            ':receive_now_id' => $receive_now_id,
            ':invoice_id' => $invoice_id
        ]);

        // Step 7: Commit the transaction
        $pdo->commit();


        return ["status" => "success", "message" => "Invoice created successfully" , "invoice_id" => $invoice_id,"transaction_id" => $transaction_id ];

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ["status" => "error", "message" => $e->getMessage()];
    }
}

   protected function UpdateData($invoice_no, $customer_id, $receive_now,$transaction_by_id , $sales_person, $invoice_date, $discount, $cart_data, $user_id, $invoice_id) {



    try {
        $pdo = $this->connect();
        if (!$pdo) throw new Exception("Database connection failed.");

        $pdo->beginTransaction();

        // Fetch the invoice
        $stmt = $pdo->prepare("SELECT * FROM sales_invoices WHERE id = :invoice_id");
        $stmt->execute([':invoice_id' => $invoice_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$invoice) throw new Exception("Invoice with ID {$invoice_id} not found.");

        // Validate cart
        if (!is_array($cart_data) || empty($cart_data)) {
            throw new Exception('Invalid cart data: ' . json_encode($cart_data));
        }

    

        foreach ($cart_data as $item) {

            if (!isset($item['product_id'], $item['quantity'], $item['price'])) {
                throw new Exception("Incomplete item data.");
            }

            $product_id = (int) $item['product_id'];
            $qty =  $item['quantity'];
            $rate =  $item['price'];
            $expiry_date = $item['expiry_date'];
            $total_price = $qty * $rate;

            // Check if product with same expiry already exists
            $checkStmt = $pdo->prepare("
                SELECT id 
                FROM sales_invoices_items 
                WHERE invoice_id = :invoice_id AND product_id = :product_id AND expiry_date = :expiry_date
            ");
            $checkStmt->execute([
                ':invoice_id' => $invoice_id,
                ':product_id' => $product_id,
                ':expiry_date' => $expiry_date
            ]);
            $existingItem = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($existingItem) && isset($existingItem['id'])) {
                // Update existing item
                $updateStmt = $pdo->prepare("
                    UPDATE sales_invoices_items 
                    SET quantity = :quantity, price = :price, total_price = :total_price 
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    ':quantity' => $qty,
                    ':price' => $rate,
                    ':total_price' => $total_price,
                    ':id' => $existingItem['id']
                ]);
            } else {

                // Insert new item
                $insertStmt = $pdo->prepare("
                    INSERT INTO sales_invoices_items 
                    (invoice_id, product_id, quantity, price, expiry_date, poster, total_price) 
                    VALUES (:invoice_id, :product_id, :quantity, :price, :expiry_date, :poster, :total_price)
                ");
                $insertStmt->execute([
                    ':invoice_id' => $invoice_id,
                    ':product_id' => $product_id,
                    ':quantity' => $qty,
                    ':price' => $rate,
                    ':expiry_date' => $expiry_date,
                    ':poster' => $_SESSION['admin_access_token'] ?? 'system',
                    ':total_price' => $total_price
                ]);
            }
        }

        // Recalculate total amount
        $totalStmt = $pdo->prepare("SELECT SUM(total_price) AS total_amount FROM sales_invoices_items WHERE invoice_id = :invoice_id");
        $totalStmt->execute([':invoice_id' => $invoice_id]);
        $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
        $new_total_amount = $totalRow['total_amount'] ?? 0;

        // Update financial transactions
        $TR = new Transaction();

        // Main transaction update
        $result1 = $TR->updateTransaction(
            'debit',
            $new_total_amount,
            3,
            $customer_id,
            'customer',
            'Cash',
            'Cash',
            'Customer Purchase',
            $invoice_date,
            $invoice['transaction_id']
        );
        if (!$result1 || $result1['status'] === 'error') {
            throw new Exception("Main transaction update failed: " . ($result1['message'] ?? 'Unknown error'));
        }


// Initialize
$result2 = [];
$result3 = [];
$Actualdiscount = $new_total_amount * ($discount / 100);
$transaction_by = ($transaction_by_id == 0) ? 'Cash' : 'Bank';
$transaction_by_id = ($transaction_by_id == 0) ? null : $transaction_by_id;

    // ----- Handle Discount Transaction -----
if (!empty($invoice['discount_transaction_id'])) {
    $Actualdiscount = $new_total_amount * ($discount / 100);

    $result2 = $TR->updateTransaction(
        'debit',
        $Actualdiscount,
        2,
        $customer_id,
        'customer',
        'Cash',
        'Cash',
        'Discount',
        $invoice_date,
        $invoice['discount_transaction_id']
    );

    $discount_transaction_id = $invoice['discount_transaction_id'];
} elseif ($discount > 0) {
    $Actualdiscount = $new_total_amount * ($discount / 100);

    $result2 = $TR->insertTransaction(
        'debit',
        $Actualdiscount,
        2,
        $customer_id,
        'customer',
        'Cash',
        'Cash',
        'Discount',
        $invoice_date,
        $invoice_id
    );

    if (is_array($result2) && isset($result2['transaction_id'])) {
        $discount_transaction_id = $result2['transaction_id'];
    } else {
        throw new Exception("Discount transaction insert failed: " . json_encode($result2));
    }
} else {
    $discount_transaction_id = null;
    $result2 = ['status' => 'success'];
}

// Final check for discount
if (!is_array($result2) || ($result2['status'] ?? '') === 'error') {
    throw new Exception("Discount transaction failed: " . ($result2['message'] ?? 'Unknown error'));
}

// ----- Handle Receive Now Transaction -----
if (!empty($invoice['receive_now_id'])) {
    $result3 = $TR->updateTransaction(
        'credit',
        $receive_now,
        1,
        $customer_id,
        'customer',
        $transaction_by,
        $transaction_by_id,
        'Invoice wise receive',
        $invoice_date,
        $invoice['receive_now_id']
    );

    $receive_now_id = $invoice['receive_now_id'];
} elseif ($receive_now > 0) {
    $result3 = $TR->insertTransaction(
        'credit',
        $receive_now,
        1,
        $customer_id,
        'customer',
        $transaction_by,
        $transaction_by_id,
        'Invoice wise receive',
        $invoice_date,
        $invoice_id
    );

    if (is_array($result3) && isset($result3['transaction_id'])) {
        $receive_now_id = $result3['transaction_id'];
    } else {
        throw new Exception("Receive transaction insert failed: " . json_encode($result3));
    }
} else {
    $receive_now_id = null;
    $result3 = ['status' => 'success'];
}

// Final check for receive now
if (!is_array($result3) || ($result3['status'] ?? '') === 'error') {
    throw new Exception("Receive now transaction failed: " . ($result3['message'] ?? 'Unknown error'));
}



        $createddate = date("Y-m-d H:i:s");


     // Update invoice
$updateInvoiceStmt = $pdo->prepare("
    UPDATE sales_invoices 
    SET total_amount = :total_amount, 
        invoice_date = :invoice_date, 
        created_date = :created_date, 
        discount = :discount, 
        customer_id = :customer_id, 
        sales_person = :sales_person, 
        discount_transaction_id = :discount_transaction_id, 
        receive_now_id = :receive_now_id
    WHERE id = :invoice_id
");

$updateInvoiceStmt->execute([
    ':total_amount' => $new_total_amount,
    ':invoice_date' => $invoice_date,
    ':created_date' => $createddate , 
    ':discount' => $discount,
    ':customer_id' => $customer_id,
    ':sales_person' => $sales_person,
    ':discount_transaction_id' => $discount_transaction_id,
    ':receive_now_id' => $receive_now_id,
    ':invoice_id' => $invoice_id
]);

        $pdo->commit();

        return [
            "status" => "success",
            "message" => 'Invoice Update Success',
            "invoice_id" => $invoice_id,
            "transaction_id" => $invoice['transaction_id']
        ];

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
 if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    return [
        "status" => "error",
        "message" => "Error: " . $e->getMessage()
    ];
        }
        return [
            "status" => "error",
            "message" => "Error: " . $e->getMessage()
        ];
    }
}





   public function DeleteItem($item_id) {
    $pdo = null;

    try {
        // Step 1: Connect to the database
        $pdo = $this->connect();
        if (!$pdo) {
            throw new Exception("Database connection failed.");
        }

        // Step 2: Start transaction
        $pdo->beginTransaction();

        // Step 3: Fetch item and invoice info
        $stmt = $pdo->prepare("
            SELECT 
                CONCAT(C.code, ' ', C.product_description) AS ProductName,
                B.invoice_no,
                B.transaction_id,
                A.invoice_id,
                A.total_price 
            FROM sales_invoices_items A
            JOIN sales_invoices B ON A.invoice_id = B.id
            JOIN setup_product C ON A.product_id = C.id
            WHERE A.id = :item_id
        ");
        if (!$stmt->execute([':item_id' => $item_id])) {
            throw new Exception("Failed to fetch item info.");
        }

        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            throw new Exception("Item with ID $item_id not found.");
        }

        $invoice_id = (int)$item['invoice_id'];
        $item_price = (float)$item['total_price'];
        $product_name = $item['ProductName'];
        $invoice_no = $item['invoice_no'];
        $log_message = "$product_name deleted from invoice $invoice_no.";

        // Step 4: Delete the item
        $stmt = $pdo->prepare("DELETE FROM sales_invoices_items WHERE id = :item_id");
        if (!$stmt->execute([':item_id' => $item_id])) {
            throw new Exception("Failed to delete item from invoice.");
        }

        // Step 5: Recalculate invoice total
        $stmt = $pdo->prepare("SELECT SUM(total_price) AS new_total FROM sales_invoices_items WHERE invoice_id = :invoice_id");
        if (!$stmt->execute([':invoice_id' => $invoice_id])) {
            throw new Exception("Failed to recalculate invoice total.");
        }

        $new_total = $stmt->fetchColumn();
        $new_total = $new_total ? (float)$new_total : 0;

        // Step 6: Update invoice total
        $stmt = $pdo->prepare("UPDATE sales_invoices SET total_amount = :new_total WHERE id = :invoice_id");
        if (!$stmt->execute([':new_total' => $new_total, ':invoice_id' => $invoice_id])) {
            throw new Exception("Failed to update invoice total.");
        }


    // Step 6: Update transaction
        $stmt = $pdo->prepare("UPDATE account_transaction SET amount = :new_total WHERE id = :transaction_id");
        if (!$stmt->execute([':new_total' => $new_total, ':transaction_id' => $item['transaction_id']])) {
            throw new Exception("Failed to update invoice total.");
        }

       

        // Step 7: Log the action
        if (!$this->logAction('Delete Sales Invoice Item', $log_message)) {
            throw new Exception("Failed to log delete action.");
        }

        // Step 8: Commit the transaction
        $pdo->commit();

        return ["status" => "success", "message" => "Item deleted and invoice updated successfully."];

    } catch (Exception $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ["status" => "error", "message" => "Error: " . $e->getMessage()];
    }
}




public function DeleteInvoice($invoice_id) {
    $pdo = null;

    try {
        // Step 1: Connect to the database
        $pdo = $this->connect();
        if (!$pdo) {
            throw new Exception("Database connection failed.");
        }

        // Step 2: Begin transaction
        $pdo->beginTransaction();

        // Step 3: Fetch invoice details
        $stmt = $pdo->prepare("
            SELECT 
                B.customer_name, 
                A.total_amount, 
                A.invoice_no, 
                A.transaction_id, 
                A.discount_transaction_id 
            FROM sales_invoices A 
            JOIN setup_customer B ON A.customer_id = B.id 
            WHERE A.id = :invoice_id
        ");
        if (!$stmt->execute([':invoice_id' => $invoice_id])) {
            throw new Exception("Failed to fetch invoice data.");
        }

        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$invoice) {
            throw new Exception("Invoice not found with ID: $invoice_id");
        }

        $log_message = "Invoice no {$invoice['invoice_no']} deleted with amount {$invoice['total_amount']}. Customer: {$invoice['customer_name']}";

        // Step 4: Delete related items
        $stmt = $pdo->prepare("DELETE FROM sales_invoices_items WHERE invoice_id = :invoice_id");
        if (!$stmt->execute([':invoice_id' => $invoice_id])) {
            throw new Exception("Failed to delete invoice items.");
        }

        // Step 5: Delete customer payment transaction (if exists)
        if (!empty($invoice['transaction_id'])) {
            $stmt = $pdo->prepare("DELETE FROM account_transaction WHERE id = :transaction_id");
            if (!$stmt->execute([':transaction_id' => $invoice['transaction_id']])) {
                throw new Exception("Failed to delete related transaction.");
            }
        }

        // Step 6: Delete discount transaction (if exists)
        if (!empty($invoice['discount_transaction_id'])) {
            $stmt = $pdo->prepare("DELETE FROM account_transaction WHERE id = :discount_transaction_id");
            if (!$stmt->execute([':discount_transaction_id' => $invoice['discount_transaction_id']])) {
                throw new Exception("Failed to delete discount transaction.");
            }
        }

        // Step 7: Delete the invoice
        $stmt = $pdo->prepare("DELETE FROM sales_invoices WHERE id = :invoice_id");
        if (!$stmt->execute([':invoice_id' => $invoice_id])) {
            throw new Exception("Failed to delete invoice.");
        }

        // Step 8: Log the deletion
        if (!$this->logAction('Delete Sales Invoice', $log_message)) {
            throw new Exception("Failed to log invoice deletion.");
        }

        // Step 9: Commit transaction
        $pdo->commit();

        return ["status" => "success", "message" => "Invoice deleted successfully."];

    } catch (Exception $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ["status" => "error", "message" => "Error: " . $e->getMessage()];
    }
}




    private function generateCode() {
        // Get the last `code` from `sales_invoices`
        $stmt = $this->connect()->query("SELECT code FROM sales_invoices ORDER BY id DESC LIMIT 1");
        $lastCode = $stmt->fetchColumn();

        if (!$lastCode) {
            return "0001"; // Start from 0001 if no record exists
        }

        // Increment the last code (convert to integer, add 1, then format as 4 digits)
        return str_pad((int)$lastCode + 1, 4, '0', STR_PAD_LEFT);
    }

private function calculateTotalAmount($cart_data) { 
    $total = 0;
    foreach ($cart_data as $item) {
        $total += $item['quantity'] * $item['price'];
    }
    return $total;
}


  public function InvoiceItems($invoice_id) {
        $sql = "
            SELECT
                A.product_id,
                A.expiry_date,
                SUM(A.quantity) AS Totalquantity,
                SUM(A.total_price) / NULLIF(SUM(A.quantity), 0) AS price,
                B.product_orgin,
                B.code,
                B.product_description,
                B.pack_size
            FROM sales_invoices_items A
            JOIN setup_product B ON A.product_id = B.id
            WHERE A.invoice_id = :invoice_id
            GROUP BY
                A.product_id,
                A.expiry_date,
                B.product_orgin,
                B.code,
                B.product_description,
                B.pack_size
            ORDER BY A.product_id, A.expiry_date
        ";

        $stmt = $this->connect()->prepare($sql);
        $stmt->bindValue(':invoice_id', $invoice_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($result) ? $result : [];
    }



  public function AllInvoice() {
      
           $pdo = $this->connect();

        $stmt = $this->connect()->prepare('SELECT A.*  FROM sales_invoices A ');
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result as $row) { 
            
            $b = $row['invoice_no'];
            $c = explode('-',$b);
$InvoiceNo = $c[1] .'-' . $c[0];
$id = $row['id'];
$updateInvoiceStmt = $pdo->prepare("
    UPDATE sales_invoices 
    SET InvoiceNo = :InvoiceNo
    WHERE id = :id
");
$updateInvoiceStmt->execute([
    ':InvoiceNo' => $InvoiceNo,
    ':id' => $id
]);

        }

        }



  public function InvoiceDetailsOnReturn($invoice_id) {
        $sql = "
            SELECT
                CONCAT(B.product_description, ' ', B.pack_size) AS productdescription,
                s.product_id,
                s.quantity,
                s.price,
                s.expiry_date,
                s.quantity AS sold_qty,
                COALESCE(r.returned_qty, 0) AS returned_qty,
                s.quantity - COALESCE(r.returned_qty, 0) AS remaining_qty
            FROM (
                SELECT
                    invoice_id,
                    product_id,
                    expiry_date,
                    SUM(quantity) AS quantity,
                    SUM(total_price) / NULLIF(SUM(quantity), 0) AS price
                FROM sales_invoices_items
                WHERE invoice_id = :sales_invoice_id
                GROUP BY invoice_id, product_id, expiry_date
            ) s
            JOIN setup_product B ON s.product_id = B.id
            LEFT JOIN (
                SELECT
                    h.sales_id,
                    i.product_id,
                    i.expiry_date,
                    SUM(i.quantity) AS returned_qty
                FROM sales_return_items i
                JOIN sales_return h ON i.invoice_id = h.id
                WHERE h.sales_id = :return_invoice_id
                GROUP BY h.sales_id, i.product_id, i.expiry_date
            ) r
                ON s.product_id = r.product_id
                AND s.expiry_date <=> r.expiry_date
                AND s.invoice_id = r.sales_id
        ";

        $stmt = $this->connect()->prepare($sql);
        $stmt->bindValue(':sales_invoice_id', $invoice_id, PDO::PARAM_INT);
        $stmt->bindValue(':return_invoice_id', $invoice_id, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($result) ? $result : [];
    }
  public function InvoiceDetails($invoice_id) {
        $stmt = $this->connect()->prepare('SELECT 
    A.*, 
    B.customer_name, 
    B.customer_phone, 
    C.employee_name, 
    C.employee_name AS salesPerson,
    B.address AS customer_address,
    IFNULL(D.amount, 0) AS PaidNow
FROM 
    sales_invoices A
JOIN 
    setup_customer B ON A.customer_id = B.id
JOIN 
    admin C ON A.sales_person = C.id
LEFT JOIN 
    account_transaction D ON A.receive_now_id = D.id
WHERE   A.id = :invoice_id');
        $stmt->bindParam(':invoice_id', $invoice_id, PDO::PARAM_INT); 
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
        return $data ?: null;
    }


public function convertToBangladeshiWords($number) {
    $words = array(
        '0' => 'Zero', '1' => 'One', '2' => 'Two', '3' => 'Three',
        '4' => 'Four', '5' => 'Five', '6' => 'Six', '7' => 'Seven',
        '8' => 'Eight', '9' => 'Nine', '10' => 'Ten',
        '11' => 'Eleven', '12' => 'Twelve', '13' => 'Thirteen',
        '14' => 'Fourteen', '15' => 'Fifteen', '16' => 'Sixteen',
        '17' => 'Seventeen', '18' => 'Eighteen', '19' => 'Nineteen',
        '20' => 'Twenty', '30' => 'Thirty', '40' => 'Forty',
        '50' => 'Fifty', '60' => 'Sixty', '70' => 'Seventy',
        '80' => 'Eighty', '90' => 'Ninety'
    );

    $digits = ['', 'Hundred', 'Thousand', 'Lakh', 'Crore'];

    if ($number == 0) return 'Zero';

    $result = '';

    $num = str_pad($number, 9, '0', STR_PAD_LEFT);
    $crore = (int)substr($num, 0, 2);
    $lakh = (int)substr($num, 2, 2);
    $thousand = (int)substr($num, 4, 2);
    $hundred = (int)substr($num, 6, 1);
    $rest = (int)substr($num, 7, 2);

    if ($crore > 0) {
        $result .= $this->numToWords($crore, $words) . ' Crore ';
    }
    if ($lakh > 0) {
        $result .= $this->numToWords($lakh, $words) . ' Lakh ';
    }
    if ($thousand > 0) {
        $result .= $this->numToWords($thousand, $words) . ' Thousand ';
    }
    if ($hundred > 0) {
        $result .= $words[$hundred] . ' Hundred ';
    }
    if ($rest > 0) {
        $result .= 'and ' . $this->numToWords($rest, $words);
    }

    return trim($result);
}

function numToWords($n, $words) {
    if ($n <= 20) return $words[$n];
    elseif ($n < 100) {
        $tens = ((int)($n / 10)) * 10;
        $unit = $n % 10;
        return $words[$tens] . ($unit ? ' ' . $words[$unit] : '');
    }
    return '';
}




    }

    
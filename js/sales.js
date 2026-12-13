$(document).ready(function() {
    $("#productSearch").select2({
        placeholder: "Search for a product...",
        ajax: {
            url: "includes/product_search.inc.php", // Path to your PHP file
            dataType: "json",
            delay: 250, // Delay before sending the request
            data: function(params) {
                return {
                    q: params.term // Pass search term to PHP file
                };
            },
            processResults: function(data) {
                return {
                    results: data.items // Format the response

                };
            },
            cache: true
        },
        escapeMarkup: function(markup) {
            return markup; // Allow HTML formatting in results
        }
    });

     $("#productSearch").on('select2:select', function(e) {
        var product_id = e.params.data.id; // Get the selected product's ID
        var price = e.params.data.price; 

        document.getElementById('sales_rate').value = price; 
        // Call the FindStock function with the selected product_id
        FindStock(product_id);
        
        document.getElementById('qty').focus();

    });


});


function FindStock(product_id) {


    $.ajax({
        url: 'includes/find_stock.inc.php',
        method: 'GET',
        data: { product_id: product_id },
     success: function(response) {
    try {
        const data = JSON.parse(response);
        console.log(data);

        const select = document.getElementById('product_stock_select');
        select.innerHTML = '<option value="">Select stock</option>';

        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.expiry_date;
            option.textContent = `Expiry: ${item.expiry_date} - Stock: ${item.stock}`;
            option.setAttribute('data-stock', item.stock);
            select.appendChild(option);
        });
    } catch (e) {
        console.error("JSON error:", e, "\nRaw response:", response);
    }
},
        error: function(xhr, status, error) {
            console.error('Error:', error);
        }
    });
}


$('#submit').click(function(e) {
    e.preventDefault();

    var product_id = $('#productSearch').val();
    var qty = $('#qty').val();
    var rate = $('#sales_rate').val();
    var product_stock = $('#product_stock').val();
    var related_id = $('#related_id').val();
    var invoice = $('#invoice').val();
    var customer_id = $('#customer_id').val();
    var user_id = $('#user_id').val();
    var prev_invoice_date = $('#prev_invoice_date').val();
    var invoice_date = $('#invoice_date').val();
    var discount = $('#discount_percentage').val();
    var sales_person = $('#sales_person').val();
    var cart_data = $('#cart_dataArray').val();
    var transaction_by_id = $('#transaction_by_id').val();
    var receive_now = $('#receive_now').val();

    var product_stock_select = $('#product_stock_select').val();
    var selected_stock = parseInt($('#product_stock_select option:selected').data('stock') || 0);

    $.ajax({
        url: 'includes/SalesSessionData.inc.php',
        type: 'POST',
        data: {
            action: 'add_to_cart',
            product_id: product_id,
            qty: qty,
            product_stock:product_stock,
            rate: rate,
            related_id: related_id,
            invoice: invoice,
            customer_id: customer_id,
            user_id: user_id,
            discount: discount,
            sales_person: sales_person,
            prev_invoice_date: prev_invoice_date,
            invoice_date: invoice_date,
            product_stock_select: product_stock_select,
            selected_stock: selected_stock,
            transaction_by_id: transaction_by_id,
            receive_now: receive_now


        },
        success: function(response) {
            var result = JSON.parse(response);
            console.log(response);

            Swal.fire({
                icon: result.status, // Show correct icon
                title: result.message,
                showConfirmButton: false,
                timer: 2000
              });

            if (result.status == 'success') {
                loadCart(related_id); // Reload the cart items (this function is for rendering the cart items dynamically)
            }
        }
    });
});

$(document).on('click', '.delete-item', function() {
    var item_id = $(this).data('item_id'); // Get the product ID from the data attribute
    var invoice_id = $('#related_id').val();


    $.ajax({
        url: 'includes/SalesSessionData.inc.php',
        type: 'POST',
        data: {
            action: 'delete_from_cart',
            item_id: item_id,
            invoice_id: invoice_id
        },
        success: function(response) {
            var result = JSON.parse(response);
            console.log(result);

            Swal.fire({
                icon: 'success', // Show correct icon
                title: result.message,
                showConfirmButton: false,
                timer: 2000
              });
            if (result.status === 'success') {
                loadCart(invoice_id); // Reload the cart after deletion
            }
        }
    });
});



$('#finalSubmit').click(function(e) { 
    e.preventDefault();

    var invoice = $('#invoice').val();
    var customer_id = $('#customer_id').val();
    var sales_person = $('#sales_person').val();
    var countItem = $('#countItem').val();
    var related_id = $('#related_id').val();
    var prev_invoice_date = $('#prev_invoice_date').val();
    var invoice_date = $('#invoice_date').val();
    var discount = $('#discount_percentage').val();
    var transaction_by_id = $('#transaction_by_id').val();
    var receive_now = $('#receive_now').val();

   
    if (countItem < 1) {
        Swal.fire({
            icon: 'error',
            title: 'No item added',
            showConfirmButton: false,
            timer: 2000
        });
        return false;
    }

    if (invoice === '' || customer_id === '' || sales_person === '' ) {
        Swal.fire({
            icon: 'error',
            title: 'Fill up all data',
            showConfirmButton: false,
            timer: 2000
        });
        return false;
    }

    $.ajax({
        url: 'includes/SalesSessionData.inc.php',
        type: 'POST',
        data: {
            action: 'submit_cart',
            invoice: invoice,
            customer_id: customer_id,
            sales_person: sales_person, 
            related_id: related_id,
            invoice_date: invoice_date,
            prev_invoice_date: prev_invoice_date,
            transaction_by_id: transaction_by_id,
            discount: discount,
            receive_now: receive_now,
            cart_data: JSON.stringify(sessionStorage.getItem('cartData')) 
        }
    })
    .done(function(response) {
        console.log(response);

        let result;
        try {
            result = JSON.parse(response);
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid response from server',
                text: response,
                showConfirmButton: true
            });
            return;
        }

        Swal.fire({
            icon: result.status === 'success' ? 'success' : 'error',
            title: result.message,
            showConfirmButton: true,
            timer: 2000
        });

        if (result.status === 'success') {
            sessionStorage.removeItem('cartData');
            loadCart(related_id);
            $('#productSearch').val(null).trigger('change');
            $('#rate').val('');
            $('#qty').val('');

            let invoiceUrl = "invoice.php?invoice=" + encodeURIComponent(result.invoice_id);
            window.open(invoiceUrl, "_blank");
        }
    })
    .fail(function(jqXHR, textStatus, errorThrown) {
        Swal.fire({
            icon: 'error',
            title: 'Request Failed',
            text: textStatus + ' - ' + errorThrown,
            showConfirmButton: true
        });
        console.error("AJAX error:", textStatus, errorThrown);
    });
});



function Calculate() {

    const subtotalField = document.getElementById('subtotal');
    const discountPercentField = document.getElementById('discount_percentage');
    const actualDiscountField = document.getElementById('actual_discount');
    const invoicePriceField = document.getElementById('invoicePrice');
    const receiveNowField = document.getElementById('receive_now');
    const invoiceDueField = document.getElementById('invoice_Due');


 function updateInvoiceDue() {
    if (!invoiceDueField) return; // prevents error if element is missing

    let invoicePrice = parseFloat(invoicePriceField.value) || 0;
    let receiveNow = parseFloat(receiveNowField.value) || 0;

    let due = invoicePrice - receiveNow;
    invoiceDueField.value = due.toFixed(2);
}



    function updateFromDiscountPercent() {
        let subtotal = parseFloat(subtotalField.value) || 0;
        let percent = parseFloat(discountPercentField.value) || 0;
        let discountAmount = (subtotal * percent) / 100;

        actualDiscountField.value = discountAmount.toFixed(2);
        invoicePriceField.value = (subtotal - discountAmount).toFixed(2);
        updateInvoiceDue();
    }

    function updateFromDiscountAmount() {
        let subtotal = parseFloat(subtotalField.value) || 0;
        let discountAmount = parseFloat(actualDiscountField.value) || 0;
        let percent = (subtotal > 0) ? (discountAmount / subtotal) * 100 : 0;

        discountPercentField.value = percent.toFixed(2);
        invoicePriceField.value = (subtotal - discountAmount).toFixed(2);
        updateInvoiceDue();
    }

    discountPercentField.addEventListener('input', updateFromDiscountPercent);
    actualDiscountField.addEventListener('input', updateFromDiscountAmount);
    receiveNowField.addEventListener('input', updateInvoiceDue);


}

function loadCart(related_id) {
    $.ajax({
        url: 'sales_cart.php?id=' + related_id, // URL for your cart page
        type: 'GET',
        success: function(response) {
            $('#load_cart').html(response); // Update the cart container with new content
        }
    });
}

$(".js-example-tags").select2({
    tags: true
  });
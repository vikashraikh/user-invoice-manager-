jQuery(document).ready(function($) {
    $('.delete-invoice').on('click', function(e) {
        e.preventDefault();

        var button = $(this);
        var invoiceId = button.data('id');
        var deleteType = button.data('type'); // Get the type (invoice or client)

        if (!deleteType) {
            alert('Missing type attribute (invoice or client)');
            return;
        }

        if (confirm('Are you sure you want to delete this ' + deleteType + '?')) {
            $.ajax({
                url: invoice_ajax_obj.ajax_url,
                type: 'POST',
                data: {
                    action: 'delete_invoice',
                    id: invoiceId,
                    type: deleteType, // Pass the type
                    nonce: invoice_ajax_obj.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#invoice-row-' + invoiceId).fadeOut(300, function() {
                            $(this).remove();
                        });
                        location.reload();
                    } else {
                        alert('Error: ' + response.data);
                    }
                },
                error: function(xhr, status, error) {
                    alert('AJAX error: ' + error);
                }
            });
        }
    });
});



jQuery(document).ready(function($) {
    // 1) On page load: recalculate every row
    $('.row-cols-4').each(function() {
      recalcRow($(this));
    });
  
    // 2) On any change to price or tax: recalculate that single row
    $(document).on('input change', 'input[name="invoice_price[]"], select[name="invoice_tax[]"]', function() {
      recalcRow($(this).closest('.row-cols-4'));
    });
  
    // helper to recalc a single row
    function recalcRow($row) {
      var price = parseFloat( $row.find('input[name="invoice_price[]"]').val() ) || 0;
      var tax   = $row.find('select[name="invoice_tax[]"]').val();
      var total = price;
      if ( tax === '18%' ) {
        total = price + (price * 0.18);
      }
      $row.find('input[name="total_invoice[]"]').val( total.toFixed(2) );
    }
  });
  
  


jQuery(document).ready(function($) {
    function calculateRowTotal(row) {
        var price = parseFloat(row.find('input[name="invoice_price[]"]').val()) || 0;
        var tax = row.find('select[name="invoice_tax[]"]').val();
        var totalField = row.find('input[name="total_invoice[]"]');

        var total = price;
        if (tax === '18%') {
            total = price + (price * 0.18);
        }

        totalField.val(total.toFixed(2)); // Fill row total
    }

    function calculateSummary() {
        var subtotal = 0;
        var totalTax = 0;

        $('input[name="invoice_price[]"]').each(function() {
            var price = parseFloat($(this).val()) || 0;
            subtotal += price;
        });

        $('select[name="invoice_tax[]"]').each(function(index) {
            var tax = $(this).val();
            var price = parseFloat($('input[name="invoice_price[]"]').eq(index).val()) || 0;

            if (tax === '18%') {
                totalTax += price * 0.18;
            }
        });

        var grandTotal = subtotal + totalTax;

        // Update summary table
        $('#sub_total').text('₹' + subtotal.toFixed(2));
        $('#tax_amount').text('₹' + totalTax.toFixed(2));
        $('#grand_total').text('₹' + grandTotal.toFixed(2));
    }

    $(document).on('input change', 'input[name="invoice_price[]"], select[name="invoice_tax[]"]', function() {
        var row = $(this).closest('.row-cols-4');
        calculateRowTotal(row);
        calculateSummary();
    });

    // Initial calculation if fields are pre-filled
    calculateSummary();
});






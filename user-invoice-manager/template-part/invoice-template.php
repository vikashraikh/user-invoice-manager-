<?php
   $logo_path = plugin_dir_path(__FILE__);
   echo $logo_path;
    global $wpdb;

    $table = $wpdb->prefix . 'custom_invoices';

    $invoice = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $invoice_id));
    // $user_table = $wpdb->prefix . 'custom_users';
    // $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM $user_table WHERE id = %d", $user_id));
   global $wpdb;

   // Get invoice and client details (1 row)
   $userdatas = $wpdb->get_row(
  $wpdb->prepare(
      "SELECT 
          ci.*, 
          c.name, 
          c.address, 
          c.user_email,
          c.user_tel,
          c.gst_number, 
          c.other, 
          c.city,
          c.state,
          c.country
      FROM {$wpdb->prefix}custom_invoices AS ci
      INNER JOIN {$wpdb->prefix}clients AS c ON ci.client_id = c.id
      WHERE ci.id = %d",
      $invoice_id
  )
);

$invoice_items = $wpdb->get_results(
  $wpdb->prepare(
      "SELECT 
          item_desc, 
          invoice_tax, 
          invoice_price, 
          total_invoice 
      FROM {$wpdb->prefix}invoice_details 
      WHERE invoice_id = %d",
      $invoice_id
  )
);


 
   
    if (!$invoice) {

        wp_die('Invoice not found.');

    }

?>

  <style>

    body {
      font-family: Arial, sans-serif;
      color: #333;
      margin: 0;
      padding: 0;
      background: #f4f4f4;
    }
    .header {
      border-bottom: 2px solid #0a6ebd;
      padding-bottom: 15px;
      margin-bottom: 20px;
    }
    .header .logo {
      max-width: 200px;
    }
    .header  h2 {
      margin: 0 0 5px;
      color: #0a6ebd;
    }
    .party-info {
      display: flex;
      justify-content: space-between;
      margin-bottom: 20px;
      flex-wrap: nowrap;
    }
    .party {
      width: 48%;
      border: 1px solid #ddd;
      padding: 10px;
    }
    .party h3 {
      margin-top: 0;
      color: #0a6ebd;
    }
    .items table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    .items th, .items td {
      border: 1px solid #0a6ebd;
      padding: 8px;
      font-size: 14px;
    }

    .items th {
      background: #f0f8ff;
      text-align: center;
    }
    .totals {
      margin-bottom: 30px;
      margin-left: 70%;
    }
    .totals table {
      border-collapse: collapse;
    }
    .totals th, .totals td {
      padding: 6px;
      font-size: 14px;
    }
    .totals th {
      text-align: left;
    }
    .signature {
      margin-top: 40px;
      text-align: right;
    }
    .signature img {
      max-width: 200px;
      display: block;
      margin: 0 auto;
    }
    .note {
      margin-top: 30px;
      font-size: 12px;
      color: #555;
    }

  </style>

  <div class="invoice-container">

    <!-- Header -->

    <div class="header">
    <table style="width:100%">
      <tr>
        <td style="width: 50%; margin-bottom: 30px;">
          <img src="<?php echo $logo_path; ?>logo.png" alt="SleekBill" width="150" style="max-width:100%;">
        </td>
        <td style="width: 50%; text-align: right;">
          <div><strong>Invoice Number</strong></div>
          <h2 style="color:#0a6ebd"><?php echo esc_html($invoice->invoice_number); ?></h2>
          <div>Invoice Date: <?php echo esc_html($invoice->issue_date); ?></div>
        </td>
      </tr>
    </table>
  </div>


    <!-- Seller & Buyer Info -->

    <div class="items">
      <table >
        <thead>
          <tr>
            <th style="background:#0a6ebd; color: #fff;">From</th>
            <th style="background:#0a6ebd; color: #fff;">Bill to</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td style="width: 50%; vertical-align: top;">
              <p style="margin-bottom:7px">Sorina TEST 123</p>
              <p style="margin-bottom:7px">Long Baharati, 34–38, B Building Madur, Tamil Nadu (TN – 33), India</p>
              <p style="margin-bottom:7px"><span><img src="<?php echo $logo_path; ?>phone-icon.png" alt="SleekBill" width="12" style="max-width:100%;"></span> 9873421098</p>
              <p style="margin-bottom:7px"><span><img src="<?php echo $logo_path; ?>email-icon.png" alt="SleekBill" width="12" style="max-width:100%;"></span> manon@gmail.com</p>
              <p>GSTIN: <?php echo esc_attr($userdatas->gst_number); ?></p>
            </td>
            <td style="width: 50%; vertical-align: top;">
              <p style="margin-bottom:7px">Ab Company</p>
              <p style="margin-bottom:7px">
                <?php echo $userdatas->address ?>,<?php echo $userdatas->city ?>,<?php echo $userdatas->state ?>,<?php echo $userdatas->country ?>
              </p>
              <p style="margin-bottom:7px"><span><img src="<?php echo $logo_path; ?>phone-icon.png" alt="SleekBill" width="12" style="max-width:100%;"></span> <?php echo $userdatas->user_tel ?></p>
              <p><span><img src="<?php echo $logo_path; ?>email-icon.png" alt="SleekBill" width="12" style="max-width:100%;"></span> <?php echo $userdatas->user_email ?></p>
              <p style="margin-bottom:7px">GSTIN: <?php echo esc_attr($userdatas->gst_number); ?></p>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Items Table -->

    <div class="items">

      <table>

        <thead>

          <tr>

            <th style="background:#0a6ebd; color: #fff;">No</th>
            <th colspan="4" style="background:#0a6ebd; color: #fff;">Product / Service Name</th>
            <th style="background:#0a6ebd; color: #fff;">Price</th>
            <th style="background:#0a6ebd; color: #fff;">GST</th>
            <th style="background:#0a6ebd; color: #fff;">Amount</th>

          </tr>

        </thead>

        <tbody>
          
        <?php 
        $counter = 1;
        foreach ($invoice_items as $item) : ?>
          <tr>
            <td align="center"><?php echo $counter ?></td>
            <td colspan="4" align="center"><?php echo esc_html($item->item_desc); ?></td>
            <td align="center">₹  <?php echo number_format($item->invoice_price, decimals: 2); ?></td>
            <td align="center"><?php echo esc_html($item->invoice_tax); ?></td>
            <td align="center">₹<?php echo number_format($item->total_invoice, 2); ?></td>
          </tr>
          <?php 
           $counter++;
        endforeach; ?>
        </tbody>

      </table>

    </div>

    <!-- Totals -->
    <?php 
     $subtotal = 0;
     $gst_total = 0;
     $grand_total = 0;
     
     foreach ($invoice_items as $item) {
         $price = floatval($item->invoice_price);
         $total = floatval($item->total_invoice);
         $tax_amount = $total - $price;
         $subtotal += $price;
         $gst_total += $tax_amount;
         $grand_total += $total;
     }
    ?>
    <div class="totals">
      <table>
      <tr>
          <th colspan="7">Sub Total:</th>
          <td colspan="7" align="right">₹<?php echo number_format($subtotal, decimals: 2) ?></td>
        </tr>
        <tr>
          <th colspan="7">GST:</th>
          <td colspan="7" align="right">₹<?php echo number_format($gst_total ,decimals: 2)?></td>
        </tr>
        <tr>
          <th colspan="7"><strong>Total amount:</strong></th>
          <td style="width: 66px;text-align: right;"><strong><?php echo number_format($grand_total,decimals: 2) ?></strong></td>
        </tr>
      </table>
    </div>

    <!-- Signature & Note -->

    <div class="signature">

      <img src="<?php echo $logo_path; ?>sign.png" alt="SleekBill" width="150" style="max-width:100%;" alt="Authorized Signatory">

      <div>Authorized Signatory</div>

    </div>



    <!-- <div class="note">

      <strong>Note:</strong> Please note that all products are fragile and need to be transported with caution.  

      If invoice has not been paid in 5 days after due date, a tax of 10% of total value is applied to each day of delay.

    </div> -->

  </div>



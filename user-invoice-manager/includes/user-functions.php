<?php

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized user');
    }

    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        echo '<div class="notice notice-error"><p>Invalid invoice ID.</p></div>';
        return;
    }

    $invoice_id = intval($_GET['id']);
    global $wpdb;
    $details_table = $wpdb->prefix . 'invoice_details';
    
    $items = $wpdb->get_results($wpdb->prepare("SELECT * FROM $details_table WHERE invoice_id = %d", $invoice_id));
    echo '<pre>' ;
    print_r( $items);

    echo '<div class="wrap">';
    echo '<h1>Invoice Details - #' . esc_html($invoice_id) . '</h1>';

    if ($items) {
        echo '<table class="widefat striped">';
        echo '<thead><tr>
                <th>Item Description</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Total</th>
              </tr></thead>';
        echo '<tbody>';
        foreach ($items as $item) {
            echo '<tr>
                    <td>' . esc_html($item->item_desc) . '</td>
                    <td>' . esc_html($item->quantity) . '</td>
                    <td>' . number_format($item->price, 2) . '</td>
                    <td>' . number_format($item->total, 2) . '</td>
                  </tr>';
        }
        echo '</tbody></table>';
    } else {
        echo '<p>No invoice items found.</p>';
    }

    echo '</div>';

?>
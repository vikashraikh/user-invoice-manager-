<?php
error_reporting(E_ALL);
/**
 * Plugin Name: Custom User Manager
 * Description: Manage custom user records with fields like address, GST, etc.
 * Version: 1.0
 * Author: Vikash
 */
$plugin_url = plugin_dir_url(__FILE__);
function uim_enqueue_admin_assets()
{
    $plugin_url = plugin_dir_url(__FILE__);
    wp_enqueue_style('uim-bootstrap-css', $plugin_url . 'includes/bootstrap.min.css');
    wp_enqueue_style('user-admin', $plugin_url . 'includes/user-admin.css'); // Corrected CSS file
    wp_enqueue_script('uim-bootstrap-js', $plugin_url . 'includes/bootstrap.bundle.min.js', array('jquery'), null, true);
    wp_enqueue_script('invoice-ajax', $plugin_url . 'includes/custom.js', array('jquery'), null, true);

}
add_action('admin_enqueue_scripts', 'uim_enqueue_admin_assets');
function enqueue_invoice_scripts()
{
    wp_localize_script('invoice-ajax', 'invoice_ajax_obj', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('delete_invoice_nonce'),
    ));
}
add_action('admin_enqueue_scripts', 'enqueue_invoice_scripts');



if (!defined('ABSPATH'))
    exit;

// Create custom table on plugin activation
register_activation_hook(__FILE__, 'cum_plugin_activate');

function cum_plugin_activate()
{
    cum_create_user_table();
    cum_create_invoice_table();
    cum_create_invoice_details_table();
}

function cum_create_user_table()
{
    global $wpdb;
    $table = $wpdb->prefix . 'clients';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        address TEXT,
        user_email VARCHAR(100),
        user_tel INT(11),
        gst_number VARCHAR(100),
        other TEXT,
        city VARCHAR(100),
        state VARCHAR(100),
        country VARCHAR(100),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}

function cum_create_invoice_table()
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'custom_invoices';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id INT(11) NOT NULL AUTO_INCREMENT,
        invoice_number VARCHAR(50) NOT NULL,
        status ENUM('Paid', 'Unpaid') NOT NULL DEFAULT 'Unpaid',
        issue_date DATE NOT NULL,
        price  DECIMAL(10,2) NULL DEFAULT '0.00',
        client_id INT(11) NOT NULL,
        sub_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        tax ENUM('GST', 'NONE GST') NOT NULL DEFAULT 'GST',
        total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}

function cum_create_invoice_details_table()
{
    global $wpdb;
    $table_details = $wpdb->prefix . 'invoice_details';
    $charset_collate = $wpdb->get_charset_collate();

    $sql ="CREATE TABLE $table_details ( 
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT, 
        invoice_id BIGINT(20) UNSIGNED NOT NULL, 
        item_desc TEXT, 
        invoice_price DECIMAL(10,2) NOT NULL DEFAULT 0.00, 
        total_invoice DECIMAL(10,2) NOT NULL DEFAULT 0.00, 
        invoice_tax ENUM('18%', 'No Tax') NOT NULL DEFAULT '18%',
        tax_id BIGINT(20) UNSIGNED DEFAULT NULL, 
        PRIMARY KEY (id), 
        KEY invoice_id (invoice_id), 
        KEY tax_id (tax_id) 
        )$charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}


// Add admin menu
add_action('admin_menu', function () {
    add_menu_page('Invoices', 'Invoices', 'manage_options', 'invoice-manager', 'cum_invoice_manager_page', 'dashicons-media-text', 25);
    add_submenu_page('invoice-manager', 'Clients', 'Clients', 'manage_options', 'custom-user-manager', 'cum_user_manager_page');
    add_submenu_page('invoice-manager', 'Edit Invoice', '', 'manage_options', 'edit-invoice', 'cum_edit_invoice_page');
    add_submenu_page('invoice-manager', 'Edit User', '', 'manage_options', 'edit-user', 'cum_edit_user_page');
});


// Admin page
function cum_user_manager_page()
{
    ?>
    <div class="wrap">
        <h1 class="mb-2">Clients</h1>
        <a href="?page=custom-user-manager&action=add" class="btn btn-primary mb-3">Add New</a>
        <?php
        if (isset($_GET['action']) && $_GET['action'] === 'add') {
            cum_add_user_form();
        } else {
            cum_list_users();
        }
        ?>
    </div>
    <?php
}

// List users
function cum_list_users()
{
    $plugin_url = plugin_dir_url(__FILE__);
    global $wpdb;
    $table = $wpdb->prefix . 'clients';
    $users = $wpdb->get_results("SELECT * FROM $table");

    echo '<table class="widefat"> 
             <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Address</th>
                  <th>Phone Number</th>
                  <th>Email</th>
                  <th>GST Number</th>
                  <th>Other</th>
                  <th>City</th>
                  <th>State</th>
                  <th>Country</th>
                  <th>Actions</th>
               </tr>
          </thead>
    <tbody>';
    foreach ($users as $user) {
        echo "<tr>
            <td>{$user->id}</td>
            <td>{$user->name}</td>
            <td>{$user->address}</td>
            <td>{$user->user_tel}</td>
            <td>{$user->user_email}</td>
            <td>{$user->gst_number}</td>
            <td>{$user->other}</td>
            <td>{$user->city}</td>
            <td>{$user->state}</td>
            <td>{$user->country}</td>
            <td>
                <a href='?page=edit-user&id={$user->id}'><img title='Edit Client' class='action_image' src='{$plugin_url}images/editing.png'></a> |
                <a class='delete-invoice' data-id='{$user->id}'  data-type='client'><img class='action_image' title='Delete Client' src='{$plugin_url}images/delete.png'></a>
            </td>
        </tr>";
    }
    echo '</tbody></table>';
}

// Add user form
function cum_add_user_form()
{
    ?>
    <form method="post">
        <div class="row">
            <div class="col-4 mb-4">
                <label class="form-label">Name</label>
                <input class="form-control" type="text" name="name" required />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Phone Number</label>
                <input class="form-control" type="tel" name="user_tel" required />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="user_email" required />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Address</label>
                <textarea class="form-control" name="address"></textarea>
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">GST Number</label>
                <input class="form-control" type="text" name="gst_number" />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Other Info</label>
                <textarea class="form-control" name="other"></textarea>
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">City</label>
                <input class="form-control" type="text" name="city" />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">State</label>
                <input class="form-control" type="text" name="state" />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Country</label>
                <input class="form-control" type="text" name="country" />
            </div>

        </div>
        <?php submit_button('Save User'); ?>
    </form>
    <?php
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        global $wpdb;
        $table = $wpdb->prefix . 'clients';
        $wpdb->insert($table, [
            'name' => sanitize_text_field($_POST['name']),
            'user_tel' => sanitize_text_field($_POST['user_tel']),
            'user_email' => sanitize_text_field($_POST['user_email']),
            'address' => sanitize_textarea_field($_POST['address']),
            'gst_number' => sanitize_text_field($_POST['gst_number']),
            'other' => sanitize_textarea_field($_POST['other']),
            'city' => sanitize_text_field($_POST['city']),
            'state' => sanitize_text_field($_POST['state']),
            'country' => sanitize_text_field($_POST['country']),
        ]);
        echo '<div class="updated"><p>User added successfully.</p></div>';
    }
}

// Delete user
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    cum_user_delete($_GET['id']);
}

function cum_user_delete($id)
{
    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'clients', ['id' => intval($id)]);
    exit;
}

function cum_edit_user_page()
{
    global $wpdb;
    $table = $wpdb->prefix . 'clients';

    if (isset($_POST['update_user'])) {
        $wpdb->update(
            $table,
            [
                'name' => sanitize_text_field($_POST['name']),
                'user_tel' => sanitize_text_field($_POST['user_tel']),
                'user_email' => sanitize_text_field($_POST['user_email']),
                'address' => sanitize_text_field($_POST['address']),
                'gst_number' => sanitize_text_field($_POST['gst_number']),
                'other' => sanitize_text_field($_POST['other']),
                'city' => sanitize_text_field($_POST['city']),
                'state' => sanitize_text_field($_POST['state']),
                'country' => sanitize_text_field($_POST['country']),
            ],
            ['id' => intval($_POST['user_id'])]
        );
        echo '<div class="updated"><p>User Update Successfully.</p></div>';
    }

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));

    if (!$user) {
        echo '<div class="error"><p>User not found.</p></div>';
        return;
    }
    ?>
    <div class="wrap">
        <h2>Edit User</h2>
        <form method="post">
            <input type="hidden" name="user_id" value="<?php echo esc_attr($user->id); ?>">
            <div class="row">
                <div class="col-4 mb-4">
                    <label class="form-label">Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo esc_attr($user->name); ?>"
                        class="regular-text" required>
                </div>
                <div class="col-4 mb-4">
                <label class="form-label">Phone Number</label>
                <input class="form-control" type="tel" name="user_tel" value="<?php echo esc_attr($user->user_tel); ?>" required />
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="user_email" value="<?php echo esc_attr($user->user_email); ?>" required />
            </div>
                <div class="col-4 mb-4">
                    <label class="form-label">Address</label>
                    <input class="form-control" type="text" name="address" value="<?php echo esc_attr($user->address); ?>"
                        class="regular-text">
                </div>
                <div class="col-4 mb-4">
                    <label class="form-label">GST</label>
                    <input class="form-control" type="text" name="gst_number"
                        value="<?php echo esc_attr($user->gst_number); ?>" class="regular-text">
                </div>
                <div class="col-4 mb-4">
                    <label class="form-label">City</label>
                    <input class="form-control" type="text" name="city" value="<?php echo esc_attr($user->city); ?>"
                        class="regular-text">
                </div>
                <div class="col-4 mb-4">
                    <label class="form-label">Other</label>
                    <input class="form-control" type="text" name="other" value="<?php echo esc_attr($user->other); ?>"
                        class="regular-text">
                </div>
                <div class="col-4 mb-4">
                    <label class="form-label">State</label>
                    <input class="form-control" type="text" name="state" value="<?php echo esc_attr($user->state); ?>"
                        class="regular-text">
                </div>
                <div class="col-4 mb-4">
                    <label class="form-label">Country</label>
                    <input class="form-control" type="text" name="country" value="<?php echo esc_attr($user->country); ?>"
                        class="regular-text">
                </div>
            </div>
            <?php submit_button('Update User', 'primary', 'update_user'); ?>
        </form>
        <p><a href="?page=custom-user-manager">&larr; Back to user list</a></p>
    </div>
    <?php
}

// Create custom invoices table on plugin activation

function cum_invoice_manager_page()
{
    ?>
    <div class="wrap">
        <h1>Invoice Manager</h1>
        <a href="?page=invoice-manager&action=add" class="button button-primary">Add New Invoice</a>
        <br><br>
        <?php
        if (isset($_GET['action']) && $_GET['action'] === 'add') {
            cum_add_invoice_form();
        } elseif (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
            cum_edit_invoice_page(intval($_GET['id']));
        } else {
            cum_list_invoices();
        }
        ?>
    </div>
    <?php
}

function cum_add_invoice_form()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invoice_number'])) {
        global $wpdb;


        // Table for invoices
        $invoices_table = $wpdb->prefix . 'custom_invoices';

        // Table for invoice details
        $invoice_details_table = $wpdb->prefix . 'invoice_details';

        // Sanitize and get the invoice data
        $invoice_number = sanitize_text_field($_POST['invoice_number']);
        $status = sanitize_text_field($_POST['status']);
        $issue_date = sanitize_text_field($_POST['issue_date']);
        $client_id = intval($_POST['client_id']);
        $sub_total = floatval($_POST['sub_total']);
        $total = floatval($_POST['total']);

        // Insert the invoice data into the invoices table
        $inserted_invoice = $wpdb->insert(
            $invoices_table,
            [
                'invoice_number' => $invoice_number,
                'status' => $status,
                'issue_date' => $issue_date,
                'client_id' => $client_id,
                'sub_total' => $sub_total,
                'total' => $total,
            ],
            ['%s', '%s', '%s', '%d', '%f', '%f']
        );

        if ($inserted_invoice) {
            $invoice_id = $wpdb->insert_id;

            if (!empty($_POST['item_desc'])) {
                $item_descs = $_POST['item_desc'];
                $invoice_prices = $_POST['invoice_price'];
                $invoice_taxes = $_POST['invoice_tax'];
                $total_invoices = $_POST['total_invoice'];

                foreach ($item_descs as $key => $item_desc) {

                    $item_desc = sanitize_text_field($item_desc);
                    $price = isset($invoice_prices[$key]) ? floatval($invoice_prices[$key]) : 0;
                    $invoice_tax = isset($invoice_taxes[$key]) ? sanitize_text_field($invoice_taxes[$key]) : '';
                    $total_invoice = isset($total_invoices[$key]) ? floatval($total_invoices[$key]) : 0;
                    if (empty($item_desc) || empty($price) || empty($total_invoice)) {
                        continue;
                    }

                    $wpdb->insert(
                        $invoice_details_table,
                        [
                            'invoice_id' => $invoice_id,
                            'item_desc' => $item_desc,
                            'invoice_tax' => $invoice_tax,
                            'invoice_price' => $price,
                            'total_invoice' => $total_invoice,
                        ],
                        [
                            '%d',
                            '%s',
                            '%s',
                            '%f',
                            '%f'
                        ]
                    );
                }
            }
            echo '<div class="updated"><p>Invoice Add successfully.</p></div>';
        } else {
            echo '<div class="error"><p>Failed to save invoice.</p></div>';
        }
    }
    ?>
    <form method="post">

        <?php
        global $wpdb;
        $clients = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}clients");
        ?>
        <div class="row">
            <div class="col-4 mb-4">
                <label class="form-label" for="client_id">Select Client</label>
                <select name="client_id" id="client_id" class="form-control" required>
                    <option value="">-- Select Client --</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo esc_attr($client->id); ?>">
                            <?php echo esc_html($client->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Invoice Number</label>
                <input class="form-control" type="text" name="invoice_number">
            </div>

            <div class="col-4 mb-4">
                <label class="form-label">Invoice Date</label>
                <input class="form-control" type="date" name="issue_date">
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="Unpaid">Unpaid</option>
                    <option value="Paid">Paid</option>
                </select>
            </div>
            <div class="col-4 mb-4">
                <input class="form-control" type="hidden" name="sub_total">
            </div>
            <div class="col-4 mb-4">
                <input class="form-control" type="hidden" name="total" step="0.01">
            </div>

        </div>
        <!-- details data -->

        <h5 class="mt-3">Invoice Details</h5>
        <div id="row_upend">
            <div class="row align-items-center">
                <div class="col-11">
                    <div class="row row-cols-4">
                        <input type="hidden" name="invoice_id" id="invoice_id">
                        <div class="col mb-4">
                            <label class="form-label">Item Description</label>
                            <input type="text" class="form-control" name="item_desc[]" id="item_desc">
                        </div>

                        <div class="col mb-4">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="invoice_price[]" id="invoice_price">
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Tax</label>
                            <select name="invoice_tax[]" class="form-control">
                                <option value="18%">GST (18%)</option>
                                <option value="No Tax">No Tax</option>
                            </select>
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Total amount</label>
                            <input type="number" class="form-control" name="total_invoice[]" id="total_invoice" readonly>
                        </div>
                    </div>
                </div>
                <div class="col-1">  
                </div>
            </div>
            <div class="row align-items-center">
                <div class="col-11">
                    <div class="row row-cols-4">
                        <input type="hidden" name="invoice_id" id="invoice_id">
                        <div class="col mb-4">
                            <label class="form-label">Item Description</label>
                            <input type="text" class="form-control" name="item_desc[]" id="item_desc">
                        </div>

                        <div class="col mb-4">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="invoice_price[]" id="invoice_price">
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Tax</label>
                            <select name="invoice_tax[]" class="form-control">
                                <option value="18%">GST (18%)</option>
                                <option value="No Tax">No Tax</option>
                            </select>
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Total amount</label>
                            <input type="number" class="form-control" name="total_invoice[]" id="total_invoice" readonly>
                        </div>
                    </div>
                </div>
                <div class="col-1">
                </div>
            </div>
            <div class="row align-items-center">
                <div class="col-11">
                    <div class="row row-cols-4">
                        <input type="hidden" name="invoice_id" id="invoice_id">
                        <div class="col mb-4">
                            <label class="form-label">Item Description</label>
                            <input type="text" class="form-control" name="item_desc[]" id="item_desc">
                        </div>

                        <div class="col mb-4">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="invoice_price[]" id="invoice_price">
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Tax</label>
                            <select name="invoice_tax[]" class="form-control">
                                <option value="18%">GST (18%)</option>
                                <option value="No Tax">No Tax</option>
                            </select>
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Total amount</label>
                            <input type="number" class="form-control" name="total_invoice[]" id="total_invoice" readonly>
                        </div>
                    </div>
                </div>
                <div class="col-1">  
                </div>
            </div>
            <div class="row align-items-center">
                <div class="col-11">
                    <div class="row row-cols-4">
                        <input type="hidden" name="invoice_id" id="invoice_id">
                        <div class="col mb-4">
                            <label class="form-label">Item Description</label>
                            <input type="text" class="form-control" name="item_desc[]" id="item_desc">
                        </div>

                        <div class="col mb-4">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" name="invoice_price[]" id="invoice_price">
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Tax</label>
                            <select name="invoice_tax[]" class="form-control">
                                <option value="18%">GST (18%)</option>
                                <option value="No Tax">No Tax</option>
                            </select>
                        </div>
                        <div class="col mb-4">
                            <label class="form-label">Total amount</label>
                            <input type="number" class="form-control" name="total_invoice[]" id="total_invoice" readonly>
                        </div>
                    </div>
                </div>
                <div class="col-1"> 
                </div>
            </div>
        </div>
        <?php submit_button('Save Invoice'); ?>
    </form>
    <div class="payment-summery">
        <p>Payment Summary</p>
        <table>
            <tr>
                <th colspan="7">Sub total:</th>
                <td colspan="7" id="sub_total">₹5656</td>
            </tr>
            <tr>
                <th colspan="7">Tax</th>
                <td colspan="7" id="tax_amount">₹5656</td>
            </tr>
            <tr>
                <th colspan="7">Total amount:</th>
                <td id="grand_total">₹55655</td>
            </tr>
        </table>
    </div>
    <?php
}

// List all invoices
function cum_list_invoices()
{
    $plugin_url = plugin_dir_url(__FILE__);
    global $wpdb;
    $table = $wpdb->prefix . 'custom_invoices';
    $invoices = $wpdb->get_results("
    SELECT i.*, c.name AS client_name
    FROM {$wpdb->prefix}custom_invoices i
    LEFT JOIN {$wpdb->prefix}clients c ON i.client_id = c.id
    ORDER BY i.id DESC
");

    echo '<table class="widefat striped"> 
             <thead>
                <tr>
                  <th>Invoice Number</th> 
                  <th>Client Name</th>
                  <th>Subtotal</th>
                  <th>Total</th>
                  <th>Invoice Date</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
             </thead>
             <tbody>';
    if ($invoices) {
        foreach ($invoices as $inv) {
            $invoice_items = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT invoice_price, total_invoice 
                     FROM {$wpdb->prefix}invoice_details 
                     WHERE invoice_id = %d",
                    $inv->id
                )
            );
            $subtotal = 0;
           $total = 0;
           foreach ($invoice_items as $item) {
            $subtotal += floatval($item->invoice_price);
            $total += floatval($item->total_invoice);
             }  
            echo "<tr>
                <td>{$inv->invoice_number}</td>
                <td>{$inv->client_name}</td>
                <td>₹" . number_format($subtotal, 2) . "</td>
                <td>₹" . number_format($total, 2) . "</td>
                <td>{$inv->issue_date}</td>
                <td>{$inv->status}</td>
                <td>
                <a href='?page=edit-invoice&id={$inv->id}'><img title='Edit invoice' class='action_image' src='{$plugin_url}images/editing.png'></a> |
                 <a href='admin-post.php?action=download_invoice_pdf&id={$inv->id}' title='Download Invoice' target='_blank'><img class='action_image' src='{$plugin_url}images/download-pdf.png'></a>|
                <span class='delete-invoice' data-id='{$inv->id}' data-type='invoice'><img title='Delete invoice' class='action_image' src='{$plugin_url}images/delete.png'></span>
                
               
                </td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='8'>No invoices found.</td></tr>";
    }
    echo '</tbody></table>';
}




function cum_edit_invoice_page($invoice_id)
{

    global $wpdb;
    $inv_table = $wpdb->prefix . 'custom_invoices';
    $detail_table = $wpdb->prefix . 'invoice_details';

    // 1) Get invoice ID from URL
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) {
        echo '<div class="error"><p>Invalid invoice ID.</p></div>';
        return;
    }
    $invoice = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$inv_table} WHERE id = %d", $id));
    if (!$invoice) {
        echo '<div class="error"><p>Invoice not found.</p></div>';
        return;
    }
    $details = $wpdb->get_results(
        $wpdb->prepare("SELECT * FROM {$detail_table} WHERE invoice_id = %d ORDER BY id ASC", $id),
        ARRAY_A
    );


    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_invoice'])) {
        $updated = $wpdb->update(
            $inv_table,
            [
                'invoice_number' => sanitize_text_field($_POST['invoice_number']),
                'status' => sanitize_text_field($_POST['status']),
                'issue_date' => sanitize_text_field($_POST['issue_date']),
                'client_id' => intval($_POST['client_id']),
                'sub_total' => floatval($_POST['sub_total']),
                'total' => floatval($_POST['total']),
            ],
            ['id' => $id],
            ['%s', '%s', '%s', '%d', '%f', '%f'],
            ['%d']
        );

        if ($updated !== false) {
            $existing_ids = [];
        
            foreach ($_POST['item_desc'] as $i => $desc_raw) {
                $desc       = sanitize_text_field($desc_raw);
                $price      = floatval($_POST['invoice_price'][$i] ?? 0);
                $tax        = sanitize_text_field($_POST['invoice_tax'][$i] ?? '');
                $total      = floatval($_POST['total_invoice'][$i] ?? 0);
                $detail_id  = intval($_POST['detail_id'][$i] ?? 0);
                $invoice_id = intval($_POST['invoice_id'][$i] ?? 0);
        
                // Skip empty rows
                if ($desc === '' && $price <= 0 && $total <= 0) continue;
        
                if ($detail_id > 0) {
                    // Update existing row
                    $wpdb->update(
                        $detail_table,
                        [
                            'item_desc'     => $desc,
                            'invoice_price' => $price,
                            'invoice_tax'   => $tax,
                            'total_invoice' => $total,
                        ],
                        ['id' => $detail_id],
                        ['%s', '%f', '%s', '%f'],
                        ['%d']
                    );
                    $existing_ids[] = $detail_id;
                } else {
                    // Insert new row
                    $wpdb->insert(
                        $detail_table,
                        [
                            'invoice_id'    => $invoice_id,
                            'item_desc'     => $desc,
                            'invoice_price' => $price,
                            'invoice_tax'   => $tax,
                            'total_invoice' => $total,
                        ],
                        ['%d', '%s', '%f', '%s', '%f']
                    );
                    $existing_ids[] = $wpdb->insert_id;
                }
            }
            if (!empty($existing_ids)) {
                $placeholders = implode(',', array_fill(0, count($existing_ids), '%d'));
                $wpdb->query(
                    $wpdb->prepare(
                        "DELETE FROM {$detail_table} WHERE invoice_id = %d AND id NOT IN ($placeholders)",
                        array_merge([$id], $existing_ids)
                    )
                );
            } else {
                $wpdb->delete($detail_table, ['invoice_id' => $id], ['%d']);
            }
        
            echo '<div class="updated"><p>Invoice updated successfully.</p></div>';
        
            $details = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$detail_table} WHERE invoice_id = %d ORDER BY id ASC", $id),
                ARRAY_A
            );
        }
         else {
            echo '<div class="error"><p>Failed to update invoice.</p></div>';
        }
    }
    ?>
    <form method="post" class="container-fluid">
        <h2 class="mt-5"> Edit Invoice</h2>
        <div class="row">
            <input type="hidden" name="user_id" value="<?php echo esc_attr($invoice->id); ?>">
            <div class="col-4 mb-4">
                <label class="form-label">Select Client</label>
                <?php
                global $wpdb;
                $clients = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}clients");
                ?>
                <select name="client_id" id="client_id" class="form-control" required>

                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo esc_attr($client->id); ?>" <?php selected($client->name); ?>>
                            <?php echo esc_html($client->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Invoice Number</label>
                <input type="text" class="form-control" name="invoice_number"
                    value="<?php echo esc_attr($invoice->invoice_number); ?>" required>
            </div>

            <div class="col-4 mb-4">
                <label class="form-label">Invoice Date</label>
                <input class="form-control" type="date" name="issue_date"
                    value="<?php echo esc_attr($invoice->issue_date); ?>" required>
            </div>
            <div class="col-4 mb-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-control" required>
                    <option value="Unpaid" <?php selected($invoice->status, 'Unpaid'); ?>>Unpaid</option>
                    <option value="Paid" <?php selected($invoice->status, 'Paid'); ?>>Paid</option>
                </select>
            </div>
            <div class="col-4 mb-4">
                <input type="hidden" class="form-control" name="sub_total" step="0.01"
                    value="<?php echo esc_attr($invoice->sub_total); ?>" required>
            </div>
            <div class="col-4 mb-4">
                <input type="hidden" class="form-control" name="total" step="0.01"
                    value="<?php echo esc_attr($invoice->total); ?>" required>
            </div>
        </div>
        <!-- invoice details -->
        <h5 class="mt-3">Invoice Details</h5>
        <div id="row_upend">
            <?php
            $max_rows = max(4, count($details));
            for ($i = 0; $i < $max_rows; $i++):
                $row = $details[$i] ?? ['id' => '', 'item_desc' => '', 'invoice_price' => '', 'invoice_tax' => '', 'total_invoice' => ''];
                ?>
                <div class="row align-items-center">
                    <div class="col-11">
                        <div class="row row-cols-4">
                        <input type="hidden" name="detail_id[]" value="<?php echo esc_attr($row['id'] ?? 0); ?>">
                        <input type="hidden" name="invoice_id[]" value="<?php echo esc_attr($invoice->id); ?>">
                            <div class="col mb-4">
                                <label class="form-label">Item Description</label>
                                <input type="text" class="form-control" name="item_desc[]"
                                    value="<?php echo esc_attr($row['item_desc']); ?>">
                            </div>
                            <div class="col mb-4">
                                <label class="form-label">Unit Price</label>
                                <input type="number" class="form-control" name="invoice_price[]"
                                    value="<?php echo esc_attr($row['invoice_price']); ?>">
                            </div>
                            <div class="col mb-4">
                                <label class="form-label">Tax</label>
                                <select name="invoice_tax[]" class="form-control">
                                    <option value="18%" <?php selected($row['invoice_tax'], '18%'); ?>>GST (18%)</option>
                                    <option value="No Tax" <?php selected($row['invoice_tax'], 'No Tax'); ?>>No Tax</option>
                                </select>
                            </div>
                            <div class="col mb-4">
                                <label class="form-label">Total amount</label>
                                <input type="number" class="form-control" name="total_invoice[]"
                                    value="<?php echo esc_attr($row['total_invoice']); ?>" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="col-1">
                        
                    </div>
                </div>
            <?php endfor; ?>

        </div>
        <div class="invoice_download_btn">   
        <?php submit_button('Save Invoice', 'primary', 'update_invoice'); ?> 
        <a class="button btn-success" href='admin-post.php?action=download_invoice_pdf&id=<?php echo($invoice->id)?>' title='Download Invoice' target='_blank'>DownLoad Invoice<img class='action_image' src='<?php echo $GLOBALS['plugin_url'] ?>images/download-pdf.png'></a>
        </div>
    </form>
    
    <div class="payment-summery">
        <p>Payment Summary</p>
        <table>
            <tr>
                <th colspan="7">Sub total:</th>
                <td colspan="7" id="sub_total">₹5656</td>
            </tr>
            <tr>
                <th colspan="7">Tax</th>
                <td colspan="7" id="tax_amount">₹5656</td>
            </tr>
            <tr>
                <th colspan="7">Total amount:</th>
                <td id="grand_total">₹55655</td>
            </tr>
        </table>
    </div>
    <?php
}


//delete Ajax function
function handle_delete_invoice()
{
    check_ajax_referer('delete_invoice_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized user');
    }

    if (isset($_POST['id']) && isset($_POST['type'])) {
        global $wpdb;
        $id = intval($_POST['id']);
        $type = sanitize_text_field($_POST['type']);

        if ($type === 'invoice') {
            $table = $wpdb->prefix . 'custom_invoices';
        } elseif ($type === 'client') {
            $table = $wpdb->prefix . 'clients';
        } elseif ($type === 'details') {
            $table = $wpdb->prefix . 'invoice_details';
        } else {
            wp_send_json_error('Invalid type');
        }

        $deleted = $wpdb->delete($table, array('id' => $id), array('%d'));

        if ($deleted) {
            wp_send_json_success();
        } else {
            wp_send_json_error('Failed to delete record');
        }
    } else {
        wp_send_json_error('Missing required data');
    }
}

add_action('wp_ajax_delete_invoice', 'handle_delete_invoice');


//PDF function
function cum_generate_invoice_pdf($invoice_id)
{

    // Include mPDF
    require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';

    try {
        $mpdf = new \Mpdf\Mpdf([
            'tempDir' => __DIR__ . '/tmp',
            'allow_output_buffering' => true
        ]);
    } catch (\Mpdf\MpdfException $e) {
        wp_die('Failed to initialize PDF generator: ' . esc_html($e->getMessage()));
    }

    // Start output buffering
    ob_start();

    require_once plugin_dir_path(__FILE__) . 'template-part/invoice-template.php';
    $html = ob_get_clean();
    $mpdf->WriteHTML($html);
    $mpdf->Output('invoice_' . $invoice->invoice_number . '.pdf', 'I');
    exit;
}

add_action('admin_post_download_invoice_pdf', 'handle_download_invoice_pdf');

function handle_download_invoice_pdf()
{
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized user');
    }

    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        cum_generate_invoice_pdf(intval($_GET['id']));
    } else {
        wp_die('Invalid invoice ID');
    }
}

?>
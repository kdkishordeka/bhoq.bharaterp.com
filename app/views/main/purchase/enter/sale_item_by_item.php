<?php
$master = isset($data["MASTER"]) ? $data["MASTER"] : null;
$vch = isset($data["VCH_SETUP"]) ? $data["VCH_SETUP"] : null;
$default_date = $master === null ? date('d-m-Y') : date('d-m-Y', isset($master["LONGDATE"]) ? $master["LONGDATE"] : time());
$default_voucher_no = $master === null ? "2025-26/1" : (isset($master["VCH_NO"]) ? $master["VCH_NO"] : "1");
$ledgerId = $master === null ? (isset($vch["PARTY_LEDGER_ID"]) ? $vch["PARTY_LEDGER_ID"] : "") : (isset($master["LEDGER_ID"]) ? $master["LEDGER_ID"] : "");
require view_path . "/global/head.php";
?>

<div class="page-wrapper pos-pg-wrapper">
    <div class="content pos-design p-0">
        <!-- Customer Select -->
        <form id="customer_form" class="mb-3">
            <label for="customer">Customer</label>
            <select id="customer" name="customer" class="form-control">
                <option value="">Select Customer</option>
                <?php if (isset($data["CUSTOMERS"]) && is_array($data["CUSTOMERS"])): ?>
                    <?php foreach ($data["CUSTOMERS"] as $customer): ?>
                        <option value="<?php echo $customer['ID']; ?>"><?php echo htmlspecialchars($customer['NAME']); ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </form>

        <!-- Sale Form -->
        <form id="sale_form" class="mb-3">
            <label for="voucher_no">Voucher No</label>
            <input type="text" id="voucher_no" name="voucher_no" class="form-control" value="<?php echo $default_voucher_no; ?>">
            <label for="sale_date">Date</label>
            <input type="text" id="sale_date" name="sale_date" class="form-control" value="<?php echo $default_date; ?>">
        </form>

        <!-- Product List -->
        <div id="product_list" class="mb-3">
            <label>Products</label>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Rate</th>
                        <th>Add</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (isset($data["PRODUCTS"]) && is_array($data["PRODUCTS"])): ?>
                        <?php foreach ($data["PRODUCTS"] as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['NAME']); ?></td>
                                <td><input type="number" min="1" value="1" id="qty_<?php echo $product['ID']; ?>"></td>
                                <td><?php echo number_format($product['RATE'], 2); ?></td>
                                <td>
                                    <button type="button" class="btn btn-success btn-sm" onclick="addToCart(<?php echo $product['ID']; ?>, '<?php echo htmlspecialchars($product['NAME']); ?>', <?php echo $product['RATE']; ?>)">Add</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Cart/Summary -->
        <div id="cart_summary" class="mb-3">
            <h5>Cart</h5>
            <table class="table" id="cart_table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Rate</th>
                        <th>Total</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- JS will fill -->
                </tbody>
            </table>
            <div>
                <strong>Grand Total: ₹<span id="grand_total">0.00</span></strong>
            </div>
        </div>

        <!-- Payment Modal Trigger -->
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#paymentModal">Proceed to Payment</button>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel">
    <div class="modal-dialog">
        <form id="payment_form" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="paymentModalLabel">Payment</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <label for="payment_mode">Mode</label>
                <select id="payment_mode" name="payment_mode" class="form-control">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="upi">UPI</option>
                </select>
                <label for="amount">Amount</label>
                <input type="number" id="amount" name="amount" class="form-control" value="0.00">
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success">Complete Sale</button>
            </div>
        </form>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
var cart = [];

function addToCart(id, name, rate) {
    var qty = parseInt(document.getElementById('qty_' + id).value) || 1;
    var found = false;
    for (var i = 0; i < cart.length; i++) {
        if (cart[i].id === id) {
            cart[i].qty += qty;
            found = true;
            break;
        }
    }
    if (!found) {
        cart.push({ id: id, name: name, rate: rate, qty: qty });
    }
    renderCart();
}

function removeFromCart(id) {
    for (var i = 0; i < cart.length; i++) {
        if (cart[i].id === id) {
            cart.splice(i, 1);
            break;
        }
    }
    renderCart();
}

function renderCart() {
    var tbody = document.querySelector('#cart_table tbody');
    tbody.innerHTML = '';
    var grandTotal = 0;
    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];
        var total = item.qty * item.rate;
        grandTotal += total;
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>' + item.name + '</td>' +
            '<td>' + item.qty + '</td>' +
            '<td>' + item.rate.toFixed(2) + '</td>' +
            '<td>' + total.toFixed(2) + '</td>' +
            '<td><button type="button" class="btn btn-danger btn-sm" onclick="removeFromCart(' + item.id + ')">Remove</button></td>';
        tbody.appendChild(tr);
    }
    document.getElementById('grand_total').textContent = grandTotal.toFixed(2);
    document.getElementById('amount').value = grandTotal.toFixed(2);
}

document.getElementById('payment_form').onsubmit = function(e) {
    e.preventDefault();
    alert('Sale Completed! Amount: ₹' + document.getElementById('amount').value);
    cart = [];
    renderCart();
    $('#paymentModal').modal('hide');
};
</script>
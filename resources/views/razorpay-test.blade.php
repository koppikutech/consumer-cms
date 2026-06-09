<!DOCTYPE html>
<html>
<head>
    <title>Razorpay Test Payment</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3>Payment Test</h3>
                    </div>
                    <div class="card-body">
                        <form id="payment-form">
                            <div class="mb-3">
                                <label class="form-label">Select Products</label>
                                <select class="form-select" id="product-select" multiple>
                                    <option value="americano" data-price="120.00">Americano - MYR 120.00</option>
                                    <option value="latte" data-price="140.00">Café Latte - MYR 140.00</option>
                                    <option value="cappuccino" data-price="140.00">Cappuccino - MYR 140.00</option>
                                    <option value="mocha" data-price="150.00">Café Mocha - MYR 150.00</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="quantity" class="form-label">Quantity</label>
                                <input type="number" class="form-control" id="quantity" min="1" value="1">
                            </div>
                            <div class="mb-3">
                                <label for="amount" class="form-label">Total Amount (MYR)</label>
                                <input type="number" class="form-control" id="amount" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Select Payment Method</label>
                                <div class="list-group">
                                    <label class="list-group-item">
                                        <input class="form-check-input me-1" type="radio" name="payment_method" value="card" checked>
                                        Credit/Debit Card
                                    </label>
                                    <label class="list-group-item">
                                        <input class="form-check-input me-1" type="radio" name="payment_method" value="tng">
                                        Touch 'n Go eWallet
                                    </label>
                                    <label class="list-group-item">
                                        <input class="form-check-input me-1" type="radio" name="payment_method" value="grabpay">
                                        GrabPay Wallet
                                    </label>
                                    <label class="list-group-item">
                                        <input class="form-check-input me-1" type="radio" name="payment_method" value="boost">
                                        Boost eWallet
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="name" value="Test User">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" value="test@example.com">
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="phone" value="+639060495160">
                            </div>
                            <button type="submit" class="btn btn-primary">Pay Now</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4>Payment Response</h4>
                    </div>
                    <div class="card-body">
                        <pre id="payment-response" class="bg-light p-3" style="overflow-x: auto;"></pre>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4>Test Card Details</h4>
                    </div>
                    <div class="card-body">
                        <p><strong>Visa Cards:</strong></p>
                        <ul>
                            <li>Card Number: 4111 1111 1111 1111</li>
                            <li>Expiry: Any future date</li>
                            <li>CVV: Any 3 digits</li>
                            <li>OTP: Any 4 digits</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        function appendResponse(response, type = 'Response') {
            const timestamp = new Date().toLocaleTimeString();
            const formattedResponse = JSON.stringify(response, null, 2);
            $('#payment-response').prepend(
                `<div class="border-bottom mb-3 pb-3">` +
                `<strong>${timestamp} - ${type}:</strong>\n` +
                `<pre class="mt-2 mb-0">${formattedResponse}</pre>` +
                `</div>`
            );
        }

        function calculateTotal() {
            const selectedProducts = $('#product-select option:selected');
            let total = 0;

            selectedProducts.each(function() {
                const price = parseFloat($(this).data('price'));
                const quantity = parseInt($('#quantity').val());
                total += price * quantity;
            });

            $('#amount').val(total.toFixed(2));
        }

        $(document).ready(function() {
            calculateTotal();
        });

        $('#product-select, #quantity').on('change', calculateTotal);

        function startPayment(order) {
            const selectedMethod = $('input[name="payment_method"]:checked').val();
            
            var options = {
                key: order.key_id,
                amount: order.amount,
                currency: order.currency,
                name: "Koppiku MY",
                description: "Welcome to Koppiku MY!",
                order_id: order.id,
                handler: function (response) {
                    appendResponse(response, 'Razorpay Callback');
                    verifyPayment(response);
                },
                prefill: {
                    name: $('#name').val(),
                    email: $('#email').val(),
                    contact: $('#phone').val()
                },
                theme: {
                    color: "#3399cc"
                }
            };

            switch(selectedMethod) {
                case 'tng':
                    options.method = {
                        netbanking: false,
                        card: false,
                        upi: false,
                        wallet: true,
                        other: false
                    };
                    options.config = {
                        display: {
                            blocks: {
                                banks: {
                                    name: 'Pay using Touch n Go',
                                    instruments: [
                                        {
                                            method: 'wallet',
                                            wallets: ['touchngo']
                                        }
                                    ]
                                }
                            }
                        }
                    };
                    break;
                case 'grabpay':
                    options.method = {
                        netbanking: false,
                        card: false,
                        upi: false,
                        wallet: true,
                        other: false
                    };
                    options.config = {
                        display: {
                            blocks: {
                                banks: {
                                    name: 'Pay using GrabPay',
                                    instruments: [
                                        {
                                            method: 'wallet',
                                            wallets: ['grabpay']
                                        }
                                    ]
                                }
                            }
                        }
                    };
                    break;
                case 'boost':
                    options.method = {
                        netbanking: false,
                        card: false,
                        upi: false,
                        wallet: true,
                        other: false
                    };
                    options.config = {
                        display: {
                            blocks: {
                                banks: {
                                    name: 'Pay using Boost',
                                    instruments: [
                                        {
                                            method: 'wallet',
                                            wallets: ['boost']
                                        }
                                    ]
                                }
                            }
                        }
                    };
                    break;
                default:
                    options.method = {
                        netbanking: false,
                        card: true,
                        upi: false,
                        wallet: false,
                        other: false
                    };
            }

            console.log('Razorpay Options:', options);

            var rzp = new Razorpay(options);
            rzp.open();
        }

        $('#payment-form').on('submit', function(e) {
            e.preventDefault();
            
            const selectedProducts = $('#product-select option:selected');
            const quantity = $('#quantity').val();
            const paymentMethod = $('input[name="payment_method"]:checked').val();

            // Create an object to hold product details
            const productDetails = {};

            selectedProducts.each(function(index) {
                productDetails[index] = {
                    product_name: $(this).text(), // Get the product name
                    quantity: quantity, // Use the same quantity for all selected products
                    unit_price: $(this).data('price'), // Get the price from data attribute
                    country: 'MY', // Include country
                    payment_method: paymentMethod // Include payment method
                };
            });

            $.ajax({
                url: '{{ route("razorpay_local.orders.create") }}',
                method: 'GET',
                data: {
                    amount: $('#amount').val(),
                    currency: 'MYR',
                    customer_name: $('#name').val(),
                    customer_email: $('#email').val(),
                    customer_phone: $('#phone').val(),
                    notes: {
                        ...productDetails // Spread the product details directly into notes
                    }
                },
                success: function(response) {
                    appendResponse(response, 'Create Order Response');
                    if (response.status === 200) {
                        startPayment(response.data);
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    appendResponse(response, 'Create Order Error');
                    // alert(response.message);
                }
            });
        });

        function verifyPayment(response) {
            $.ajax({
                url: '{{ route("razorpay_local.payments.verify") }}',
                method: 'GET',
                data: {
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_signature: response.razorpay_signature
                },
                success: function(response) {
                    appendResponse(response, 'Verify Payment Response');
                    if (response.status === 200) {
                        alert(response.message);
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    appendResponse(response, 'Verify Payment Error');
                    alert(response.message);
                }
            });
        }
    </script>
</body>
</html> 
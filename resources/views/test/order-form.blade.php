<!DOCTYPE html>
<html>
<head>
    <title>Test Order Form</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden p-6">
        <h2 class="text-2xl font-bold mb-6">Create Test Order</h2>
        
        <!-- Add to Cart Form -->
        <form id="cartForm" class="mb-8">
            <h3 class="text-lg font-semibold mb-4">Add Item to Cart</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Item Code</label>
                    <input type="text" name="item_code" value="C001" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Item Title</label>
                    <input type="text" name="item_title" value="Americano - R (230ml) HOT" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Quantity</label>
                    <input type="number" name="quantity" value="1" min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Base Price</label>
                    <input type="number" name="base_price" value="500" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Add to Cart</button>
            </div>
        </form>

        <!-- Submit Order Form -->
        <form id="orderForm">
            <h3 class="text-lg font-semibold mb-4">Submit Order</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Location</label>
                    <select name="LocCode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        @foreach($locations as $location)
                            <option value="{{ $location->loc_code }}">{{ $location->name }} ({{ $location->loc_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Customer Name</label>
                    <input type="text" name="CustName" value="Test Customer" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Mobile Number</label>
                    <input type="text" name="MobileNo" value="1234567890" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="Email" value="test@example.com" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Address</label>
                    <input type="text" name="Address1" value="123 Test Street" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">City</label>
                    <input type="text" name="AddCity" value="Test City" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Postal Code</label>
                    <input type="text" name="AddPostal" value="12345" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Remarks</label>
                    <textarea name="Remarks" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
                <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Submit Order</button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('cartForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            try {
                const submitButton = e.target.querySelector('button[type="submit"]');
                const originalText = submitButton.textContent;
                submitButton.textContent = 'Adding...';
                submitButton.disabled = true;

                const cartData = {
                    user_id: 1,
                    item_code: formData.get('item_code'),
                    item_title: formData.get('item_title'),
                    quantity: parseInt(formData.get('quantity')),
                    base_price: parseInt(formData.get('base_price')),
                    modifiers: []
                };

                const response = await fetch('/koppiku-cms/api/zeoniq/app/cart/add', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(cartData)
                });
                
                const result = await response.json();
                
                if (!response.ok) {
                    throw new Error(result.error || 'Failed to add item to cart');
                }

                // Show detailed success alert
                alert(
                    'Cart Update Success!\n\n' +
                    'Item: ' + cartData.item_title + '\n' +
                    'Quantity: ' + cartData.quantity + '\n' +
                    'Price: ' + cartData.base_price + '\n\n' +
                    'Server Response: ' + JSON.stringify(result, null, 2)
                );
                
                e.target.reset();
                e.target.querySelector('[name="item_code"]').value = 'C001';
                e.target.querySelector('[name="item_title"]').value = 'Americano - R (230ml) HOT';
                e.target.querySelector('[name="quantity"]').value = '1';
                e.target.querySelector('[name="base_price"]').value = '500';

            } catch (error) {
                alert('Error adding to cart:\n\n' + error.message);
            } finally {
                const submitButton = e.target.querySelector('button[type="submit"]');
                submitButton.textContent = originalText;
                submitButton.disabled = false;
            }
        });

        document.getElementById('orderForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            try {
                const submitButton = e.target.querySelector('button[type="submit"]');
                const originalText = submitButton.textContent;
                submitButton.textContent = 'Submitting...';
                submitButton.disabled = true;

                const orderData = {
                    user_id: "1",
                    OrderRefId: 'REF' + Math.random().toString(36).substring(7).toUpperCase(),
                    LocCode: formData.get('LocCode'),
                    OrderTypeCode: "D",
                    StatusFlag: "Open",
                    OrderTime: new Date().toISOString(),
                    ReqTime: new Date().toISOString(),
                    Customer: {
                        CustName: formData.get('CustName'),
                        MobileNo: formData.get('MobileNo'),
                        Email: formData.get('Email'),
                        Address1: formData.get('Address1'),
                        AddCity: formData.get('AddCity'),
                        AddPostal: formData.get('AddPostal')
                    },
                    Remarks: formData.get('Remarks')
                };

                const response = await fetch('/koppiku-cms/api/zeoniq/external-order/submit-order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(orderData)
                });
                
                const result = await response.json();
                
                if (!response.ok) {
                    throw new Error(result.error || `HTTP error! status: ${response.status}`);
                }

                if (result.error) {
                    throw new Error(result.error);
                }

                // Show detailed success alert
                alert(
                    'Order Submitted Successfully!\n\n' +
                    'Order Reference: ' + orderData.OrderRefId + '\n' +
                    'Location: ' + orderData.LocCode + '\n' +
                    'Customer: ' + orderData.Customer.CustName + '\n' +
                    'Mobile: ' + orderData.Customer.MobileNo + '\n\n' +
                    'Server Response: ' + JSON.stringify(result, null, 2)
                );

                // Optional: Clear cart after successful order
                if (confirm('Order submitted successfully. Would you like to place another order?')) {
                    e.target.reset();
                }

            } catch (error) {
                alert('Error submitting order:\n\n' + error.message + '\n\nPlease check the console for more details.');
                console.error('Full error:', error);
            } finally {
                const submitButton = e.target.querySelector('button[type="submit"]');
                submitButton.textContent = originalText;
                submitButton.disabled = false;
            }
        });
    </script>
</body>
</html> 
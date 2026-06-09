<!DOCTYPE html>
<html>
<head>
    <title>Test Curlec Integration</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        #result {
            margin-top: 20px;
            padding: 10px;
            background-color: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 4px;
            white-space: pre-wrap;
        }
        .error { color: red; }
        .success { color: green; }
        .info {
            background-color: #e8f4fd;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <h2>Test Curlec Payment</h2>
    
    <div class="info">
        <p><strong>Environment:</strong> {{ config('services.curlec.environment', 'sandbox') }}</p>
        <p><strong>Key ID exists:</strong> {{ !empty(config('services.curlec.key_id')) ? 'Yes' : 'No' }}</p>
        <p><strong>Key Secret exists:</strong> {{ !empty(config('services.curlec.key_secret')) ? 'Yes' : 'No' }}</p>
        <p><strong>Test Amount:</strong> RM 500.00</p>
        <p><strong>Endpoint:</strong> {{ !empty(config('services.curlec.key_secret')) ? config('services.curlec.base_url') : 'No' }}/v1/orders</p>
    </div>

    <button onclick="testCurlec()">Create Order</button>

    <div id="result"></div>

    <script>
        function testCurlec() {
            $('#result').html('Processing request...');
            
            $.ajax({
                url: 'test-curlec',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    let formattedResponse = formatResponse(response);
                    $('#result').html(formattedResponse);
                },
                error: function(xhr) {
                    let errorResponse = formatResponse(xhr.responseJSON);
                    $('#result').html(errorResponse);
                }
            });
        }

        function formatResponse(response) {
            let className = response.success ? 'success' : 'error';
            let formatted = JSON.stringify(response, null, 2);
            return `<pre class="${className}">${formatted}</pre>`;
        }
    </script>
</body>
</html>
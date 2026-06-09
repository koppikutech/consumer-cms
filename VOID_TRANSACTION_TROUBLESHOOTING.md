# Void Transaction Troubleshooting Guide

## Issue: "transactionId does not exist" Error

### Root Cause
The error "transactionId does not exist" occurs when trying to void transactions that were never successfully created in Advocado's system. This typically happens when:

1. **Original transaction failed**: The transaction had an error during the initial top-up process
2. **Transaction timeout**: The transaction exceeded the timeout limit
3. **API communication issues**: Network or authentication problems during the original transaction

### How to Identify Problematic Transactions

#### Check Transaction Status and Error Messages
```bash
# Check a specific transaction
php artisan tinker --execute="echo \App\Models\WelcomeVoucherTransaction::find(1)->toJson();"
```

Look for these indicators:
- `"error_message"` field is not null
- `"error_message"` contains "timeout", "error", or "failed"
- `"advocado_response"` shows error codes

#### Example of Problematic Transaction
```json
{
  "id": 1,
  "status": "success",  // ← This is misleading!
  "error_message": "Transaction timeout - exceeded 5 minutes",  // ← Real issue
  "advocado_response": null
}
```

### Solutions

#### 1. Filter Out Failed Transactions
Only attempt to void transactions that were actually successful in Advocado's system:

```bash
# Check for truly successful transactions (no error messages)
php artisan tinker --execute="echo \App\Models\WelcomeVoucherTransaction::where('status', 'success')->whereNull('error_message')->whereNotNull('multicommit_id')->count();"
```

#### 2. Update Transaction Status
Consider updating the transaction status to reflect the actual state:

```php
// Mark transactions with errors as 'failed' instead of 'success'
WelcomeVoucherTransaction::where('status', 'success')
    ->whereNotNull('error_message')
    ->update(['status' => 'failed']);
```

#### 3. Create a Filtered Void Command
Add a filter to only void transactions that were actually successful:

```bash
# Only void transactions without error messages
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --filter-clean
```

### Best Practices

#### 1. Always Check Transaction History
Before voiding, verify the transaction was successful:
```bash
# Dry run to see what will be processed
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --dry-run
```

#### 2. Use Proper Error Handling
The improved command now shows:
- ✓ Clear error messages
- ✓ Context about why the void failed
- ✓ Original transaction error information

#### 3. Monitor Transaction Status
Regularly check for transactions that are marked as 'success' but have error messages:
```sql
SELECT id, customer_id, multicommit_id, status, error_message, created_at 
FROM welcome_voucher_transactions 
WHERE status = 'success' 
AND error_message IS NOT NULL;
```

### Expected Behavior

#### Successful Void Operation
```
✓ Successfully voided transaction ID 123
```

#### Failed Void Operation (Transaction Never Existed)
```
✗ Failed to void transaction ID 1: transactionId does not exist
  → This transaction may have already been voided, is too old to void, or never existed in Advocado's system
  → Original transaction had error: Transaction timeout - exceeded 5 minutes
```

#### Failed Void Operation (Already Voided)
```
✗ Failed to void transaction ID 456: Transaction already voided
  → This transaction has already been processed
```

### API Response Codes

| Code | Status | Meaning |
|------|--------|---------|
| 200 | success | Transaction successfully voided |
| 501 | fail | Transaction does not exist or cannot be voided |
| 400 | error | Invalid request parameters |
| 401 | error | Authentication failed |

### Next Steps

1. **Identify Clean Transactions**: Find transactions that were actually successful
2. **Test with Clean Data**: Try voiding transactions without error messages
3. **Update Data Model**: Consider adding a field to track actual Advocado success status
4. **Implement Filtering**: Add options to filter out problematic transactions

### Example: Finding Clean Transactions

```bash
# Find transactions that are truly successful
php artisan tinker --execute="
\$clean = \App\Models\WelcomeVoucherTransaction::where('status', 'success')
    ->whereNull('error_message')
    ->whereNotNull('multicommit_id')
    ->get();
echo 'Clean transactions: ' . \$clean->count() . PHP_EOL;
foreach(\$clean as \$t) {
    echo 'ID: ' . \$t->id . ', Multicommit: ' . \$t->multicommit_id . PHP_EOL;
}
"
```

This will help you identify which transactions can actually be voided successfully.

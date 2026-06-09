# Welcome Voucher Transactions Void Functionality

This document explains how to use the new void transaction functionality for welcome voucher transactions in the Koppiku CMS.

## Overview

The system now supports voiding welcome voucher transactions that were previously processed through the Advocado POS API. This is useful for correcting errors or reversing transactions when needed.

## API Endpoint

**POST** `/api/avocado/void/welcome-voucher-transactions`

## Request Parameters

### Required Parameters

- `type` (string): The type of range selection
  - `"id_range"`: Void transactions by database ID range
  - `"multicommit_ids"`: Void transactions by specific multicommit IDs

### Conditional Parameters

#### For ID Range (`type: "id_range"`)
- `start_id` (integer): Starting transaction ID (inclusive)
- `end_id` (integer): Ending transaction ID (inclusive)

#### For Multicommit IDs (`type: "multicommit_ids"`)
- `multicommit_ids` (array): Array of multicommit IDs to void

### Optional Parameters

- `reason` (string): Reason for voiding the transactions (max 255 characters)

## Request Examples

### Void by ID Range
```json
{
    "type": "id_range",
    "start_id": 100,
    "end_id": 150,
    "reason": "Correcting duplicate transactions"
}
```

### Void by Multicommit IDs
```json
{
    "type": "multicommit_ids",
    "multicommit_ids": [
        "abc123-def456-ghi789",
        "xyz789-uvw456-rst123"
    ],
    "reason": "Customer requested refund"
}
```

## Response Format

### Success Response (200)
```json
{
    "status": 200,
    "message": "Void operation completed. Success: 2, Failed: 1, Already Redeemed: 1",
    "data": {
        "summary": {
            "total_processed": 4,
            "successful": 2,
            "failed": 1,
            "already_redeemed": 1
        },
        "results": [
            {
                "transaction_id": 100,
                "multicommit_id": "abc123-def456-ghi789",
                "customer_id": 25,
                "status": "voided",
                "message": "Successfully voided",
                "void_response": {
                    "code": 200,
                    "status": "success",
                    "message": "Transaction voided successfully"
                }
            },
            {
                "transaction_id": 101,
                "multicommit_id": "xyz789-uvw456-rst123",
                "customer_id": 26,
                "status": "voided",
                "message": "Successfully voided",
                "void_response": {
                    "code": 200,
                    "status": "success",
                    "message": "Transaction voided successfully"
                }
            },
            {
                "transaction_id": 102,
                "multicommit_id": "def456-ghi789-jkl012",
                "customer_id": 27,
                "status": "failed",
                "message": "Transaction does not exist",
                "void_response": {
                    "code": 501,
                    "status": "fail",
                    "message": "Transaction does not exist"
                }
            },
            {
                "transaction_id": 103,
                "multicommit_id": "ghi789-jkl012-mno345",
                "customer_id": 28,
                "status": "redeemed",
                "message": "Transaction already redeemed - cannot be voided",
                "void_response": {
                    "code": 422,
                    "status": "error",
                    "message": "Transaction already redeemed",
                    "void_metadata": {
                        "void_attempted_at": "2025-01-27T15:30:00.000Z",
                        "reason": "Customer requested refund",
                        "void_type": "manual_void",
                        "void_status": "redeemed",
                        "detected_reason": "Transaction already redeemed"
                    }
                }
            }
        ]
    }
}
```

### Error Responses

#### No Transactions Found (404)
```json
{
    "status": 404,
    "message": "No eligible transactions found for voiding",
    "data": {
        "type": "id_range",
        "criteria": {
            "start_id": 100,
            "end_id": 150
        }
    }
}
```

#### Validation Error (422)
```json
{
    "status": 422,
    "message": "Validation failed",
    "errors": {
        "start_id": ["The start id field is required when type is id_range."]
    }
}
```

## Important Notes

1. **Eligible Transactions**: Only transactions with status `"success"` and a valid `multicommit_id` can be voided.

2. **Advocado API Integration**: The system calls the Advocado POS API void endpoint for each transaction.

3. **Status Update**: Successfully voided transactions are marked with status `"voided"` in the database.

4. **Response Storage**: ALL void attempt results are saved to the database:
   - **Success**: `void_status = 'success'` - Transaction successfully voided
   - **Already Redeemed**: `void_status = 'redeemed'` - Transaction cannot be voided (detected via API response)
   - **Failed**: `void_status = 'failed'` - Void attempt failed (API error, transaction doesn't exist, etc.)
   - **Exception**: `void_status = 'exception'` - System error during void attempt

5. **Enhanced Metadata**: Void responses include additional metadata such as:
   - `void_metadata.voided_at` or `void_metadata.void_attempted_at`: Timestamp of the void operation
   - `void_metadata.reason`: The reason provided for voiding
   - `void_metadata.void_type`: Type of void operation (e.g., "manual_void")
   - `void_metadata.void_status`: Status of the void attempt ("success", "failed", "exception")

6. **Logging**: All void operations are logged for audit purposes.

7. **Error Handling**: If some transactions fail to void, the system will continue processing the remaining transactions and provide a detailed summary.

8. **Already Redeemed Detection**: The system automatically detects when transactions cannot be voided because they have already been redeemed by analyzing the Advocado API response:
   - **API Response Check**: Detects error messages from Advocado API indicating already redeemed transactions
   - **Database Storage**: Transactions identified as already redeemed are marked with `void_status = 'redeemed'` in the database
   - **Error Pattern Matching**: Uses comprehensive pattern matching to identify redeemed transaction errors

## Accessing Void Responses

You can access void responses from the database using the model methods:

```php
// Get a transaction
$transaction = WelcomeVoucherTransaction::find(1);

// Check void status
if ($transaction->isVoided()) {
    echo "Transaction successfully voided";
} elseif ($transaction->isVoidFailed()) {
    echo "Void operation failed";
} elseif ($transaction->isVoidException()) {
    echo "Void operation had an exception";
} elseif ($transaction->isVoidRedeemed()) {
    echo "Transaction already redeemed - cannot be voided";
}

// Get void information
$voidResponse = $transaction->getVoidResponse();     // Raw void response
$voidStatus = $transaction->getVoidStatus();         // success/failed/exception
$voidReason = $transaction->getVoidReason();         // Reason for voiding
$voidedAt = $transaction->voided_at;                 // When it was voided

// Get void metadata (from enhanced advocado_response)
$voidMetadata = $transaction->getVoidMetadata();
```

### Querying Void Transactions

```php
// Get all successfully voided transactions
$voidedTransactions = WelcomeVoucherTransaction::where('void_status', 'success')->get();

// Get all failed void attempts
$failedVoids = WelcomeVoucherTransaction::where('void_status', 'failed')->get();

// Get all already redeemed transactions
$redeemedTransactions = WelcomeVoucherTransaction::where('void_status', 'redeemed')->get();

// Get transactions voided in the last 24 hours
$recentVoids = WelcomeVoucherTransaction::where('void_status', 'success')
    ->where('voided_at', '>=', now()->subDay())
    ->get();

// Get transactions voided for a specific reason
$refundVoids = WelcomeVoucherTransaction::where('void_reason', 'like', '%refund%')->get();

// Get all transactions that cannot be voided (redeemed or failed)
$nonVoidableTransactions = WelcomeVoucherTransaction::whereIn('void_status', ['redeemed', 'failed'])->get();

// Get all transactions with any void attempt (regardless of result)
$allVoidAttempts = WelcomeVoucherTransaction::whereNotNull('void_status')->get();

// Get transactions by specific void status
$successfulVoids = WelcomeVoucherTransaction::where('void_status', 'success')->get();
$failedVoids = WelcomeVoucherTransaction::where('void_status', 'failed')->get();
$redeemedVoids = WelcomeVoucherTransaction::where('void_status', 'redeemed')->get();
$exceptionVoids = WelcomeVoucherTransaction::where('void_status', 'exception')->get();
```

## Database Changes

- Added `"voided"` status to the `welcome_voucher_transactions` table enum
- New migration: `2025_09_16_025730_add_voided_status_to_welcome_voucher_transactions_table.php`
- Enhanced `advocado_response` field to store comprehensive void response data
- **New dedicated void columns** (migration: `2025_01_27_150000_add_void_columns_to_welcome_voucher_transactions_table.php`):
  - `void_response` (JSON): Stores the raw void response from Advocado API
  - `void_status` (ENUM): Tracks void operation status (`success`, `failed`, `exception`, `redeemed`)
  - `voided_at` (TIMESTAMP): Records when the transaction was successfully voided
  - `void_reason` (VARCHAR): Stores the reason provided for voiding
- **Enhanced void status detection** (migration: `2025_01_27_160000_add_redeemed_to_void_status_enum.php`):
  - Added `redeemed` status to detect transactions that cannot be voided because they're already redeemed

## Database Storage Structure

Every void attempt is saved to the database with the following structure:

```sql
-- Example of void attempt results in the database
SELECT 
    id,
    customer_id,
    multicommit_id,
    void_status,           -- 'success', 'failed', 'redeemed', 'exception'
    void_response,         -- JSON response from Advocado API or error details
    void_reason,           -- Reason provided for voiding
    voided_at,             -- Timestamp when successfully voided (only for 'success')
    processed_at           -- Timestamp when void attempt was processed
FROM welcome_voucher_transactions 
WHERE void_status IS NOT NULL;
```

### Void Status Values:
- **`success`**: Transaction was successfully voided via Advocado API
- **`failed`**: Void attempt failed (API error, transaction doesn't exist, etc.)
- **`redeemed`**: Transaction cannot be voided because it's already been redeemed/used
- **`exception`**: System error occurred during void attempt

## Security Considerations

- This endpoint should be protected with appropriate authentication/authorization
- Consider adding rate limiting for bulk operations
- Ensure proper logging for audit trails

## Command Line Interface

You can also void transactions using the command line interface:

### Basic Usage
```bash
# Void by ID range (dry run first)
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --dry-run

# Void by ID range (live)
php artisan avocado:void-transactions --type=id_range --start-id=1 --end-id=4 --reason="Correcting duplicates"

# Void by multicommit IDs
php artisan avocado:void-transactions --type=multicommit_ids --multicommit-ids="abc123,def456" --reason="Customer refund"
```

### Command Options
- `--type`: `id_range` or `multicommit_ids`
- `--start-id` / `--end-id`: For ID range selection
- `--multicommit-ids`: Comma-separated multicommit IDs
- `--reason`: Reason for voiding
- `--dry-run`: Test without actually voiding
- `--force`: Skip confirmation prompt

For detailed CLI documentation, see [CLI_VOID_COMMANDS.md](CLI_VOID_COMMANDS.md)

## Testing

### API Testing
You can test the API functionality using tools like Postman or curl:

```bash
curl -X POST "https://your-domain.com/api/avocado/void/welcome-voucher-transactions" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "id_range",
    "start_id": 1,
    "end_id": 10,
    "reason": "Test void operation"
  }'
```

### CLI Testing
```bash
# Test with dry run
php artisan avocado:void-transactions --type=id_range --start-id=1 --end-id=10 --dry-run

# Get help
php artisan avocado:void-transactions --help
```

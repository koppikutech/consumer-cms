# Command Line Interface for Voiding Welcome Voucher Transactions

This document explains how to use the command-line interface to void welcome voucher transactions.

## Command Overview

**Command:** `php artisan avocado:void-transactions`

**Description:** Void welcome voucher transactions by ID range or multicommit IDs

## Usage Examples

### 1. Void by ID Range (Dry Run)
```bash
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --dry-run
```

### 2. Void by ID Range (Live)
```bash
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --reason="Correcting duplicate transactions"
```

### 3. Void by Multicommit IDs
```bash
php artisan avocado:void-transactions --type=multicommit_ids --multicommit-ids="abc123-def456,xyz789-uvw456" --reason="Customer requested refund"
```

### 4. Force Mode (Skip Confirmation)
```bash
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --force --reason="Automated correction"
```

### 5. Clean Transactions Only
```bash
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --clean-only --reason="Voiding only successful transactions"
```

## Command Options

| Option | Description | Required | Default |
|--------|-------------|----------|---------|
| `--type` | Type of range selection (`id_range` or `multicommit_ids`) | No | `id_range` |
| `--start-id` | Starting transaction ID (for id_range type) | Yes* | - |
| `--end-id` | Ending transaction ID (for id_range type) | Yes* | - |
| `--multicommit-ids` | Comma-separated multicommit IDs (for multicommit_ids type) | Yes* | - |
| `--reason` | Reason for voiding transactions | No | "Transaction voided via command line" |
| `--dry-run` | Show what would be voided without actually voiding | No | false |
| `--force` | Skip confirmation prompt | No | false |
| `--clean-only` | Only process transactions without error messages | No | false |

*Required based on the type selected

## Sample Output

### Dry Run Example
```
=== VOID TRANSACTIONS SUMMARY ===
Type: id_range
ID Range: 100 - 150
Reason: Testing void operation
Mode: DRY RUN
Total transactions to void: 3

+----+-------------+------------------+--------+---------------------+
| ID | Customer ID | Multicommit ID   | Status | Created At          |
+----+-------------+------------------+--------+---------------------+
| 100| 25          | abc123-def456    | success| 2025-01-15 10:30:00 |
| 101| 26          | xyz789-uvw456    | success| 2025-01-15 10:31:00 |
| 102| 27          | rst123-ghi789    | success| 2025-01-15 10:32:00 |
+----+-------------+------------------+--------+---------------------+

Dry run completed. No transactions were actually voided.
```

### Live Operation Example
```
=== VOID TRANSACTIONS SUMMARY ===
Type: id_range
ID Range: 100 - 150
Reason: Correcting duplicate transactions
Mode: LIVE
Total transactions to void: 3

+----+-------------+------------------+--------+---------------------+
| ID | Customer ID | Multicommit ID   | Status | Created At          |
+----+-------------+------------------+--------+---------------------+
| 100| 25          | abc123-def456    | success| 2025-01-15 10:30:00 |
| 101| 26          | xyz789-uvw456    | success| 2025-01-15 10:31:00 |
| 102| 27          | rst123-ghi789    | success| 2025-01-15 10:32:00 |
+----+-------------+------------------+--------+---------------------+

Do you want to proceed with voiding these transactions? (yes/no) [no]:
> yes

Starting void process...
Getting Advocado authentication token...
Token obtained successfully
████████████████████████████████████████ 100%

=== VOID OPERATION COMPLETED ===
Total processed: 3
Successful: 3
Failed: 0

All transactions voided successfully!
```

## Error Handling

### Common Error Messages

1. **Missing Required Parameters:**
   ```
   Both --start-id and --end-id are required for id_range type
   ```

2. **Invalid Parameters:**
   ```
   Start ID and End ID must be numeric
   Start ID must be less than or equal to End ID
   ```

3. **No Transactions Found:**
   ```
   No eligible transactions found for voiding
   ```

4. **Authentication Failure:**
   ```
   Failed to get Advocado authentication token
   ```

5. **Partial Failures:**
   ```
   === VOID OPERATION COMPLETED ===
   Total processed: 3
   Successful: 2
   Failed: 1
   
   Some transactions failed to void. Check the logs for details.
   ```

## Best Practices

### 1. Always Use Dry Run First
```bash
# Test what will be voided
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --dry-run

# If satisfied, run the actual void
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --reason="Your reason here"
```

### 2. Use Descriptive Reasons
```bash
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --reason="Customer complaint - duplicate welcome vouchers issued"
```

### 3. Batch Operations
For large ranges, consider processing in smaller batches:
```bash
# Process 50 transactions at a time
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=149 --reason="Batch 1"
php artisan avocado:void-transactions --type=id_range --start-id=150 --end-id=199 --reason="Batch 2"
```

### 4. Automation with Force Flag
For automated scripts, use the `--force` flag to skip confirmation:
```bash
php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --force --reason="Automated correction"
```

## Logging

All void operations are logged with the following information:
- Transaction ID
- Multicommit ID
- Customer ID
- Timestamp
- Success/failure status
- Error messages (if any)

Logs can be found in: `storage/logs/laravel.log`

## Safety Features

1. **Confirmation Prompt**: By default, the command asks for confirmation before voiding
2. **Dry Run Mode**: Test operations without actually voiding transactions
3. **Validation**: Comprehensive parameter validation
4. **Error Handling**: Continues processing even if some transactions fail
5. **Detailed Reporting**: Shows exactly what was processed and results

## Exit Codes

- `0`: Success (all transactions voided successfully)
- `1`: Error (validation error, authentication failure, or some transactions failed)

## Integration with Cron Jobs

You can schedule void operations using cron jobs:

```bash
# Add to crontab to run daily at 2 AM
0 2 * * * cd /path/to/koppiku-cms && php artisan avocado:void-transactions --type=id_range --start-id=100 --end-id=150 --force --reason="Daily cleanup"
```

## Troubleshooting

### Command Not Found
If you get "command not found", make sure the command is registered in `app/Console/Kernel.php`:
```php
protected $commands = [
    // ... other commands
    \App\Console\Commands\VoidWelcomeVoucherTransactions::class,
];
```

### Permission Issues
Ensure the web server has proper permissions to execute the command and access the database.

### Database Connection
Make sure your database connection is properly configured in `.env` file.

# Welcome Voucher Transactions CSV Export

## Overview
This feature allows you to export all welcome voucher transactions to a CSV file, including customer details from the customers table.

## Endpoint
```
GET /api/avocado/export/welcome-voucher-transactions-csv
```

### Query Parameters
- `from_id` (optional) - Filter transactions with ID >= from_id
- `to_id` (optional) - Filter transactions with ID <= to_id

**Examples:**
- `GET /api/avocado/export/welcome-voucher-transactions-csv?from_id=1&to_id=5850`
- `GET /api/avocado/export/welcome-voucher-transactions-csv?from_id=1000` (all transactions from ID 1000 onwards)
- `GET /api/avocado/export/welcome-voucher-transactions-csv?to_id=5000` (all transactions up to ID 5000)

## Features
- Exports welcome voucher transactions with customer details (excludes failed transactions)
- Includes customer information: CRM ID, Country Code, Mobile Number, Customer Name
- Includes transaction details: Status, Void Status, Void Reason, Error Messages, etc.
- **ID Range Filtering** - Filter transactions by ID range using `from_id` and `to_id` parameters
- **Unique Customer Count** - Shows total number of unique customers in the export
- **Automatic Filtering** - Excludes transactions with "failed" status
- Generates timestamped CSV files
- Uses existing CSV export functionality (no additional packages required)

## CSV Columns
The exported CSV includes the following columns:

1. **Transaction ID** - Unique transaction identifier
2. **Customer ID** - Customer ID from welcome_voucher_transactions table
3. **CRM ID** - Customer's CRM ID from customers table
4. **Country Code** - Customer's country code from customers table
5. **Mobile No** - Customer's mobile number from customers table
6. **Customer Name** - Customer's full name (first_name + last_name)
7. **Advocado Vouchers** - JSON data of advocado vouchers
8. **Multi Commit ID** - Multi commit identifier
9. **Status** - Transaction status
10. **Void Status** - Void status (success, failed, exception, redeemed)
11. **Void Reason** - Reason for void if applicable
12. **Void Response** - Complete void response data from Advocado API
13. **Processed At** - When the transaction was processed
14. **Voided At** - When the transaction was voided (if applicable)
15. **Created At** - Transaction creation timestamp
16. **Updated At** - Transaction last update timestamp

## Usage Examples

### Using cURL
```bash
# Export all transactions
curl -X GET "http://your-domain.com/api/avocado/export/welcome-voucher-transactions-csv" \
     -H "Accept: text/csv" \
     --output welcome_voucher_transactions.csv

# Export transactions with ID range
curl -X GET "http://your-domain.com/api/avocado/export/welcome-voucher-transactions-csv?from_id=1&to_id=5850" \
     -H "Accept: text/csv" \
     --output welcome_voucher_transactions_filtered.csv
```

### Using Browser
Simply navigate to:
```
# All transactions
http://your-domain.com/api/avocado/export/welcome-voucher-transactions-csv

# Filtered transactions (ID 1 to 5850)
http://your-domain.com/api/avocado/export/welcome-voucher-transactions-csv?from_id=1&to_id=5850
```

The browser will automatically download the CSV file with a timestamped filename like:
- `welcome_voucher_transactions_export_20250127_143022.csv` (all transactions)
- `welcome_voucher_transactions_export_20250127_143022_filtered.csv` (filtered transactions)

### Using JavaScript/Fetch
```javascript
fetch('/api/avocado/export/welcome-voucher-transactions-csv')
  .then(response => response.blob())
  .then(blob => {
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'welcome_voucher_transactions.csv';
    a.click();
  });
```

## File Format
- **Format**: CSV (Comma-Separated Values)
- **Encoding**: UTF-8
- **Headers**: Included in the first row
- **Delimiter**: Comma (,)
- **Quote Character**: Double quotes (")

## File Structure
The CSV file includes:
1. **Header Information** (first 4-5 rows):
   - Export title
   - Generation timestamp
   - Total record count
   - Total unique customer count
   - Filter information (if applied)
   - Empty line

2. **Column Headers** (after header info)

3. **Data Rows** (starting after headers)

## Data Handling
- **Missing Customer Data**: Shows "N/A" when customer relationship is not found
- **JSON Data**: Advocado vouchers and void responses are exported as JSON strings
- **Date Formatting**: All dates are formatted as "Y-m-d H:i:s"
- **Null Values**: Empty or null values are displayed as "N/A"
- **Failed Transactions**: Automatically excluded from export (status != 'failed')
- **Void Response Data**: Complete void response from Advocado API (includes success, failed, exception, and redeemed responses)

## Performance Considerations
- The endpoint loads all transactions at once using Eloquent relationships
- For large datasets, consider adding pagination or date filtering
- Uses `with('customer')` to eager load customer relationships for better performance

## Security
- Currently no authentication required (consider adding middleware if needed)
- No sensitive data exposure (only customer contact info and transaction details)

## Error Handling
- If no transactions exist, an empty CSV with headers will be generated
- Database connection errors will return HTTP 500
- File generation errors are handled gracefully

## Future Enhancements
- Add date range filtering
- Add customer ID filtering
- Add status filtering
- Add pagination for large datasets
- Add authentication middleware
- Add Excel format support
- Add compression for large files
- Add void status filtering
- Add customer name search filtering

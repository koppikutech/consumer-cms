### Local Environment Setup
Before starting, you must ensure you have [Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/) installed.

1. Navigate to the project folder.
2. Create your local environment file by running the command `cp .env.example .env`.
3. Modify `.env` file to allow access to the local database with the following content:
```yaml
DB_CONNECTION=mysql
DB_HOST=koppiku-db
DB_PORT=3306
DB_DATABASE=koppiku
DB_USERNAME=user
DB_PASSWORD=password
```
4. Use the following command to securely generate a JWT secret token and update the `.env` file.
```bash
# Using Node
node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"

# Using Python
python3 -c "import secrets; print(secrets.token_hex(32))"
```
5. Continue modifying the `.env` file to input the necessary environment variables.
6. Run the command `php artisan key:generate` once to securely generate value for `APP_KEY`.
7. Run the command `docker compose up --build -d`. This will start your local development server.
8. Wait for a few seconds to a minute then access project at http://localhost/.
9. Wait for a few seconds to a minute then access PHPMyAdmin at http://localhost:9090/ with credentials `root:toor`.

### Avocado API Documentation

### API Credentials

- **Description:** Add these variables on your env.

```
AVOCADO_USERNAME=4a630afd-1db6-4da1-96f2-b0cd816c1d76
AVOCADO_PASSWORD=8eb4443257a42c769b2a951741eb170e
```

### POST /api/avocado/customer/{customer_id}/{unique_id}

- **Description:** This endpoint allows you to "Get Customer Data by Mobile Number".
- **Request URL:** `http://127.0.0.1/api/avocado/customer/{customer_id}/{unique_id}`
- **Request URL:** `127.0.0.1/api/avocado/customer/65/90036219`
- **Method:** `POST`
- **Body Parameters:**
  - `token` _(string, required)_: The authentication token required to access the endpoint.

**Example Request in Postman:**
![POST /api/avocado/customer](images/post_avocado_customer.png)

**Sample Body:**

```json
{
  "token": "WbFdU5Az6z76t6KPiU6PlYzV40Heg7TzkjPBRJaFAIxEkfLNKFA0Zmp0Fvb1584U3Ec3BavHib3d2w..."
}
```

**Sample Response:**

```json
{
  "code": 200,
  "status": "success",
  "data": {
    "firstName": "**********",
    "lastName": "**********",
    "phoneNumber": "90036219",
    "countryCallingCode": 65,
    "email": "**********",
    "dateOfBirth": "1970-01-01T00:00:00.000Z",
    "gender": "**********",
    "id": "00f9761e-ab5a-4f7a-99ec-ad21e64db9df",
    "pg_firstName": "Eric Chia",
    "pg_lastName": "",
    "pg_dateOfBirth": "1965-05-05T00:00:00.000Z",
    "cardNumbers": ["**********", "**********", "**********", "**********"],
    "campaignBalances": [
      {
        "campaignId": "1da82c5f-e2b9-489f-9a37-f8e3d577fbdb",
        "campaignType": "cashback",
        "name": "Cashback",
        "description": "Cashback",
        "expireDate": "2022-08-17 23:59:59",
        "amounts": 0
      },
      {
        "campaignId": "9ad8d232-e854-4fde-85e7-62acdcc2bcea",
        "campaignType": "voucher",
        "name": "5% Voucher (min Spend $10, Cap at $1)",
        "description": "<p>5% Voucher</p>",
        "expireDate": "2024-05-22 23:59:59",
        "vouchers": 5,
        "itemPrice": 0
      },
      {
        "campaignId": "68fef318-44c1-4fdb-a6b1-57dfd073c5d6",
        "campaignType": "voucher",
        "name": "$100 Birthday Voucher for Platinum",
        "description": "$100 Birthday Voucher for Platinum",
        "expireDate": "2022-07-29 23:59:59",
        "vouchers": 1,
        "itemPrice": 0
      },
      {
        "campaignId": "ca6f35c5-a962-4725-b079-55db03036915",
        "campaignType": "voucher",
        "name": "$10 Birthday Voucher (min Spend $50)",
        "description": "$10 Birthday Voucher",
        "expireDate": "2023-06-22 23:59:59",
        "vouchers": 4,
        "itemPrice": 0
      },
      {
        "campaignId": "e4630610-eebb-4481-a965-42e441d03e6c",
        "campaignType": "voucher",
        "name": "Free Milkshake Voucher",
        "description": "Milkshake Voucher",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 0
      },
      {
        "campaignId": "1ee1a7e7-a425-46af-94db-bfe1ef8ab6a8",
        "campaignType": "stored-value",
        "name": "The Singapore Bakery Stored Value",
        "description": "The Singapore Bakery Stored Value",
        "expireDate": null,
        "values": 0
      },
      {
        "campaignId": "d2772d99-823c-40d3-a528-3a5253dcae3e",
        "campaignType": "loyalty",
        "name": "The Singapore Bakery Points",
        "description": "Points",
        "expireDate": "2025-04-17 23:59:59",
        "points": 1406
      },
      {
        "campaignId": "dfe8a4fa-b102-4a22-bd7a-2017a27d3581",
        "campaignType": "voucher",
        "name": "10% Discount",
        "description": "10% Discount T&C",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 0
      },
      {
        "campaignId": "6fa2e977-b889-4fc7-abeb-188c2c8047cc",
        "campaignType": "voucher",
        "name": "$10 Discount",
        "description": "$10 Discount T&C",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 0
      },
      {
        "campaignId": "f6eaeb1e-49ff-4026-a15d-fbb22b7894ba",
        "campaignType": "voucher",
        "name": "Free cake",
        "description": "A Future Where People and Nature Thrive\n\nBy maximizing our ability to effect change between now and 2030, we can shape a brighter future for people and our planet.\nWho We Are\n\nWe impact conservation in more than 70 countries and territories thanks to our members, staff and scientists.\nWhat We Do\n\nGuided by science and equity, we find paths to solve climate change and biodiversity loss. We’re determined to make a major difference by 2030.\nHow To Help\n\nFrom volunteering to reducing your carbon footprint, there are so many ways you can get involved.\nDonate to Our Mission\n\nDonate today and you’ll be a member, funding urgent direct conservation and advocacy.",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 10
      },
      {
        "campaignId": "82b9c660-bbfc-4362-8035-106941303fa3",
        "campaignType": "voucher",
        "name": "5% Voucher - LF",
        "description": "5% Voucher - LF",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 5
      },
      {
        "campaignId": "d0cb9192-2ba7-4b21-9ed3-a2eb64784700",
        "campaignType": "voucher",
        "name": "$50 Off Birthday voucher for Premium",
        "description": "$50 Off voucher for Premium",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 0
      },
      {
        "campaignId": "a0c008f7-84cb-420f-9976-25bb9da056bc",
        "campaignType": "prepaid",
        "name": "10 coffees",
        "description": "10 coffees for $10",
        "expireDate": null,
        "items": 0
      },
      {
        "campaignId": "6e41b20b-0a45-4878-ba30-048692d2de3c",
        "campaignType": "voucher",
        "name": "100%",
        "description": "free item",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": 0
      },
      {
        "campaignId": "a074c499-8b22-4d4d-9e67-1e8541e9b445",
        "campaignType": "voucher",
        "name": "$5 discount voucher for Croissant",
        "description": "<p>$5 discount voucher for Croissant</p>",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": null
      },
      {
        "campaignId": "9133fa4a-4409-4b91-aa88-232790d5692c",
        "campaignType": "voucher",
        "name": "30% off for Chicken Floss Bun",
        "description": "<p>30% off for Chicken Floss Bun</p>",
        "expireDate": null,
        "vouchers": 0,
        "itemPrice": null
      }
    ],
    "offers": [
      {
        "campaignId": "6157a2eb-ad36-4f5d-887d-8619a27734da",
        "campaignType": "one-time-offer",
        "name": "Scan to get Free Voucher",
        "description": "Package includes:\n\nOne (1) wu ren pastry 五仁酥\nOne (1) black sesame pastry 黑芝麻酥\nOne (1) pandan pastry 斑斓酥\nOne (1) white lotus with egg yolk pastry 白莲蓉蛋黄酥\nOne (1) red date with wolfberry pastry 红枣枸杞酥\nOne (1) purple sweet potato pastry 紫薯酥",
        "expireDate": null,
        "items": 1
      }
    ],
    "membership": [
      {
        "campaignId": "bd55a25c-80a2-4f6a-88c0-615163a8370c",
        "expiredDate": "2024-11-07T20:03:40.959Z",
        "membershipTagName": "Basic",
        "tierId": "e70f1235-4100-4b39-bddd-a6f9b5bbcba2",
        "position": 1,
        "description": "The Baker Membership"
      }
    ],
    "pdpa": "1"
  }
}
```

### POST /api/avocado/merchant/pdpa

- **Description:** This endpoint allows you to "Retrieve Merchant PDPA".
- **Request URL:** `http://127.0.0.1/api/avocado/merchant/pdpa`
- **Method:** `POST`
- **Body Parameters:**
  - `token` _(string, required)_: The authentication token required to access the endpoint.

**Example Request in Postman:**
![POST /api/avocado/customer](images/post_avocado_customer.png)

**Sample Body:**

```json
{
  "token": "WbFdU5Az6z76t6KPiU6PlYzV40Heg7TzkjPBRJaFAIxEkfLNKFA0Zmp0Fvb1584U3Ec3BavHib3d2w..."
}
```

**Sample Response:**

```json
{
  "code": 200,
  "status": "success",
  "data": {
    "pdpaContent": "<p>In order to register for The Singapore Bakery’s loyalty program (the “The Singapore Bakery Program”), you will be required to provide personal information to The Singapore Bakery and to Advocado Pte Ltd. (“Advocado”), including through the customer loyalty platform maintained by Advocado (“advocado.me”). Some of this information will comprise personal data (“Personal Data”) as defined under the Personal Data Protection Act 2012 (the “PDPA”).</p><p>Advocado may collect, use and disclose your Personal Data which you have provided in the The Singapore Bakery Program registration form and upon registration at advocado.me, in accordance with the PDPA and Advocado's Privacy Policy.</p><p>With respect to the The Singapore Bakery Program, Personal Data shall only be collected and used by Advocado for the purpose of registering your participation in the The Singapore Bakery Program, as a User of advocado.me, and for other purposes which are permitted under applicable laws and regulations. By participating in the The Singapore Bakery Program through advocado.me, you consent to (a) the collection of your Personal Data by Advocado on behalf of The Singapore Bakery, (b) the disclosure of such Personal Data to The Singapore Bakery for The Singapore Bakery’s marketing and promotional activities, (c) receiving The Singapore Bakery’s promotional material sent to you by Advocado and/or The Singapore Bakery via SMS or e-mail (to the e-mail address supplied in your registration), and (d) receiving The Singapore Bakery’s promotional material through electronic notifications sent via the Advocado mobile application. Where The Singapore Bakery is located outside of Singapore, you acknowledge that your Personal Data may be transferred overseas, subject to the provisions of the PDPA. You may withdraw your consent to the collection, use and disclosure of your Personal Data with respect to the The Singapore Bakery Program by providing thirty (30) days written notice to: dpo@advocado.me.</p><p>Please visit Advocado’s website at advocadoapp.com/privacy for further details on Advocado's Privacy Policy and the collection, use, and disclosure of Personal Data by Advocado in general, including how you may access and correct your personal data or withdraw consent to the collection, use or disclosure of your Personal Data.</p><p>As mentioned above, Advocado will disclose your Personal Data to The Singapore Bakery for the purposes of administering the The Singapore Bakery Program.</p><p>Queries relating to the collection, use or disclosure of Personal Data by Advocado can be directed to dpo@advocado.me.</p>"
  }
}
```

### POST /api/avocado/customer/{id}

- **Description:** This endpoint allows you to "Get Customer Information By ID".
- **Request URL:** `127.0.0.1/api/avocado/customer/63bf0130-5227-49fc-8f4d-20d33da2fe59`
- **Method:** `POST`
- **Body Parameters:**
  - `token` _(string, required)_: The authentication token required to access the endpoint.

**Sample Body:**

```json
{
  "token": "WbFdU5Az6z76t6KPiU6PlYzV40Heg7TzkjPBRJaFAIxEkfLNKFA0Zmp0Fvb1584U3Ec3BavHib3d2w..."
}
```

**Sample Response:**

```json
{
  "code": 200,
  "status": "success",
  "data": {
    "id": "63bf0130-5227-49fc-8f4d-20d33da2fe59",
    "countryCallingCode": 65,
    "phoneNumber": "80122069",
    "dateOfBirth": "**********",
    "email": "**********",
    "firstName": "**********",
    "gender": "**********",
    "lastName": "**********",
    "campaignBalances": [],
    "pdpa": "0",
    "membership": {},
    "cardNumbers": []
  }
}
```

### POST /api/avocado/update/customer/pdpa

- **Description:** This endpoint allows you to "Update Customer PDPA".
- **Request URL:** `127.0.0.1/api/avocado/update/customer/pdpa`
- **Method:** `POST`
- **Body Parameters:**
  - `token` _(string, required)_: The authentication token required to access the endpoint.

**Sample Body:**

```json
{
  "countryCallingCode": 65,
  "phoneNumber": 90036219,
  "pdpa": 1,
  "token": "WBfdU5Az6r76t6KPIu6PlyzV40Heg7TzKjPBRJaFAIxEkflNFKA0ZmpOfVb1584U3Ec3BavHib3d2WrfNojs5Cu91BBn0Kqyfj68SmLNfwGDUtp5wCj8c7VTd4JbqCOqiyKwjAILPL0miGGMnmLqWAEjQwFrYr5bQXsq3V6Dr67bShW04z96tYjTVbfldQz8yZYxn5gHfy7r1U6krzvEIRT0SVfBz5KvUbzL5ZbXA0sa6d6F5mURJhHfiTJdM5G9"
}
```

**Sample Response:**

```json
{
  "code": 200,
  "status": "success",
  "data": {
    "firstName": "Eric Chia",
    "lastName": "",
    "phoneNumber": "90036219",
    "countryCallingCode": 65,
    "email": "ericchia@me.com",
    "dateOfBirth": "1965-05-05T00:00:00.000Z",
    "gender": "Male",
    "id": "00f9761e-ab5a-4f7a-99ec-ad21e64db9df",
    "pdpa": "1"
  }
}
```

### POST /api/avocado/store/customer/data

- **Description:** This endpoint allows you to "Create Customer Data". Please note that this api endpoint also syncs crm_id to your database > customers table
- **Request URL:** `127.0.0.1/api/avocado/store/customer/data`
- **Method:** `POST`
- **Body Parameters:**
  - `token` _(string, required)_: The authentication token required to access the endpoint.

**Sample Body of Required Fields:** Please note these fields are required and will be submitted to Avocado's API Server

```json
{
  "countryCallingCode": "65",
  "phoneNumber": "13036219",
  "email": "info+customer4@guevarawebgraphics.com",
  "firstName": "Andrew",
  "lastName": "Doe",
  "password": "password",
  "pin": "1234",
  "dateOfBirth": "1990-09-23",
  "token": "WBfdU5Az6r76t6KPIu6PlyzV40Heg7TzKjPBRJaFAIxEkflNFKA0ZmpOfVb1584U3Ec3BavHib3d2WrfNojs5Cu91BBn0Kqyfj68SmLNfwGDUtp5wCj8c7VTd4JbqCOqiyKwjAILPL0miGGMnmLqWAEjQwFrYr5bQXsq3V6Dr67bShW04z96tYjTVbfldQz8yZYxn5gHfy7r1U6krzvEIRT0SVfBz5KvUbzL5ZbXA0sa6d6F5mURJhHfiTJdM5G9"
}
```

**Sample Body of Optional Fields:** Please note these fields are optional and once filled, our system will automatically update the customer information

```
    $create_customer = new Customer();
    $create_customer->crm_id    =  $responseData->data->id; // Avocado's Field
    $create_customer->first_name    =  $request->firstName; // Avocado's Field
    $create_customer->middle_name   =  $request->middle_name ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->last_name =  $request->lastName; // Avocado's Field
    $create_customer->address1  =  $request->address1 ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->address2  =  $request->address2 ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->address3  =  $request->address3 ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->city  =  $request->city ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->postal_code   =  $request->postal_code ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->country_code  =  $request->countryCallingCode; // Avocado's Field
    $create_customer->state_code    =  $request->state_code ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->email =  $request->email; // Avocado's Field
    $create_customer->date_of_birth =  $request->dateOfBirth; // Avocado's Field
    $create_customer->mobile_no =  $request->phoneNumber; // Avocado's Field
    $create_customer->ref_no    =  $request->ref_no ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->latitude  =  $request->latitude ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->longitude =  $request->longitude ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->distance_km   =  $request->distance_km ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->remarks   =  $request->remarks ?? NULL; // Koppiku Customers Table Field (Optional)
    $create_customer->is_active =  1;
    $create_customer->save();
```

**Sample Response:**

```json
{
  "code": 200,
  "status": "success",
  "data": {
    "id": "8d8edb35-5570-42cc-b614-577a7aa0f271",
    "phoneNumber": "13036219",
    "countryCallingCode": 65,
    "firstName": "Andrew",
    "lastName": "Doe",
    "email": "info+customer4@guevarawebgraphics.com",
    "createdAt": "2024-11-03T23:42:06.804Z",
    "dateOfBirth": "1990-09-23"
  }
}
```

### GET /api/avocado/store/customer/data

- **Description:** This endpoint allows you to "Generate Access Token".
- **Request URL:** `127.0.0.1/api/avocado/generate/token`
- **Method:** `POST`

**Sample Response:**

```json
{
  "access_token": {
    "value": "MIs3AeXgTrS6JK0XDEnzZChd7RLgXTBWsnfbXblNKjPN2FSlvvZ4A6CSRThaY8KHHqJ1CEKzzdmPO7CILuPZcTjLuEW1HIZtp0tl3qKcVFGhrYjBHJhbuusrgTM6LBvSDFHRRfIIfQ1RsZ0Gv954Oh160zJIA2KvHdhsMEfq04oak54VujDfdfNdegsGTqx5OPQwVXqyeqqPGe3eei1BzR6YojKmw0EZZvdk3TzDZGqngEGYTM9OtrdjNb8055zG",
    "expirationDate": "2024-11-04T00:29:57.494Z"
  },
  "token_type": "Bearer"
}
```

### GET /api/avocado/generate-multi-commit-id

- **Description:** This endpoint allows you to "Generate Multicommit ID".
- **Request URL:** `127.0.0.1/api/avocado/generate-multi-commit-id`
- **Method:** `GET`

**Sample Response:**

```json
{
  "code": 200,
  "status": "success",
  "data": "b5aa5e2a-939c-40df-be8d-f526272f01cf"
}
```

### JWT Installation?

## composer require firebase/php-jwt

## composer clear-cache

## composer dump-autoload

<?php
    session_start();
    header('Content-Type: application/json; charset=utf-8');

    require '../configs.php';       // MongoDB config
    require '../vendor/autoload.php'; // Composer autoload


    // ---- Utility function for JSON response ----
    function jsonResponse($status, $message, $extra = []) {
        echo json_encode(array_merge([
            "status" => $status,
            "message" => $message
        ], $extra), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ---- Read Input ----
    $rawInput = file_get_contents("php://input");
    if (!$rawInput) {
        jsonResponse("error", "No input data received");
    }

    $data = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonResponse("error", "Invalid JSON format: " . json_last_error_msg());
    }

    // ---- Validate Input ----
    $name  = trim($data['name']  ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');

    $errors = [];
    if (!$name) $errors[] = "Name is required";
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if (!$phone || !preg_match('/^[0-9]{10,15}$/', $phone)) $errors[] = "Valid phone number is required";

    if ($errors) {
        jsonResponse("error", "Validation failed", ["errors" => $errors]);
    }

    // ---- Connect MongoDB ----
    try {
        $seller = $trippUser->findOne(["email" => $email]);

        if (!$seller || empty($seller['account_number']) || empty($seller['bank_code']) || empty($seller['price'])) {
            jsonResponse("error", "Seller details or valid price not found in database");
        }

        $sellerAcc = $seller['account_number'];
        $sellerBank = $seller['bank_code'];
        $amount = (float)$seller['price'];

    } catch (Exception $e) {
        jsonResponse("error", "MongoDB connection failed: " . $e->getMessage());
    }

    // ---- Flutterwave API ----
    $secretKey = "FLWSECK_TEST-c76338633e9a166651134d9f34f61f4c-X";
    $baseUrl   = "https://api.flutterwave.com/v3/";

    // Function to send CURL request
    function flutterwaveRequest($url, $payload, $secretKey) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $secretKey",
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));

        $resp = curl_exec($ch);
        if ($resp === false) {
            $err = curl_error($ch);
            curl_close($ch);
            jsonResponse("error", "Flutterwave request failed: $err");
        }
        curl_close($ch);

        $result = json_decode($resp, true);
        if (!$result || $result['status'] !== 'success') {
            jsonResponse("error", "Flutterwave API error", ["details" => $result]);
        }
        return $result;
    }

    // ---- Create Subaccounts ----
    $platformSub = flutterwaveRequest(
        $baseUrl."subaccounts",
        [
            "account_bank"   => "044",
            "account_number" => "0690000031",
            "business_name"  => "Company Escrow",
            "business_email" => "company@yourdomain.com",
            "split_type"     => "percentage",
            "split_value"    => 5
        ],
        $secretKey
    );

    $sellerSub = flutterwaveRequest(
        $baseUrl."subaccounts",
        [
            "account_bank"   => $sellerBank,
            "account_number" => $sellerAcc,
            "business_name"  => $name,
            "business_email" => $email,
            "split_type"     => "percentage",
            "split_value"    => 95
        ],
        $secretKey
    );

    // ---- Initialize Payment ----
    $paymentData = [
        "tx_ref"    => "TX-" . time(),
        "amount"    => $amount,
        "currency"  => "NGN",
        "redirect_url" => "https://yourdomain.com/payment-callback.php",
        "customer"  => [
            "email" => $email,
            "phonenumber" => $phone,
            "name" => $name
        ],
        "subaccounts" => [
            ["id" => $platformSub['data']['id'], "transaction_split_ratio" => 5],
            ["id" => $sellerSub['data']['id'],   "transaction_split_ratio" => 95]
        ],
        "meta" => [
            "escrow"   => true,
            "order_id" => "ORDER-" . time()
        ]
    ];

    $payment = flutterwaveRequest($baseUrl."payments", $paymentData, $secretKey);
    $paymentLink = $payment['data']['link'] ?? null;

    if (!$paymentLink) {
        jsonResponse("error", "Failed to generate payment link", ["details" => $payment]);
    }

    // ---- Save Escrow Session ----
    $_SESSION['escrow_payment'] = [
        "tx_ref" => $paymentData['tx_ref'],
        "amount" => $amount,
        "order_id" => $paymentData['meta']['order_id'],
        "platform_subaccount_id" => $platformSub['data']['id'],
        "seller_subaccount_id"   => $sellerSub['data']['id']
    ];

    // ---- Success Response ----
    jsonResponse("success", "Payment initialized successfully", [
        "payment_link" => $paymentLink,
        "subaccounts" => [
            "platform" => $platformSub['data'],
            "seller"   => $sellerSub['data']
        ]
    ]);

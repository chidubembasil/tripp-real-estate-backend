<?php
    session_start();
    header('Content-Type: application/json; charset=utf-8');

    require '../configs.php';
    require '../vendor/autoload.php';

    

    // ---- Utility function for JSON response ----
    function jsonResponse($status, $message, $extra = []) {
        echo json_encode(array_merge([
            "status" => $status,
            "message" => $message
        ], $extra), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    try {
        
       

        // Read optional filters (GET or POST)
        $rawInput = file_get_contents("php://input");
        $data = $rawInput ? json_decode($rawInput, true) : [];

        $filter = [];
        if (!empty($data['email']))   $filter['customer.email'] = $data['email'];
        if (!empty($data['order_id'])) $filter['order_id'] = $data['order_id'];
        if (!empty($data['tx_ref']))   $filter['tx_ref'] = $data['tx_ref'];

        // Fetch transactions
        $cursor = $trippTransaction ->find($filter, [
            "sort" => ["_id" => -1],  // latest first
            "limit" => 50             // prevent overload
        ]);

        $results = [];
        foreach ($cursor as $doc) {
            $results[] = [
                "tx_ref" => $doc['tx_ref'] ?? null,
                "order_id" => $doc['order_id'] ?? null,
                "amount" => $doc['amount'] ?? null,
                "currency" => $doc['currency'] ?? "NGN",
                "status" => $doc['status'] ?? "pending",
                "customer" => $doc['customer'] ?? [],
                "subaccounts" => $doc['subaccounts'] ?? [],
                "created_at" => $doc['created_at'] ?? null
            ];
        }

        // If no transaction found
        if (empty($results)) {
            jsonResponse("success", "No transactions found", ["transactions" => []]);
        }

        // Success response
        jsonResponse("success", "Transactions retrieved successfully", [
            "count" => count($results),
            "transactions" => $results
        ]);

    } catch (Exception $e) {
        jsonResponse("error", "Failed to fetch transactions: " . $e->getMessage());
    }

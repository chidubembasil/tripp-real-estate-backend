<?php

    // property form page
    session_start();

    require '../configs.php';

    $connectProp = file_get_contents('php://input');
    $data = json_decode($connectProp, true);
    $error = [];
    $success = [];

    $data = json_decode($connectProp, true);
    
    
    $title       = $data['title']       ?? null;
    $price       = $data['price']       ?? null;
    $location    = $data['location']    ?? null;
    $type        = $data['type']        ?? null;
    $bedroom     = $data['bedroom']     ?? null;
    $bathroom    = $data['bathroom']    ?? null;
    $squareMeter = $data['squareMeter'] ?? null;
    $year        = $data['year']        ?? null;
    $image       = $data['image']       ?? null;
    $url         = $data['url']         ?? null;
    $description = $data['description'] ?? null;
    $accountNum = $data['accNum'] ?? null;
    $bank = $data['bank'] ?? null;
    $user = $_SESSION['user_id'] ?? null;

    if ($user !== null) {
        $user = new MongoDB\BSON\ObjectId($user);
    }
    
    if(empty($title) || empty($price) || empty($location) || empty($type) || empty($bedroom) || empty($bathroom) || empty($squareMeter) || empty($year) || empty($image) || empty($url)){
    $error[] = "Complete your listing";    
    }else{
        $property = [
            '_id' => 1,
            'user_id'          => $user,
            'Property title' => $title,
            'Property price' => $price,
            'Property location' => $location,
            'Property type' => $type,
            'Bedroom' => $bedroom,
            'Bathroom' => $bathroom,
            'Square meter' => $squareMeter,
            'Year Built' => $year,
            'Image' => $image,
            'Url' => $url
        ];
        $insertProp = $trippProperty->insertOne($property);

        $success[] = "Successfully completed";
    }
    // Send JSON response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'error' => $error
    ]);



    

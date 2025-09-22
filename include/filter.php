<?php

    //filter search form page
    session_start();

    require '../configs.php';

    $connectProp = file_get_contents('php://input');
    $data = json_decode($connectProp, true);
    $error = [];
    $success = [];

    $location = $data['search'] ?? null;
    $maxPrice = $data['maxPrice'] ?? null;
    $rooms = $data['rooms'] ?? null;

    if(empty($location) || empty($maxPrice) || empty($rooms)){
       $error[] = "Enter Inputs";
    }else{
        $find =  $trippProperty-> find(
            [
              'Property location' =>  [
                    '$regex' => $location,
                    '$options' => 'i'  //for case insensitive
                ],
              'price' =>(int) $maxPrice,
              'Bedroom' => (int) $rooms
            ]
           
        );
        $success[] = "Successful";
        $result = iterator_to_array($find);


        print_r($result);
        header('Content-Type: application/json');
        echo json_encode($result);
        
    }

    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'error' => $error
    ]);

<?php

    // search form  page
    session_start();

    require '../configs.php';

    $connectProp = file_get_contents('php://input');
    $data = json_decode($connectProp, true);
    $error = [];
    $success = [];

    $search = $data['search'] ?? null;

    if(empty($search)){
       $error[] = "Enter Input";
    }else{
        $find =  $trippProperty-> find(
            ['Property location' => [
                '$regex' => $search,
                '$options' => 'i'  //for case insensitive
            ]]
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

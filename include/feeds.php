<?php
    session_start();
    require '../configs.php';

    $feed = file_get_contents('php://input');
    $data = json_decode($feed, true);
    $response = [];


    if(isset($data['action'])){
        if ($data['action'] === "all") {
            $feedPage = $trippProperty->aggregate([
                ['$match' => ['Property type' => 'all']],   
                ['$sample' => ['size' => 40]]      
            ]);
            foreach ($feedPage as $doc) {
                $response[] = $doc;
            }
        }elseif ($data['action'] === "buy") {
            $feedPage = $trippProperty->aggregate([
                ['$match' => ['Property type' => 'buy']],   
                ['$sample' => ['size' => 40]]  
            ]);
            foreach ($feedPage as $doc) {
                $response[] = $doc;
            }
        }elseif ($data['action'] === "rent") {
            $feedPage = $trippProperty->aggregate([
                ['$match' => ['Property type' => 'rent']],   
                ['$sample' => ['size' => 40]]  
            ]);
            foreach ($feedPage as $doc) {
                $response[] = $doc;
            }
        }elseif ($data['action'] === "invest") {
            $feedPage = $trippProperty->aggregate([
                ['$match' => ['Property type' => 'invest']],   
                ['$sample' => ['size' => 40]]  
            ]);
            foreach ($feedPage as $doc) {
                $response[] = $doc;
            }
        }else{
            echo "Invalid";
        }
    }
    header('Content-Type: application/json');
    echo json_encode($response);
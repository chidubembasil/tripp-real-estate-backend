<?php
    require "vendor/autoload.php";

    $client = new MongoDB\Client();
    $tripp= $client->tripp;
    $trippUser = $tripp->users;
    $trippProperty = $tripp->properties;
    $trippSearch = $tripp->search;
    $trippFilter = $tripp->filter;
    $trippTransaction = $tripp->transactions;
    $trippPay = $tripp->pay;
    


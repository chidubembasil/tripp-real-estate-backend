<?php
    session_start();
  
    require '../configs.php';


    $join = $trippProperty-> aggregate([
        [
          '$lookup' =>[
            'from' => 'users',
            'localField' => 'user_id',
            'foreignField' => '_id',
            'as' => 'user'
          ]
        ]
    ]);
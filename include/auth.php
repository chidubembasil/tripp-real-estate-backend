<?php
    session_start();

    require '../configs.php';
    $connect = file_get_contents('php://input');
    $data = json_decode($connect, true);
    $error = [];
    $success = [];

    if(empty($data['email']) || empty($data['password'])){
        $error[] = 'Complete form';
    }else{
        $emailFilter = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
        $emailValidate = filter_var($emailFilter, FILTER_VALIDATE_EMAIL);
        if(!$emailValidate){
            $error[] = 'Invalid email';
        }elseif(strlen($data['password']) < 6){
            $error[] = 'Password is short(atleast 6). ';
        }
        else{
            
            $findUser = $trippUser->findOne([
                'email'=> $emailValidate
            ]);

            switch ($findUser) {
                case NULL:
                    $password = password_hash($data['password'], PASSWORD_DEFAULT);
                    $insert = $trippUser->insertOne(
                    ['email'=>$emailValidate, 'password'=> $password]
                    );
                    $userId = $insert->getInsertedId(); // MongoDB ObjectId
                    $_SESSION['user_id'] = (string)$userId;   // store in session as string
                    $_SESSION['email'] = $emailValidate;
                    $success[] = "Account created successfully!";
                    break;
                
                default:
                if(password_verify($data['password'], $findUser['password'])){
                    $success[] = ' Welcome back';
                    
                }else{
                    $error[] = 'Incorrect password';
                }
                break;
            
            }
        }
    }
    // Send JSON response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'error' => $error
    ]);


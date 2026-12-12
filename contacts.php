<?php

require_once "database.php";


if($_SERVER["REQUEST_METHOD"]=="POST"){

   $name=trim($_POST["name"]??"");
   $email=trim($_POST["email"]??"");
   $subject=trim($_POST["subject"]??"");
   $message=trim($_POST["message"]??"");

   if(
    $name===""||
    !filter_var($email, FILTER_VALIDATE_EMAIL)||
    $subject===""||
    $message===""
   ){
    http_response_code(400);
    echo "Please fill in all fields correctly.";
   }
   else{
    $sql = "INSERT INTO contacts
            (name, email, subject, message)
            VALUES
            (:name, :email, :subject, :message)";



     try {
        $stmt=$pdo->prepare($sql);
    $stmt->execute([
        ":name" => $name,
        ":email" => $email,
        ":subject" => $subject,
        ":message" => $message
    ]);
       echo"Message sent successfully!";
     }catch(PDOException $e){
//internal erver error
    error_log($e->getMessage());
    http_response_code(500);
    echo "sent message failed. Please try again.";
    exit;
}

   }
}else {
    http_response_code(405);
    echo "Method not allowed.";}
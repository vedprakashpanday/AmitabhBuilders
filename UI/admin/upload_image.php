<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once "connectdb.php";

// Check if user is logged in and has admin status
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php'); // Redirect to admin login
    exit();
}



if(isset($_FILES['file'])){

    $file = $_FILES['file'];

    $allowedTypes = ['image/jpeg','image/png','image/jpg','image/gif'];

    if(in_array($file['type'], $allowedTypes)){

        $uploadDir = "member_document/";
        
        if(!is_dir($uploadDir)){
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time().'_'.basename($file['name']);
        $filePath = $uploadDir.$fileName;

        if(move_uploaded_file($file['tmp_name'], $filePath)){
            echo $filePath; // return image path
        }
    }
}
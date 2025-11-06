<?php
//Public db for load manager
//echo "db included";
$servername = "localhost";
$username   = "dev_hosting";
$password   = "{OvGQl3P3iA7EbPg";
$dbname     = "dev_hosting";

// Create connection
try {
  $db_conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
  // set the PDO error mode to exception
  $db_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  //echo "Connected successfully";
} catch (PDOException $e) {
  echo "Connection failed: " . $e->getMessage();
}
// Check connection

if (!$db_conn) {
  die("Connection failed: " . mysqli_connect_error());
}
?>
<!-- <?php
foreach($_SERVER as $key => $value) {
echo"{$key} => {$value} <br>";
}
?> -->

<?php

$password = "user123";
$hash=password_hash($password, PASSWORD_DEFAULT);
// $hash=$password;
echo $hash."<br>";
$dehash= password_verify("user123",$hash);
echo $dehash;
?>
<?php
$hash = '$2y$10$IIALTiBA//d.eHvbw4q0H.TdESDXuvjh.rWcdQZPSOcccU6raXRGW';
$password = 'ChangeMe123!';
if (password_verify($password, $hash)) {
    echo "Hash is correct.";
} else {
    echo "Hash is INCORRECT.";
}

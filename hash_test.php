<?php
$hash = '$2y$10$DebigZP2keqA7vrn.OtHke5xpM836B28RYlVqbAqXUPPZ5cuwBOP2';
$words = ['admin', 'password', '123456', '12345678', 'admin123', 'administrator', 'root'];

foreach($words as $w) {
    if (password_verify($w, $hash)) {
        echo "Password is: $w\n";
        exit;
    }
}
echo "Not found in common list\n";

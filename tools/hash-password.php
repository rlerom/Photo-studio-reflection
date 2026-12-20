<?php
// php Tools/hash-password.php 'ДлинныйПароль1234567'
if ($argc < 2) {
    fwrite(STDERR, "Usage: php Tools/hash-password.php <password>\n");
    exit(1);
}
echo password_hash($argv[1], PASSWORD_DEFAULT), "\n";
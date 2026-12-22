<?php /* Author: Ilyes Ouarem */


if(!isset($_SESSION))

{
    session_start();
}
$conn = mysqli_connect($servername='localhost:3307', 'root', $password='',$db='pharmaa');

if (!function_exists('h')) {
    // Escape a value before printing it in HTML.
    function h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // Check a password against the stored value. Stored values are password_hash()
    // hashes; plain-text values from the old sample data are still accepted, and
    // $needsRehash tells the caller to replace them with a hash.
    function check_password($password, $stored, &$needsRehash = false)
    {
        $needsRehash = false;
        if (password_get_info($stored)['algo']) {
            $needsRehash = password_needs_rehash($stored, PASSWORD_DEFAULT);
            return password_verify($password, $stored);
        }
        if (hash_equals((string) $stored, (string) $password)) {
            $needsRehash = true;
            return true;
        }
        return false;
    }
}


?>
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

    // Save an uploaded product image in assets/images and return its new file
    // name, or null when there is no file or it is not a real image.
    // Only jpg, png, gif and webp are kept, under a new name the uploader cannot choose.
    function save_uploaded_image($file)
    {
        if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return null;
        }
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset($types[$info[2]])) {
            return null;
        }
        $base = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', pathinfo($file['name'], PATHINFO_FILENAME)));
        $name = trim($base, '-') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$info[2]];
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/images/' . $name)) {
            return null;
        }
        return $name;
    }
}


?>
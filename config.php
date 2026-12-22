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

    // Protection against cross-site request forgery (CSRF): every form that
    // changes data sends a secret token kept in the session, and the page
    // checks it before doing anything. Another website cannot know the token.
    function csrf_token()
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    // The hidden field to put inside every POST form
    function csrf_field()
    {
        return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    }

    // Stop the request when its token is missing or wrong
    function csrf_check()
    {
        $sent = isset($_POST['csrf']) ? (string) $_POST['csrf'] : '';
        if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
            http_response_code(400);
            exit('Requête invalide : rechargez la page et réessayez.');
        }
    }

    // Return the logged-in pharmacist's row. A visitor who is not logged in, or
    // whose account the admin has since deactivated, is sent to the login page.
    // For pages in the pharmacist/ folder.
    function current_pharmacist($conn)
    {
        $row = null;
        if (!empty($_SESSION['id'])) {
            $id = (int) $_SESSION['id'];
            $stmt = mysqli_prepare($conn, "SELECT * FROM `pharmacien` WHERE id = ? AND pharmacie_activé = '1' AND état = 'validé'");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        }
        if (!$row) {
            unset($_SESSION['id'], $_SESSION['login']);
            header('Location: login.php');
            exit;
        }
        return $row;
    }

    // Check the fields of the product form. Returns an error message to show,
    // or null when everything is valid. Limits match the `produit` table.
    function product_form_error($conn, $nom, $id_cat, $desc, $prix, $type)
    {
        $length = function ($text) {
            return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : (int) preg_match_all('/./us', $text);
        };
        if (trim($nom) === '' || $length($nom) > 50) {
            return 'Le nom du produit est obligatoire (50 caractères maximum)';
        }
        if (trim($desc) === '' || $length($desc) > 1000) {
            return 'La description est obligatoire (1000 caractères maximum)';
        }
        if (!is_numeric($prix) || $prix < 0) {
            return 'Le prix doit être un nombre positif';
        }
        if (!in_array($type, ['Médicament', 'Biopharma'], true)) {
            return 'Veuillez choisir un type';
        }
        $stmt = mysqli_prepare($conn, "SELECT id_cat FROM categorie WHERE id_cat = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_cat);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) === 0) {
            return 'Veuillez choisir une catégorie';
        }
        return null;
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
        // Keep the name well under the 100 characters of the `img` column
        $base = trim(substr(trim($base, '-'), 0, 50), '-');
        $name = ($base === '' ? 'produit' : $base) . '-' . bin2hex(random_bytes(4)) . '.' . $types[$info[2]];
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/images/' . $name)) {
            return null;
        }
        return $name;
    }
}


?>
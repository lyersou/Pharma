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

    // A <script> that shows a message in a browser alert. The message is
    // JSON-encoded, so apostrophes or quotes in it cannot break the script.
    function js_alert($message)
    {
        return '<script> alert(' . json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . '); </script>';
    }

    // True when the text is valid UTF-8 that the database can store. The tables
    // use utf8mb3, which has no room for 4-byte characters such as emoji.
    function storable_text($text)
    {
        return preg_match('/^[\x{0}-\x{FFFF}]*$/u', (string) $text) === 1;
    }

    // Check the fields of the pharmacist sign-up and profile forms. $f holds
    // username, nom, prenom, adresse, email, num_tel, nomph, long, lati (long and
    // lati already use a dot as decimal separator). $id is the pharmacist being
    // edited, or 0 for a new sign-up. Returns an error message, or null.
    function pharmacist_form_error($conn, $f, $id = 0)
    {
        $labels = [
            'username' => ["Le nom d'utilisateur", 255], 'nom' => ['Le nom', 255],
            'prenom' => ['Le prénom', 255], 'adresse' => ["L'adresse", 255],
            'email' => ["L'email", 255], 'num_tel' => ['Le numéro de téléphone', 20],
            'nomph' => ['Le nom de la pharmacie', 100], 'long' => ['La longitude', 100],
            'lati' => ['La latitude', 100],
        ];
        foreach ($labels as $key => $label) {
            $value = isset($f[$key]) ? trim((string) $f[$key]) : '';
            if ($value === '') {
                return $label[0] . ' est obligatoire';
            }
            if (!storable_text($value)) {
                return $label[0] . ' contient des caractères non acceptés (emoji…)';
            }
            $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : (int) preg_match_all('/./us', $value);
            if ($length > $label[1]) {
                return $label[0] . ' est trop long (' . $label[1] . ' caractères maximum)';
            }
        }
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
            return "L'email n'est pas valide";
        }
        if (!is_numeric($f['lati']) || $f['lati'] < -90 || $f['lati'] > 90) {
            return 'La latitude doit être un nombre entre -90 et 90 (exemple : 36.0786)';
        }
        if (!is_numeric($f['long']) || $f['long'] < -180 || $f['long'] > 180) {
            return 'La longitude doit être un nombre entre -180 et 180 (exemple : 4.7731)';
        }

        // Username and email must not belong to another pharmacist
        foreach (['username' => "Ce nom d'utilisateur est déjà pris", 'email' => 'Cet email est déjà utilisé'] as $column => $message) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM `pharmacien` WHERE `$column` = ? AND id != ?");
            mysqli_stmt_bind_param($stmt, "si", $f[$column], $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) > 0) {
                return $message;
            }
        }
        return null;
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
        if (!storable_text($nom) || !storable_text($desc)) {
            return 'Le nom et la description ne peuvent pas contenir d\'emoji';
        }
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
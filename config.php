<?php /* Author: Ilyes Ouarem */


if(!isset($_SESSION))

{
    // Session cookie: not readable by scripts (HttpOnly), not sent by other
    // websites' forms (SameSite), and only over HTTPS when the site uses it
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
// No other website may show these pages in a frame, which could trick a
// logged-in admin into clicking a hidden button (clickjacking)
header('X-Frame-Options: DENY');
header("Content-Security-Policy: frame-ancestors 'none'");
// The browser must not guess a different file type than the one sent
header('X-Content-Type-Options: nosniff');
// Do not send the full page address to other websites (maps, fonts)
header('Referrer-Policy: strict-origin-when-cross-origin');
// The site never uses the camera, microphone or location: refuse them
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
// Do not tell visitors which PHP version runs the site
header_remove('X-Powered-By');
// Make mysqli throw exceptions on every PHP version (default only from 8.1),
// so connection errors are not printed and the existing catch blocks run
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
// Database settings. The values after ?: are the WampServer defaults; an
// environment variable with the same name replaces each one.
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = (int) (getenv('DB_PORT') ?: 3307);
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'pharmaa';
try {
    $conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
} catch (mysqli_sql_exception $e) {
    $conn = false; // PHP 8.1+ throws instead of returning false
}
if (!$conn) {
    // A readable message instead of a PHP error that shows file paths
    http_response_code(503);
    exit('Connexion à la base de données impossible. Vérifiez que MySQL est démarré et les paramètres de config.php.');
}
// Exchange text with MySQL in UTF-8, so accents (é, è…) are stored and read correctly
mysqli_set_charset($conn, 'utf8mb4');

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
        // Plain-text value: do the same work as a hash check first, so the
        // response time does not reveal which accounts still use plain text
        password_hash((string) $password, PASSWORD_DEFAULT);
        if (hash_equals((string) $stored, (string) $password)) {
            $needsRehash = true;
            return true;
        }
        return false;
    }

    // A text value from the request: '' when it is missing or not a string
    // (a crafted request can send an array, as in name[]=x)
    function post_string($name)
    {
        // NUL bytes are never real text, and password_hash() throws on them
        // in recent PHP versions: drop them from every submitted value
        return (isset($_POST[$name]) && is_string($_POST[$name])) ? str_replace("\0", '', $_POST[$name]) : '';
    }

    function get_string($name)
    {
        return (isset($_GET[$name]) && is_string($_GET[$name])) ? str_replace("\0", '', $_GET[$name]) : '';
    }

    // A short fingerprint of the stored password hash, kept in the session at
    // login. When the password changes, the fingerprint no longer matches and
    // every other open session of that account is logged out.
    function password_fingerprint($hash)
    {
        return substr(hash('sha256', (string) $hash), 0, 32);
    }

    // Run a query on the login_attempts table. Returns the executed statement,
    // or null when it fails (for example on a database that was not upgraded
    // yet and has no login_attempts table): login limiting is then skipped,
    // logging in still works.
    function login_attempts_query($conn, $sql, $types, ...$params)
    {
        try {
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                return null;
            }
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            return mysqli_stmt_execute($stmt) ? $stmt : null;
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }

    // Attempts are counted per key over 15 minutes. Each check passes its keys
    // with their limit; when one key goes over its limit, further attempts are
    // refused until the 15 minutes are over (see attempts_start()).

    // Count one failed attempt for every key (the count restarts after 15 minutes)
    function attempts_record_failure($conn, $limits)
    {
        $now = time();
        $window = $now - 900;
        foreach ($limits as $key => $limit) {
            login_attempts_query($conn,
                "INSERT INTO login_attempts (attempt_key, attempts, first_attempt) VALUES (?, 1, ?)
                 ON DUPLICATE KEY UPDATE
                   attempts = IF(first_attempt <= ?, 1, attempts + 1),
                   first_attempt = IF(first_attempt <= ?, ?, first_attempt)",
                "siiii", $key, $now, $window, $window, $now);
        }
    }

    function attempts_clear($conn, $key)
    {
        login_attempts_query($conn, "DELETE FROM login_attempts WHERE attempt_key = ?", "s", $key);
    }
    // Count this attempt first, then check the limits. Counting before the
    // (slow) password check means requests sent all at once cannot all pass:
    // each one sees itself and the ones before it. Returns true when blocked.
    function attempts_start($conn, $limits)
    {
        // Forget attempts older than 15 minutes, so the table does not grow
        // forever (for example with one new username per request)
        login_attempts_query($conn, "DELETE FROM login_attempts WHERE first_attempt <= ?", "i", time() - 900);
        // Already over a limit: refuse without counting, so a blocked client
        // cannot keep adding rows or raising the other counters
        foreach ($limits as $key => $limit) {
            if (attempts_count($conn, $key) >= $limit) {
                return true;
            }
        }
        attempts_record_failure($conn, $limits);
        foreach ($limits as $key => $limit) {
            if (attempts_count($conn, $key) > $limit) {
                return true;
            }
        }
        return false;
    }
    // Attempts counted for one key in the last 15 minutes
    function attempts_count($conn, $key)
    {
        $stmt = login_attempts_query($conn, "SELECT attempts FROM login_attempts WHERE attempt_key = ? AND first_attempt > ?", "si", $key, time() - 900);
        $attempt = $stmt ? mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) : null;
        return $attempt ? (int) $attempt['attempts'] : 0;
    }
    // A successful attempt does not count: forget the failures of the first
    // (per-account) key and take back the attempt counted on the others.
    function attempts_success($conn, $limits)
    {
        $first = true;
        foreach ($limits as $key => $limit) {
            if ($first) {
                attempts_clear($conn, $key);
                $first = false;
            } else {
                login_attempts_query($conn, "UPDATE login_attempts SET attempts = GREATEST(attempts - 1, 0) WHERE attempt_key = ?", "s", $key);
            }
        }
    }

    function client_ip()
    {
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    }

    // Login limits: 5 failures for one username from one address, 30 for one
    // address whatever the username. The username is trimmed (the database
    // ignores trailing spaces) but keeps its case: the database tells 'Ali' and
    // 'ali' apart, so they are separate accounts with separate counters.
    function login_limits($type, $username)
    {
        $ip = client_ip();
        return [
            hash('sha256', 'user|' . $type . '|' . trim($username) . '|' . $ip) => 5,
            hash('sha256', 'ip|' . $ip) => 30,
        ];
    }

    // Log in an admin ($type 'admin') or a validated, active pharmacist ($type
    // 'pharmacien'). Returns the account's row, or null for any failure, so
    // the page shows one message whether the username exists or not.
    // Sets $blocked when there were too many failed attempts.
    function try_login($conn, $type, $username, $password, &$blocked = false)
    {
        $username = trim($username);
        $limits = login_limits($type, $username);
        $blocked = attempts_start($conn, $limits);
        if ($blocked) {
            return null;
        }

        // No account name can contain emoji: treat one as an unknown user
        // instead of sending it to MySQL, which would fail with a collation error
        $row = null;
        if (storable_text($username)) {
            if ($type === 'admin') {
                $stmt = mysqli_prepare($conn, "SELECT * FROM `admin` WHERE username = ?");
            } else {
                $stmt = mysqli_prepare($conn, "SELECT * FROM `pharmacien` WHERE username = ? AND pharmacie_activé = '1' AND état = 'validé'");
            }
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        }

        // There is deliberately no limit per account across all addresses: such
        // a limit also refuses the real owner, so anyone could lock them out.
        if (!$row) {
            // Same work as a real check, so the response time does not reveal
            // whether the username exists
            password_hash($password, PASSWORD_DEFAULT);
        } elseif (check_password($password, $row['password'], $needsRehash)) {
            if ($needsRehash) {
                $row['password'] = password_hash($password, PASSWORD_DEFAULT);
                if ($type === 'admin') {
                    $up = mysqli_prepare($conn, "UPDATE `admin` SET password = ? WHERE id_admin = ?");
                    mysqli_stmt_bind_param($up, "si", $row['password'], $row['id_admin']);
                } else {
                    $up = mysqli_prepare($conn, "UPDATE `pharmacien` SET password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($up, "si", $row['password'], $row['id']);
                }
                mysqli_stmt_execute($up);
            }
            // Success: forget this username's failed attempts
            attempts_success($conn, $limits);
            return $row;
        }

        // Failure: already counted by attempts_start()
        return null;
    }

    // Check the current password typed in a profile or admin form, with the
    // same limit as the login (5 failures per account and address, 30 per
    // address), so an open session cannot be used to guess it.
    // Sets $blocked when there were too many failed attempts.
    function check_current_password($conn, $type, $id, $password, $stored, &$blocked = false)
    {
        $ip = client_ip();
        $limits = [
            hash('sha256', 'current|' . $type . '|' . (int) $id . '|' . $ip) => 5,
            hash('sha256', 'ip|' . $ip) => 30,
        ];
        $blocked = attempts_start($conn, $limits);
        if ($blocked) {
            return false;
        }
        if (check_password($password, $stored)) {
            attempts_success($conn, $limits);
            return true;
        }
        // Failure: already counted by attempts_start()
        return false;
    }

    // Return the logged-in admin's row. A visitor who is not logged in, or
    // whose password changed since they logged in, is sent to the login page.
    // For pages in the admin/ folder.
    function current_admin($conn)
    {
        $row = null;
        if (!empty($_SESSION['id_admin'])) {
            $id = (int) $_SESSION['id_admin'];
            $stmt = mysqli_prepare($conn, "SELECT * FROM `admin` WHERE id_admin = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        }
        if (!$row || empty($_SESSION['pw_admin']) || !hash_equals(password_fingerprint($row['password']), $_SESSION['pw_admin'])) {
            unset($_SESSION['id_admin'], $_SESSION['pw_admin']);
            header('Location: login.php');
            exit;
        }
        return $row;
    }

    // Active products whose name contains $term, without case. % and _ in the
    // term are searched as plain characters, not as LIKE wildcards.
    function search_products($conn, $term)
    {
        // The column cannot hold emoji, so such a term matches nothing; sending
        // it to MySQL would fail with a collation error
        if (!storable_text($term)) {
            return mysqli_query($conn, "SELECT * FROM produit WHERE 0");
        }
        $lower = function_exists('mb_strtolower') ? mb_strtolower($term, 'UTF-8') : strtolower($term);
        $pattern = '%' . addcslashes($lower, '\\%_') . '%';
        $stmt = mysqli_prepare($conn, "SELECT * FROM produit WHERE produit_activé='1' AND LOWER(nom_prod) LIKE ?");
        mysqli_stmt_bind_param($stmt, "s", $pattern);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }

    // A <script> that shows a message in a browser alert. The message is
    // JSON-encoded, so apostrophes or quotes in it cannot break the script.
    function js_alert($message)
    {
        return '<script> alert(' . json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . '); </script>';
    }

    // One-time messages for the admin pages: a page sets one before redirecting
    // and the next page shows it once. They are kept in the session, not in the
    // URL, so nobody can make the admin pages show text of their own with a link.
    // $type is a Bootstrap alert colour: success, warning, danger...
    function flash($message, $type = 'danger')
    {
        $_SESSION['flash'][] = [$type, $message];
    }
    function flash_html()
    {
        $html = '';
        foreach (isset($_SESSION['flash']) ? $_SESSION['flash'] : [] as $item) {
            list($type, $message) = $item;
            $html .= '<div class="alert alert-' . h($type) . ' alert-dismissible fade show" role="alert">' . h($message)
                . '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>';
        }
        unset($_SESSION['flash']);
        return $html;
    }

    // Rules for a new password. Returns an error message, or null when the
    // password is accepted. A long password that is not a common one or the
    // username cannot be found by slow guessing from many addresses, which the
    // per-address login limits alone do not stop. Existing passwords are not
    // affected: this only runs when a password is chosen.
    function password_rule_error($password, $username)
    {
        $length = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : (int) preg_match_all('/./us', $password);
        if ($length < 12) {
            return 'Le mot de passe doit contenir au moins 12 caractères';
        }
        // password_hash() only uses the first 72 bytes: anything after them
        // would be ignored, so a longer password is refused
        if (strlen($password) > 72) {
            return 'Le mot de passe est trop long (72 caractères maximum, moins avec des accents)';
        }
        $lower = strtolower($password);
        $name = strtolower(trim($username));
        if ($name !== '' && strpos($lower, $name) !== false) {
            return "Le mot de passe ne doit pas contenir le nom d'utilisateur";
        }
        if (count(array_unique(str_split($password))) < 5) {
            return 'Le mot de passe est trop simple (trop de caractères répétés)';
        }
        $common = ['123456789012', '12345678910', 'azertyuiop', 'qwertyuiop', 'motdepasse', 'password',
            'pharmacie', 'pharmacien', 'pharmafinder', 'admin', 'algerie', 'bonjour', 'soleil', 'azerty', 'qwerty'];
        foreach ($common as $word) {
            // A common word with only digits and symbols around it is still easy to guess
            if (strpos($lower, $word) !== false && preg_match('/[a-z]/', str_replace($word, '', $lower)) === 0) {
                return 'Ce mot de passe est trop courant, choisissez-en un autre';
            }
        }
        return null;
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
        // (emails are compared without case: A@x.com is the same as a@x.com)
        $checks = [
            'username' => ["`username` = ?", "Ce nom d'utilisateur est déjà pris"],
            'email' => ["LOWER(`email`) = LOWER(?)", 'Cet email est déjà utilisé'],
        ];
        foreach ($checks as $column => list($condition, $message)) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM `pharmacien` WHERE $condition AND id != ?");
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
        $sent = post_string('csrf');
        if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
            http_response_code(400);
            exit('Requête invalide : rechargez la page et réessayez.');
        }
    }

    // Return the logged-in pharmacist's row. A visitor who is not logged in, or
    // whose account the admin has since deactivated, or whose password changed
    // since they logged in, is sent to the login page.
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
        if (!$row || empty($_SESSION['pw_pharmacien']) || !hash_equals(password_fingerprint($row['password']), $_SESSION['pw_pharmacien'])) {
            unset($_SESSION['id'], $_SESSION['pw_pharmacien']);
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

    // The message to show when save_uploaded_image() returned null: a file
    // that is too large or arrived incomplete is not the same as a bad format.
    function image_upload_error($file)
    {
        $error = isset($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return "Image trop lourde (" . ini_get('upload_max_filesize') . " maximum).";
        }
        if ($error === UPLOAD_ERR_PARTIAL) {
            return "L'envoi de l'image a été interrompu, veuillez réessayer.";
        }
        return 'Image invalide (jpg, png, gif ou webp)';
    }

    // True when a form was sent but PHP dropped all of it because the request
    // was larger than post_max_size ($_POST and $_FILES are then empty).
    function post_too_large()
    {
        return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'
            && empty($_POST) && empty($_FILES)
            && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0;
    }
}


?>
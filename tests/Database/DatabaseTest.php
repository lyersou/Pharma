<?php

use PHPUnit\Framework\TestCase;

// Functions of config.php that read the database. They need the sample data of
// database/pharmaa.sql (a fresh import: some tests log in, which replaces the
// plain-text demo passwords with hashes, and add login attempts).
final class DatabaseTest extends TestCase
{
    private mysqli $conn;

    protected function setUp(): void
    {
        $this->conn = $GLOBALS['conn'];
        // Each test gets its own address, so login limits never leak between tests
        $_SERVER['REMOTE_ADDR'] = '198.51.100.' . random_int(2, 254) . '.' . bin2hex(random_bytes(3));
    }

    private function names(mysqli_result $result): array
    {
        return array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'nom_prod');
    }

    private function validPharmacist(array $changes = []): array
    {
        return array_merge([
            'username' => 'new_pharmacist_' . bin2hex(random_bytes(3)),
            'nom' => 'Test', 'prenom' => 'Pharmacien', 'adresse' => '1 rue de test',
            'email' => 'new_' . bin2hex(random_bytes(3)) . '@example.com', 'num_tel' => '0000000099',
            'nomph' => 'Pharmacie Test', 'long' => '4.77', 'lati' => '36.07',
        ], $changes);
    }

    // --- search_products ---------------------------------------------------

    public function testSearchIgnoresCase(): void
    {
        $this->assertContains('PARACETAMOL 1000 mg', $this->names(search_products($this->conn, 'para')));
        $this->assertContains('PARACETAMOL 1000 mg', $this->names(search_products($this->conn, 'PaRa')));
    }

    public function testSearchHidesDeactivatedProducts(): void
    {
        // DOLIPRANE is deactivated (produit_activé = 0) in the sample data
        $this->assertSame([], $this->names(search_products($this->conn, 'doliprane')));
    }

    public function testSearchTreatsPercentAsAPlainCharacter(): void
    {
        $names = $this->names(search_products($this->conn, '%'));
        $this->assertContains('ARTHRODONT 1%', $names);
        foreach ($names as $name) {
            $this->assertStringContainsString('%', $name, '% must not act as "anything"');
        }
    }

    public function testSearchWithEmojiFindsNothingInsteadOfCrashing(): void
    {
        $this->assertSame([], $this->names(search_products($this->conn, 'doliprane 😀')));
    }

    public function testSearchWithNoMatch(): void
    {
        $this->assertSame([], $this->names(search_products($this->conn, 'zzz-no-such-product')));
    }

    // --- pharmacist_form_error ---------------------------------------------

    public function testValidPharmacistFormIsAccepted(): void
    {
        $this->assertNull(pharmacist_form_error($this->conn, $this->validPharmacist()));
    }

    public function testUsernameAlreadyTaken(): void
    {
        $error = pharmacist_form_error($this->conn, $this->validPharmacist(['username' => 'pharmacist01']));
        $this->assertStringContainsString('déjà pris', $error);
    }

    public function testEmailAlreadyUsedWhateverTheCase(): void
    {
        $error = pharmacist_form_error($this->conn, $this->validPharmacist(['email' => 'PHARMACIST01@EXAMPLE.COM']));
        $this->assertStringContainsString('déjà utilisé', $error);
    }

    public function testAPharmacistCanKeepTheirOwnUsernameAndEmail(): void
    {
        $self = $this->validPharmacist(['username' => 'pharmacist01', 'email' => 'pharmacist01@example.com']);
        $this->assertNull(pharmacist_form_error($this->conn, $self, 1));
    }

    public function testInvalidPharmacistFields(): void
    {
        $this->assertStringContainsString('obligatoire', pharmacist_form_error($this->conn, $this->validPharmacist(['nom' => '  '])));
        $this->assertStringContainsString("n'est pas valide", pharmacist_form_error($this->conn, $this->validPharmacist(['email' => 'foo'])));
        $this->assertStringContainsString('latitude', pharmacist_form_error($this->conn, $this->validPharmacist(['lati' => '95'])));
        $this->assertStringContainsString('longitude', pharmacist_form_error($this->conn, $this->validPharmacist(['long' => 'abc'])));
        $this->assertStringContainsString('emoji', pharmacist_form_error($this->conn, $this->validPharmacist(['nomph' => 'Pharmacie 😀'])));
        $this->assertStringContainsString('trop long', pharmacist_form_error($this->conn, $this->validPharmacist(['num_tel' => str_repeat('0', 21)])));
    }

    // --- product_form_error ------------------------------------------------

    public function testProductForm(): void
    {
        $this->assertNull(product_form_error($this->conn, 'Nouveau produit', 1, 'Une description', '120.50', 'Médicament'));
        $this->assertStringContainsString('catégorie', product_form_error($this->conn, 'Produit', 999999, 'Desc', '10', 'Médicament'));
        $this->assertStringContainsString('prix', product_form_error($this->conn, 'Produit', 1, 'Desc', '-1', 'Médicament'));
        $this->assertStringContainsString('prix', product_form_error($this->conn, 'Produit', 1, 'Desc', 'abc', 'Médicament'));
        $this->assertStringContainsString('type', product_form_error($this->conn, 'Produit', 1, 'Desc', '10', 'Autre'));
        $this->assertStringContainsString('emoji', product_form_error($this->conn, 'Produit 😀', 1, 'Desc', '10', 'Médicament'));
        $this->assertStringContainsString('50 caractères', product_form_error($this->conn, str_repeat('x', 51), 1, 'Desc', '10', 'Médicament'));
    }

    // --- try_login ---------------------------------------------------------

    public function testAdminLogsInAndThePlainTextPasswordIsReplacedByAHash(): void
    {
        $row = try_login($this->conn, 'admin', 'pharma_admin', 'Admin#Demo2023', $blocked);
        $this->assertNotNull($row);
        $this->assertFalse($blocked);
        $this->assertSame('pharma_admin', $row['username']);

        $stored = mysqli_fetch_assoc(mysqli_query($this->conn, "SELECT password FROM admin WHERE username = 'pharma_admin'"))['password'];
        $this->assertNotNull(password_get_info($stored)['algo'], 'the password is stored as a hash after the first login');
        $this->assertNotNull(try_login($this->conn, 'admin', 'pharma_admin', 'Admin#Demo2023'), 'and the hash still works');
    }

    public function testWrongPasswordIsRefused(): void
    {
        $this->assertNull(try_login($this->conn, 'admin', 'pharma_admin', 'wrong-password', $blocked));
        $this->assertFalse($blocked);
    }

    public function testValidatedPharmacistLogsIn(): void
    {
        $row = try_login($this->conn, 'pharmacien', 'pharmacist01', 'Pharma#Demo2023');
        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row['id']);
    }

    public function testPendingAndDeactivatedPharmacistsCannotLogIn(): void
    {
        $this->assertNull(try_login($this->conn, 'pharmacien', 'pharmacist07', 'Pharma#Demo2023'), 'pending validation');
        $this->assertNull(try_login($this->conn, 'pharmacien', 'pharmacist02', 'Pharma#Demo2023'), 'deactivated');
    }

    public function testAPharmacistCannotLogInAsAdmin(): void
    {
        $this->assertNull(try_login($this->conn, 'admin', 'pharmacist01', 'Pharma#Demo2023'));
    }

    public function testEmojiUsernameIsAFailedLoginNotACrash(): void
    {
        $this->assertNull(try_login($this->conn, 'admin', '😀', 'whatever-password', $blocked));
        $this->assertFalse($blocked);
    }

    public function testSixthWrongPasswordForOneUsernameIsBlocked(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->assertNull(try_login($this->conn, 'admin', 'pharma_admin', 'wrong-' . $i, $blocked));
            $this->assertFalse($blocked, "attempt $i is still allowed");
        }
        $this->assertNull(try_login($this->conn, 'admin', 'pharma_admin', 'Admin#Demo2023', $blocked));
        $this->assertTrue($blocked, 'the 6th attempt is refused, even with the right password');

        // Another account from the same address is not blocked (30 per address)
        $this->assertNotNull(try_login($this->conn, 'pharmacien', 'pharmacist01', 'Pharma#Demo2023', $blocked));
        $this->assertFalse($blocked);
    }

    public function testASuccessfulLoginResetsTheUsernameCounter(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            try_login($this->conn, 'pharmacien', 'pharmacist03', 'wrong-' . $i);
        }
        $this->assertNotNull(try_login($this->conn, 'pharmacien', 'pharmacist03', 'Pharma#Demo2023'));
        for ($i = 1; $i <= 5; $i++) {
            try_login($this->conn, 'pharmacien', 'pharmacist03', 'wrong-again-' . $i, $blocked);
            $this->assertFalse($blocked, "attempt $i after the success is allowed again");
        }
    }

    public function testCurrentPasswordGuessesAreLimited(): void
    {
        $hash = password_hash('Rose-Tapis-Velo-42', PASSWORD_DEFAULT);
        for ($i = 1; $i <= 5; $i++) {
            $this->assertFalse(check_current_password($this->conn, 'pharmacien', 1, 'wrong-' . $i, $hash, $blocked));
            $this->assertFalse($blocked);
        }
        $this->assertFalse(check_current_password($this->conn, 'pharmacien', 1, 'Rose-Tapis-Velo-42', $hash, $blocked));
        $this->assertTrue($blocked);
    }
}

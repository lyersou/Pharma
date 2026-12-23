<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Helper functions of config.php that do not need the database
final class HelpersTest extends TestCase
{
    protected function tearDown(): void
    {
        $_POST = [];
        $_GET = [];
        $_FILES = [];
        unset($_SERVER['REQUEST_METHOD'], $_SERVER['CONTENT_LENGTH']);
    }

    public function testHEscapesHtmlAndQuotes(): void
    {
        $this->assertSame('&lt;a href=&quot;x&quot;&gt;&#039;', h('<a href="x">\''));
        $this->assertSame('12', h(12));
        $this->assertSame('', h(null));
    }

    public function testPostStringOnlyReturnsText(): void
    {
        $_POST = ['name' => 'Ali', 'list' => ['x'], 'nul' => "a\0b"];
        $this->assertSame('Ali', post_string('name'));
        $this->assertSame('', post_string('list'), 'an array (name[]=x) is not text');
        $this->assertSame('', post_string('missing'));
        $this->assertSame('ab', post_string('nul'), 'NUL bytes are dropped');
    }

    public function testGetStringOnlyReturnsText(): void
    {
        $_GET = ['term' => 'doli', 'arr' => ['x'], 'nul' => "do\0li"];
        $this->assertSame('doli', get_string('term'));
        $this->assertSame('', get_string('arr'));
        $this->assertSame('doli', get_string('nul'));
    }

    public function testStorableTextRejectsEmojiAndBrokenUtf8(): void
    {
        $this->assertTrue(storable_text('Pharmacie Belil é à ç'));
        $this->assertTrue(storable_text(''));
        $this->assertFalse(storable_text('doliprane 😀'));
        $this->assertFalse(storable_text("\xC3"), 'invalid UTF-8');
    }

    public function testJsAlertCannotBreakOutOfTheScript(): void
    {
        $html = js_alert("L'email </script><img src=x onerror=alert(1)>");
        $this->assertStringStartsWith('<script>', $html);
        $this->assertSame(1, substr_count($html, '</script>'), 'only the closing tag of the alert itself');
        $this->assertStringNotContainsString("'", substr($html, 8, -9), 'apostrophes are encoded');
    }

    public function testCheckPasswordWithHash(): void
    {
        $hash = password_hash('Rose-Tapis-Velo-42', PASSWORD_DEFAULT);
        $this->assertTrue(check_password('Rose-Tapis-Velo-42', $hash, $rehash));
        $this->assertFalse($rehash);
        $this->assertFalse(check_password('wrong', $hash));
    }

    public function testCheckPasswordWithOldPlainTextValue(): void
    {
        $this->assertTrue(check_password('Pharma#Demo2023', 'Pharma#Demo2023', $rehash));
        $this->assertTrue($rehash, 'a plain-text value must be replaced by a hash');
        $this->assertFalse(check_password('pharma#demo2023', 'Pharma#Demo2023'));
    }

    public function testPasswordFingerprintChangesWithThePassword(): void
    {
        $a = password_fingerprint(password_hash('one-long-password', PASSWORD_DEFAULT));
        $b = password_fingerprint(password_hash('another-long-password', PASSWORD_DEFAULT));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $a);
        $this->assertNotSame($a, $b);
    }

    public static function weakPasswords(): array
    {
        return [
            'too short' => ['Court#1', 'ali', '12 caractères'],
            'contains the username' => ['xx-pharmacist01-yy', 'pharmacist01', "nom d'utilisateur"],
            'contains the username, other case' => ['My-ALI-password!', 'ali', "nom d'utilisateur"],
            'repeated characters' => ['aaaaaaaaaaab', 'ali', 'répétés'],
            'common word and digits' => ['motdepasse2024!', 'ali', 'trop courant'],
            'site name and digits' => ['pharmacie123456', 'ali', 'trop courant'],
            'keyboard row' => ['Azertyuiop123', 'ali', 'trop courant'],
        ];
    }

    #[DataProvider('weakPasswords')]
    public function testWeakPasswordsAreRefused(string $password, string $username, string $message): void
    {
        $error = password_rule_error($password, $username);
        $this->assertNotNull($error);
        $this->assertStringContainsString($message, $error);
    }

    public function testStrongPasswordsAreAccepted(): void
    {
        $this->assertNull(password_rule_error('Rose-Tapis-Velo-42', 'pharmacist01'));
        $this->assertNull(password_rule_error('MyPasswordIsLong!', 'ali'), 'a common word inside other words is fine');
        $this->assertNull(password_rule_error('Pharma#Demo2023', 'pharmacist01'));
    }

    public function testImageUploadErrorNamesTheRealProblem(): void
    {
        $this->assertStringContainsString('trop lourde', image_upload_error(['error' => UPLOAD_ERR_INI_SIZE]));
        $this->assertStringContainsString('trop lourde', image_upload_error(['error' => UPLOAD_ERR_FORM_SIZE]));
        $this->assertStringContainsString('interrompu', image_upload_error(['error' => UPLOAD_ERR_PARTIAL]));
        $this->assertStringContainsString('Image invalide', image_upload_error(['error' => UPLOAD_ERR_OK]));
        $this->assertStringContainsString('Image invalide', image_upload_error([]));
    }

    public function testPostTooLargeDetectsADroppedForm(): void
    {
        $this->assertFalse(post_too_large(), 'not a POST request');

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['CONTENT_LENGTH'] = '10485760';
        $this->assertTrue(post_too_large(), 'POST with a body but empty $_POST and $_FILES');

        $_POST = ['name' => 'x'];
        $this->assertFalse(post_too_large(), 'the form arrived');
    }

    public function testCsrfTokenIsStableAndInTheHiddenField(): void
    {
        $token = csrf_token();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, csrf_token(), 'same token for the whole session');
        $this->assertStringContainsString('value="' . $token . '"', csrf_field());
        $this->assertStringContainsString('name="csrf"', csrf_field());
    }
}

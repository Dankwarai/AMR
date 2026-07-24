<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class BootstrapTest extends TestCase
{
    public function test_php_version_meets_requirement(): void
    {
        $this->assertTrue(
            version_compare(PHP_VERSION, '8.2.0', '>='),
            'PHP 8.2+ is required'
        );
    }

    public function test_composer_autoloader_exists(): void
    {
        $this->assertFileExists(__DIR__ . '/../../vendor/autoload.php');
    }

    public function test_key_packages_are_available(): void
    {
        $this->assertTrue(class_exists(\Dompdf\Dompdf::class));
        $this->assertTrue(class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class));
        $this->assertTrue(class_exists(\PHPMailer\PHPMailer\PHPMailer::class));
    }
}

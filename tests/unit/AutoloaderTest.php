<?php
/**
 * Autoloader tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\WebArchive\Interfaces\ServiceProviderInterface;
use CodeSoup\WebArchive\Options\Post_Type_Options;
use CodeSoup\WebArchive\Snapshot\Constants;
use CodeSoup\WebArchive\Snapshot\Entity;
use CodeSoup\WebArchive\Snapshot\Storage_Paths;
use PHPUnit\Framework\TestCase;

final class AutoloaderTest extends TestCase {

	public function test_resolves_known_classes(): void {
		$this->assertTrue(class_exists(Constants::class));
		$this->assertTrue(class_exists(Entity::class));
		$this->assertTrue(class_exists(Storage_Paths::class));
		$this->assertTrue(class_exists(Post_Type_Options::class));
		$this->assertTrue(interface_exists(ServiceProviderInterface::class));
	}

	public function test_ignores_foreign_namespaces(): void {
		$this->assertFalse(class_exists('CodeSoup\\WebArchive\\Missing\\Class_Foo'));
	}
}
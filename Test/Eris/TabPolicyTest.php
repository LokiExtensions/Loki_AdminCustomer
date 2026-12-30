<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomer\Model\TabPolicy;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Module\Manager;
use PHPUnit\Framework\TestCase;

class TabPolicyTest extends TestCase
{
    use TestTrait;

    public function testCustomerIdentityNeverOverridesDeniedCustomerPermission(): void
    {
        $modules = $this->createMock(Manager::class);
        $modules->method('isEnabled')->willReturn(true);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => $resource !== 'Magento_Customer::manage'
        );
        $policy = new TabPolicy($modules, $authorization);
        $this->forAll(Generators::int())->then(static function (int $id) use ($policy): void {
            self::assertSame([], $policy->getTabs($id));
            self::assertFalse($policy->isAllowed('wishlist', $id));
        });
    }

    public function testNonexistentCustomerIdsNeverExposeExistingCustomerSections(): void
    {
        $modules = $this->createMock(Manager::class);
        $modules->method('isEnabled')->willReturn(true);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn(true);
        $policy = new TabPolicy($modules, $authorization);
        $this->forAll(Generators::choose(-1000000, 0))->then(static function (int $id) use ($policy): void {
            self::assertSame(['account'], array_keys($policy->getTabs($id)));
        });
    }
}

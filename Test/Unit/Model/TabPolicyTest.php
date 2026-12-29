<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Unit\Model;

use Loki\AdminCustomer\Model\TabPolicy;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Module\Manager;
use PHPUnit\Framework\TestCase;

class TabPolicyTest extends TestCase
{
    public function testNewCustomersOnlyHaveAccountInformation(): void
    {
        $policy = $this->policy();
        self::assertSame(['account'], array_keys($policy->getTabs(0)));
    }

    public function testExistingCustomerHasAllAvailableTabs(): void
    {
        self::assertSame(
            ['view', 'account', 'addresses', 'orders', 'cart', 'newsletter', 'wishlist', 'reviews'],
            array_keys($this->policy()->getTabs(7))
        );
    }

    public function testDisabledModulesRemoveTheirTabs(): void
    {
        self::assertSame(
            ['view', 'account', 'addresses'],
            array_keys($this->policy(false)->getTabs(7))
        );
    }

    public function testDeniedCustomerPermissionHidesAllTabs(): void
    {
        self::assertSame([], $this->policy(true, [])->getTabs(7));
    }

    public function testManageOnlyRoleCannotReadSalesNewsletterOrReviews(): void
    {
        self::assertSame(
            ['view', 'account', 'addresses', 'wishlist'],
            array_keys($this->policy(true, ['Magento_Customer::manage'])->getTabs(7))
        );
    }

    public function testUnknownTabIsNeverAuthorized(): void
    {
        self::assertFalse($this->policy()->isAllowed('untrusted', 7));
    }

    public function testLoginRequiresItsOwnPermission(): void
    {
        self::assertFalse($this->policy(true, ['Magento_Customer::manage'])->canLogin());
        self::assertTrue($this->policy(true, ['Magento_Customer::manage', 'Magento_LoginAsCustomer::login'])->canLogin());
    }

    public function testLoginIsUnavailableWhenOptionalModulesAreDisabled(): void
    {
        self::assertFalse($this->policy(false)->canLogin());
    }

    private function policy(bool $enabled = true, ?array $resources = null): TabPolicy
    {
        $modules = $this->createMock(Manager::class);
        $modules->method('isEnabled')->willReturn($enabled);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => $resources === null || in_array($resource, $resources, true)
        );
        return new TabPolicy($modules, $authorization);
    }
}

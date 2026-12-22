<?php

namespace Drupal\Tests\varbase_auth\Unit;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\varbase_auth\Hook\VarbaseAuthHooks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Unit tests for the Varbase Auth object-oriented hooks.
 *
 * Functional and browser coverage lives in the varbase-e2e suite
 * (tests/features/drupal). These PHP tests only exercise unit-testable logic.
 */
#[CoversClass(VarbaseAuthHooks::class)]
#[Group('varbase_auth')]
class VarbaseAuthHooksTest extends UnitTestCase {

  /**
   * Builds the hook service with stubbed dependencies.
   *
   * @param string $route_name
   *   The route name the stubbed route match returns.
   *
   * @return \Drupal\varbase_auth\Hook\VarbaseAuthHooks
   *   The hook service under test.
   */
  protected function buildHooks(string $route_name): VarbaseAuthHooks {
    $route_match = $this->createStub(RouteMatchInterface::class);
    $route_match->method('getRouteName')->willReturn($route_name);
    $module_handler = $this->createStub(ModuleHandlerInterface::class);
    $module_handler->method('getModuleList')->willReturn([]);
    return new VarbaseAuthHooks($route_match, $module_handler);
  }

  /**
   * The first call seeds the template key with the given data.
   */
  public function testAddTemplateVariableSeedsTheTemplateKey(): void {
    $hooks = $this->buildHooks('user.login');
    $variables = [];
    $hooks->addTemplateVariable($variables, ['flag' => TRUE]);
    $this->assertSame(['flag' => TRUE], $variables['varbase']);
  }

  /**
   * Nothing is added on routes other than user.login / user.register.
   */
  public function testPreprocessPageIgnoresOtherRoutes(): void {
    $hooks = $this->buildHooks('entity.node.canonical');
    $variables = [];
    $hooks->preprocessPage($variables);
    $this->assertArrayNotHasKey('varbase', $variables);
  }

  /**
   * The login route adds the social-auth flag (FALSE with no modules).
   */
  public function testPreprocessPageAddsFlagOnLoginRoute(): void {
    $hooks = $this->buildHooks('user.login');
    $variables = [];
    $hooks->preprocessPage($variables);
    $this->assertArrayHasKey('varbase', $variables);
    $this->assertFalse($variables['varbase']['we_do_have_enabled_social_auth_modules']['value']);
  }

}

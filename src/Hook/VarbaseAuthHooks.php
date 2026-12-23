<?php

declare(strict_types=1);

namespace Drupal\varbase_auth\Hook;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Theme\ThemeManagerInterface;

/**
 * Hook implementations for Varbase Social Single Sign-On.
 */
class VarbaseAuthHooks {

  public function __construct(
    protected RouteMatchInterface $routeMatch,
    protected ModuleHandlerInterface $moduleHandler,
    protected ModuleExtensionList $moduleExtensionList,
    protected ThemeManagerInterface $themeManager,
  ) {}

  /**
   * Implements hook_preprocess_page().
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $route_name = (string) $this->routeMatch->getRouteName();
    if ($route_name !== 'user.register' && $route_name !== 'user.login') {
      return;
    }

    // Check if at least one social auth module is enabled.
    $has_social_auth = FALSE;
    foreach (array_keys($this->moduleHandler->getModuleList()) as $module) {
      if (str_contains((string) $module, 'social_auth_')) {
        $has_social_auth = TRUE;
        break;
      }
    }

    $this->addTemplateVariable($variables, [
      'we_do_have_enabled_social_auth_modules' => [
        'type' => 'bool',
        'value' => $has_social_auth,
      ],
    ]);
  }

  /**
   * Implements hook_preprocess_login_with().
   */
  #[Hook('preprocess_login_with')]
  public function preprocessLoginWith(array &$variables): void {
    if (!$this->moduleHandler->moduleExists('social_auth') || empty($variables['networks']) || !is_array($variables['networks'])) {
      return;
    }

    $module_path = $this->moduleExtensionList->getPath('varbase_auth');
    foreach ($variables['networks'] as $id => $network) {
      $definition = $network->getPluginDefinition();
      if (isset($definition['img_path'])) {
        $img_path = $module_path . '/images/social_auth/' . $definition['provider'] . '/' . $definition['img_path'];
        if (file_exists(DRUPAL_ROOT . '/' . $img_path)) {
          $variables['custom_networks'][$id] = [
            'img_path' => $img_path,
          ];
        }
      }
    }
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $extension): void {
    if ($extension === 'social_auth'
      && isset($libraries['auth-icons'])
      && $this->themeManager->getActiveTheme()->getName() === 'default_admin') {
      unset($libraries['auth-icons']['css']);
      $libraries['auth-icons']['dependencies'][] = 'varbase_auth/auth-icons';
    }
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(array $existing, string $type, string $theme, string $path): array {
    return [
      'block_social_auth_html' => [
        'template' => 'block--social-auth.html',
        'variables' => [
          'attributes' => [],
          'children' => [],
        ],
        'path' => $path . '/templates',
      ],
      'login_with' => [
        'template' => 'login-with',
        'variables' => [
          'attributes' => [],
          'children' => [],
        ],
        'path' => $path . '/templates',
      ],
    ];
  }

  /**
   * Adds a value under the "varbase" key of the template variables.
   */
  protected function addTemplateVariable(array &$variables, ?array $data = NULL): ?array {
    if (!isset($variables['varbase'])) {
      $variables['varbase'] = $data;
    }
    else {
      $variables['varbase'][] = $data;
    }
    return $data;
  }

}

<?php
/**
 * حاوية الخدمات لقسم الموقع (site) تبع com_trainingeval.
 * نفس فكرة ملف الإدارة تقريباً، بس منضيف كمان Router
 * عشان الروابط الودّية (SEF) بالواجهة الأمامية.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory as ComponentDispatcherFactoryServiceProvider;
use Joomla\CMS\Extension\Service\Provider\MVCFactory as MVCFactoryServiceProvider;
use Joomla\CMS\Extension\Service\Provider\RouterFactory as RouterFactoryServiceProvider;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Router\RouterFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {

	public function register(Container $container): void
	{
		$container->registerServiceProvider(new MVCFactoryServiceProvider('\\Modar\\Component\\Trainingeval'));
		$container->registerServiceProvider(new ComponentDispatcherFactoryServiceProvider('\\Modar\\Component\\Trainingeval'));
		$container->registerServiceProvider(new RouterFactoryServiceProvider('\\Modar\\Component\\Trainingeval'));

		$container->set(
			ComponentInterface::class,
			static function (Container $container) {
				$component = new MVCComponent($container->get(ComponentDispatcherFactoryInterface::class));
				$component->setMVCFactory($container->get(MVCFactoryInterface::class));
				$component->setRouter($container->get(RouterFactoryInterface::class));

				return $component;
			}
		);
	}
};

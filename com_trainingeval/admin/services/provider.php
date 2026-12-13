<?php
/**
 * حاوية الخدمات لجزء الإدارة (administrator) من com_trainingeval.
 * تسجّل مصانع MVC و Dispatcher وفق نمط Joomla 4/5.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory as ComponentDispatcherFactoryServiceProvider;
use Joomla\CMS\Extension\Service\Provider\MVCFactory as MVCFactoryServiceProvider;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {

	public function register(Container $container): void
	{
		$container->registerServiceProvider(new MVCFactoryServiceProvider('\\Modar\\Component\\Trainingeval'));
		$container->registerServiceProvider(new ComponentDispatcherFactoryServiceProvider('\\Modar\\Component\\Trainingeval'));

		$container->set(
			ComponentInterface::class,
			static function (Container $container) {
				$component = new MVCComponent($container->get(ComponentDispatcherFactoryInterface::class));
				$component->setMVCFactory($container->get(MVCFactoryInterface::class));

				return $component;
			}
		);
	}
};

<?php

namespace App\Core\DependencyInjection\Compiler;

use App\Core\Telegram\BotCommand;
use App\Core\Telegram\CommandRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Buckets every service tagged `app.bot_command` into its bot's command list on
 * the CommandRegistry. A command's bot is read from the inherited `BOT` class
 * constant (each module's abstract command sets it), so isolation is declared
 * once per module and can't be forgotten on individual commands.
 */
final class BotCommandPass implements CompilerPassInterface
{
    public const TAG = 'app.bot_command';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(CommandRegistry::class)) {
            return;
        }

        $registry = $container->getDefinition(CommandRegistry::class);

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $definition = $container->getDefinition($id);
            $class = $definition->getClass();

            if (null === $class || !is_a($class, BotCommand::class, true)) {
                continue;
            }

            $bot = (new \ReflectionClass($class))->getConstant('BOT');

            if (!is_string($bot) || '' === $bot) {
                throw new LogicException(sprintf('Bot command "%s" must define a non-empty "BOT" constant (usually via its module\'s abstract command).', $class));
            }

            $registry->addMethodCall('register', [$bot, new Reference($id)]);
        }
    }
}

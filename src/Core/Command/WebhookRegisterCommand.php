<?php

namespace App\Core\Command;

use App\Core\Entity\Bot;
use App\Core\Service\BotProvider;
use App\Core\Service\WebhookRegistrar;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:telegram:webhook',
    description: 'Register, inspect, or delete Telegram webhooks for the configured bots',
)]
class WebhookRegisterCommand extends Command
{
    public function __construct(
        private readonly BotProvider $botProvider,
        private readonly WebhookRegistrar $registrar,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('action', InputArgument::OPTIONAL, 'set | info | delete', 'set');
        $this->addOption('bot', null, InputOption::VALUE_REQUIRED, 'Limit to a single bot by name (default: all enabled bots)');
        $this->addOption('base-url', null, InputOption::VALUE_REQUIRED, 'Override the base URL used to build the webhook URL');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $action = $input->getArgument('action');
        $baseUrl = $input->getOption('base-url');

        $bots = $this->resolveBots($input->getOption('bot'));
        if (empty($bots)) {
            $io->error('No matching enabled bots found.');

            return Command::FAILURE;
        }

        foreach ($bots as $bot) {
            switch ($action) {
                case 'set':
                    $url = $this->registrar->register($bot, $baseUrl);
                    $io->success(sprintf('[%s] webhook set to %s', $bot->getName(), $url));
                    break;

                case 'delete':
                    $this->registrar->delete($bot);
                    $io->success(sprintf('[%s] webhook deleted', $bot->getName()));
                    break;

                case 'info':
                    $info = $this->registrar->info($bot);
                    $io->section($bot->getName());
                    $io->text(sprintf('URL: %s', $info['url'] ?? '(none)'));
                    $io->text(sprintf('Pending updates: %d', $info['pending_update_count'] ?? 0));
                    if (!empty($info['last_error_message'])) {
                        $io->warning(sprintf('Last error: %s', $info['last_error_message']));
                    }
                    break;

                default:
                    $io->error(sprintf('Unknown action "%s". Use set | info | delete.', $action));

                    return Command::INVALID;
            }
        }

        return Command::SUCCESS;
    }

    /** @return Bot[] */
    private function resolveBots(?string $name): array
    {
        if (null !== $name) {
            $bot = $this->botProvider->get($name);

            return null !== $bot ? [$bot] : [];
        }

        return $this->botProvider->enabled();
    }
}

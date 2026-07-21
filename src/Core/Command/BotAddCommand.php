<?php

namespace App\Core\Command;

use App\Core\Entity\Bot;
use App\Core\Repository\BotRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:bot:add',
    description: 'Register a bot (token/username) in the database, or update an existing one',
)]
class BotAddCommand extends Command
{
    public function __construct(
        private readonly BotRepository $botRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::REQUIRED, 'Bot name / URL segment, e.g. "sticker"');
        $this->addArgument('token', InputArgument::REQUIRED, 'Telegram bot token from @BotFather');
        $this->addArgument('username', InputArgument::REQUIRED, 'Bot username without @');
        $this->addOption('secret', null, InputOption::VALUE_REQUIRED, 'Webhook secret (auto-generated if omitted)');
        $this->addOption('disabled', null, InputOption::VALUE_NONE, 'Create the bot in a disabled state');
        $this->addOption('force', 'f', InputOption::VALUE_NONE, 'Overwrite an existing bot (default: leave it untouched)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $name = $input->getArgument('name');
        if (!preg_match('/^[a-z0-9_]+$/', $name)) {
            $io->error('Bot name must match [a-z0-9_]+ (it is the /webhook/<name> URL segment).');

            return Command::INVALID;
        }

        $existing = $this->botRepository->findOneByName($name);
        if (null !== $existing && !$input->getOption('force')) {
            $io->note(sprintf('Bot "%s" already exists — leaving it untouched (use --force to overwrite).', $name));

            return Command::SUCCESS;
        }

        $bot = $existing ?? new Bot();
        $bot->setName($name);
        $bot->setToken($input->getArgument('token'));
        $bot->setUsername(ltrim($input->getArgument('username'), '@'));
        $bot->setEnabled(!$input->getOption('disabled'));
        if ($secret = $input->getOption('secret')) {
            $bot->setWebhookSecret($secret);
        }

        $this->botRepository->save($bot);

        $io->success(sprintf('Bot "%s" saved. Register its webhook with: app:telegram:webhook set --bot=%s', $name, $name));

        return Command::SUCCESS;
    }
}

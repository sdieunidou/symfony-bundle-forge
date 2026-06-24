<?php

declare(strict_types=1);

/*
 * This file is part of the __BUNDLE_TITLE__ package.
 *
 * (c) __AUTHOR_NAME__ <__AUTHOR_EMAIL__>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace __NS__\Command;

use __NS__\Contracts\GreetingManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @internal
 *
 * Self-diagnostic command: lists the registered greeting styles and renders a
 * sample so users can verify their configuration and custom greeters at a glance
 */
#[AsCommand(
    name: '__ALIAS__:diagnose',
    description: 'List the registered greeting styles and render a sample greeting',
)]
final class GreetingDiagnoseCommand extends Command
{
    public function __construct(
        private readonly GreetingManagerInterface $greetingManager,
        private readonly string $defaultStyle,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::OPTIONAL, 'The name to greet in the sample', 'World')
            ->setHelp(<<<'HELP'
                The <info>%command.name%</info> command lists every greeting style currently
                registered (built-in and your own #[AsGreeter] services) and renders a sample
                greeting for each, so you can verify the bundle is wired as expected:

                  <info>php %command.full_name% Ada</info>
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = $input->getArgument('name');

        $styles = $this->greetingManager->styles();
        $io->title('__BUNDLE_TITLE__ — diagnostics');

        if ([] === $styles) {
            $io->warning('No greeting styles are registered. Add a greeter with the #[AsGreeter] attribute.');

            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($styles as $style) {
            $rows[] = [
                $style === $this->defaultStyle ? "<info>$style</info> (default)" : $style,
                $this->greetingManager->greet($name, $style),
            ];
        }

        $io->table(['Style', \sprintf('Sample for "%s"', $name)], $rows);
        $io->success(\sprintf('%d greeting style(s) available.', \count($styles)));

        return Command::SUCCESS;
    }
}

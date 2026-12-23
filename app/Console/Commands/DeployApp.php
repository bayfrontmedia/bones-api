<?php /** @noinspection PhpUnused */

namespace App\Console\Commands;

use Bayfront\Bones\Application\Utilities\App;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * DeployApp Command.
 *
 * This console command is designed to help facilitate the app deployment process.
 * It should be customized depending on the application and server configuration.
 *
 * If any step fails, the deployment stops and a non-zero exit code is returned.
 * Bones stays in maintenance mode if it was already entered.
 */
class DeployApp extends Command
{

    /**
     * @return void
     */
    protected function configure(): void
    {

        $this->setName('deploy:app')
            ->setDescription('Deploy application')
            ->addArgument('target', InputArgument::REQUIRED, 'e.g.: origin/master (branch), v1.0.0 (tag), or commit hash');
    }

    /**
     * Run a shell command, stopping the deployment if it fails.
     *
     * @param string $command
     * @return void
     * @throws Exception
     */
    protected function runCommand(string $command): void
    {

        passthru($command, $exit_code);

        if ($exit_code !== 0) {
            throw new Exception('Deployment failed: command returned exit code ' . $exit_code . ' (' . $command . ')');
        }

    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        $output->writeln('<info>Beginning deployment...</info>');

        /** @var string $target */
        $target = $input->getArgument('target');

        chdir(App::basePath()); // Commands are relative to the base path

        /*
         * |--------------------------------------------------------------------------
         * | Insert whatever commands are needed to deploy your app here
         * |--------------------------------------------------------------------------
         */

        // ------------------------- Fetch from Git -------------------------

        // Ensure the target exists before taking the app offline

        $output->writeln('<info>Fetching Git target: ' . $target . '...</info>');

        $this->runCommand('git fetch --all');
        $this->runCommand('git rev-parse --verify --quiet ' . escapeshellarg($target . '^{commit}'));

        // ------------------------- Take app offline -------------------------

        $output->writeln('<info>Putting Bones into maintenance mode...</info>');

        $this->runCommand('php bones down --message="Update in progress. Check back in a few minutes."');

        // ------------------------- Clear cache -------------------------

        // The existing cache may reference classes which do not exist in the new version

        $output->writeln('<info>Clearing cache...</info>');

        $this->runCommand('php bones cache:clear');

        // ------------------------- Update from Git -------------------------

        $output->writeln('<info>Updating to Git target: ' . $target . '...</info>');

        $this->runCommand('git reset --hard ' . escapeshellarg($target));

        /*
         * Remove untracked files if desired (use caution)
         *
         * $output->writeln('<info>Removing untracked files...</info>');
         * $this->runCommand('git clean -fd');
         */

        // ------------------------- Install dependencies -------------------------

        $output->writeln('<info>Installing dependencies...</info>');

        $this->runCommand('composer install --no-dev --no-interaction --optimize-autoloader');

        // ------------------------- Database migrations -------------------------

        $output->writeln('<info>Running database migrations...</info>');
        $this->runCommand('php bones migrate:up --force');

        // ------------------------- (Re)cache resources -------------------------

        $output->writeln('<info>Caching resources...</info>');

        $this->runCommand('php bones cache:save');

        // ------------------------- Update permissions (if needed) -------------------------

        // $output->writeln('<info>Updating permissions...</info>');
        // $this->runCommand('chgrp -R www-data ' . App::storagePath('/app'));
        // $this->runCommand('chmod -R 775 ' . App::storagePath('/app'));

        // ------------------------- Bring app online -------------------------

        $output->writeln('<info>Taking Bones out of maintenance mode...</info>');

        $this->runCommand('php bones up');

        /*
         * |--------------------------------------------------------------------------
         * | Do not edit below
         * |--------------------------------------------------------------------------
         */

        $output->writeln('<info>Deployment completed in ' . App::getElapsedTime() . 'secs!</info>');

        return Command::SUCCESS;
    }

}
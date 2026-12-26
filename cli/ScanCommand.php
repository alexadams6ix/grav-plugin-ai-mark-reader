<?php

declare(strict_types=1);

namespace Grav\Plugin\Console;

use FilesystemIterator;
use Grav\Common\Grav;
use Grav\Console\ConsoleCommand;
use Grav\Plugin\AiMarkReader\AiMark;
use Grav\Plugin\AiMarkReader\Flag;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Reads the pictures that are on the site already. */
class ScanCommand extends ConsoleCommand
{
    private const FOLDERS = ['user://pages', 'user://media', 'user://data'];
    private const PICTURES = '/\.(jpe?g|png|webp|avif)$/i';

    protected function configure(): void
    {
        $this
            ->setName('scan')
            ->addOption('dry-run', 'd', InputOption::VALUE_NONE, 'Only show what would be flagged')
            ->setDescription('Finds pictures that carry an AI mark and flags those without an AI status')
            ->setHelp('The <info>scan</info> command reads the pictures of pages, site media and Flex objects. A status that is already there is never changed.');
    }

    protected function serve(): int
    {
        $io = new SymfonyStyle($this->input, $this->output);
        $this->initializePlugins();
        $dryRun = (bool) $this->input->getOption('dry-run');

        $rows = [];
        $read = $flagged = 0;
        foreach ($this->pictures() as $picture) {
            $read++;
            $mark = AiMark::read($picture);
            if (!$mark) {
                continue;
            }

            $flag = new Flag($picture);
            $status = $flag->status();
            if ($status === null) {
                $flagged++;
                $dryRun || $flag->save($mark->status);
            }
            $rows[] = [
                str_replace(GRAV_ROOT . '/', '', $picture),
                $mark->status,
                $mark->source,
                $status === null ? ($dryRun ? 'would be flagged' : 'flagged') : "stays \"$status\"",
            ];
        }

        if ($rows) {
            $io->table(['Picture', 'Mark', 'Found in', 'Status'], $rows);
        }
        $io->success(sprintf(
            '%d pictures read, %d with an AI mark, %d %s.',
            $read,
            count($rows),
            $flagged,
            $dryRun ? 'would be flagged' : 'newly flagged'
        ));

        return self::SUCCESS;
    }

    /** @return iterable<string> */
    private function pictures(): iterable
    {
        foreach (self::FOLDERS as $stream) {
            $folder = Grav::instance()['locator']->findResource($stream, true);
            if (!$folder) {
                continue;
            }
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isFile() && preg_match(self::PICTURES, $file->getFilename())) {
                    yield $file->getPathname();
                }
            }
        }
    }
}

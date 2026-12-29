<?php

declare(strict_types=1);

namespace Grav\Plugin\Console;

use FilesystemIterator;
use Grav\Common\Grav;
use Grav\Console\ConsoleCommand;
use Grav\Plugin\AiMarkReader\AiMark;
use Grav\Plugin\AiMarkReader\Flag;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

/** Reads the pictures that are on the site already. */
class ScanCommand extends ConsoleCommand
{
    private const FOLDERS = ['user://pages', 'user://media', 'user://images', 'user://data'];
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

        $rows = $problems = [];
        $read = $flagged = 0;
        foreach ($this->pictures() as $picture) {
            $read++;
            $name = str_replace(GRAV_ROOT . '/', '', $picture);
            try {
                $mark = AiMark::read($picture);
                if (!$mark) {
                    continue;
                }
                $flag = new Flag($picture);
                $status = $flag->status();
                if ($status === null) {
                    $dryRun || $flag->save($mark->status);
                    $flagged++;
                }
            } catch (Throwable $error) {
                $problems[] = "$name: {$error->getMessage()}";
                continue;
            }
            $rows[] = [
                $name,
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

        if ($problems) {
            $io->warning(['Left out:', ...$problems]);
        }

        return $problems ? self::FAILURE : self::SUCCESS;
    }

    /** @return iterable<string> */
    private function pictures(): iterable
    {
        foreach (self::FOLDERS as $stream) {
            $folder = Grav::instance()['locator']->findResource($stream, true);
            if (!$folder) {
                continue;
            }
            // Hidden folders are the drafts and the bin of Grav, or Git's.
            $entries = new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
                fn (SplFileInfo $entry): bool => !str_starts_with($entry->getFilename(), '.')
            );
            $files = new RecursiveIteratorIterator(
                $entries,
                RecursiveIteratorIterator::LEAVES_ONLY,
                RecursiveIteratorIterator::CATCH_GET_CHILD
            );
            foreach ($files as $file) {
                if ($file->isFile() && preg_match(self::PICTURES, $file->getFilename())) {
                    yield $file->getPathname();
                }
            }
        }
    }
}

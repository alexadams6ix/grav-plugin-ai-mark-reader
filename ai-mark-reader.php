<?php

declare(strict_types=1);

namespace Grav\Plugin;

use Composer\Autoload\ClassLoader;
use DirectoryIterator;
use Grav\Common\Plugin;
use Grav\Common\Utils;
use Grav\Plugin\AiMarkReader\AiMark;
use Grav\Plugin\AiMarkReader\Flag;
use RocketTheme\Toolbox\Event\Event;
use Throwable;

/**
 * Flags uploaded pictures that carry an AI mark inside the file.
 *
 * The flag is `ai_status` in the picture's `.meta.yaml`, the same one that the AI Label plugin
 * reads. A status that is already there is never changed.
 */
class AiMarkReaderPlugin extends Plugin
{
    public static function getSubscribedEvents(): array
    {
        return [
            // Ahead of plugins that shrink the new files, which drops the notes in them, or send them on.
            'onAdminAfterAddMedia' => ['onAdminAfterAddMedia', 1000],
            'onApiMediaUploaded' => ['onApiMediaUploaded', 1000],
        ];
    }

    public function autoload(): ClassLoader
    {
        $loader = new ClassLoader();
        $loader->addPsr4('Grav\\Plugin\\AiMarkReader\\', __DIR__ . '/classes');
        $loader->register();

        return $loader;
    }

    /**
     * Fired first, and the only event for the pictures of a new Flex object. It does not name the files:
     * the new ones are those that came into the folder during this request.
     */
    public function onAdminAfterAddMedia(Event $event): void
    {
        $this->calmly(function () use ($event): void {
            $folder = $this->folderOf($event);
            foreach ($folder ? new DirectoryIterator($folder) : [] as $file) {
                if ($file->isFile() && $file->getCTime() >= (int) $_SERVER['REQUEST_TIME']) {
                    $this->flag($file->getPathname());
                }
            }
        });
    }

    /** Fired by the API plugin, and so by Admin2, for the media of pages, of the site and of Flex objects. */
    public function onApiMediaUploaded(Event $event): void
    {
        $this->calmly(function () use ($event): void {
            $folder = $this->folderOf($event);
            foreach ($folder ? (array) $event['filenames'] : [] as $name) {
                $this->flag($folder . '/' . Utils::basename((string) $name));
            }
        });
    }

    private function flag(string $picture): void
    {
        $this->calmly(function () use ($picture): void {
            $mark = AiMark::read($picture);
            $flag = $mark ? new Flag($picture) : null;
            if ($flag && $flag->status() === null) {
                $flag->save($mark->status);
            }
        }, "$picture: ");
    }

    /** The files are on the server already: whatever goes wrong here is no reason to fail the upload. */
    private function calmly(callable $work, string $about = ''): void
    {
        try {
            $work();
        } catch (Throwable $error) {
            $this->grav['log']->warning("AI Mark Reader: $about{$error->getMessage()}");
        }
    }

    /** The folder on disk that the new files are in. */
    private function folderOf(Event $event): ?string
    {
        $owner = $event['page'] ?? $event['object'] ?? null;
        $folder = match (true) {
            $owner === null => 'user://media/' . ($event['path'] ?? ''),
            method_exists($owner, 'getMediaFolder') => $owner->getMediaFolder(),
            default => null,
        };
        if ($folder && $this->grav['locator']->isStream($folder)) {
            $folder = $this->grav['locator']->findResource($folder, true);
        } elseif ($folder && !preg_match('#^(/|[A-Za-z]:[\\\\/])#', $folder)) {
            // Flex storage gives a path below the root of the site, which is not always the current folder.
            $folder = GRAV_WEBROOT . "/$folder";
        }

        return $folder && is_dir($folder) ? rtrim($folder, '/') : null;
    }
}

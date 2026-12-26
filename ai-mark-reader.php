<?php

declare(strict_types=1);

namespace Grav\Plugin;

use Composer\Autoload\ClassLoader;
use Grav\Common\Plugin;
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
            // Ahead of plugins that shrink the new file, because that drops the notes in it.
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

    /** Fired by the API plugin, and so by Admin2, for the media of pages, of the site and of Flex objects. */
    public function onApiMediaUploaded(Event $event): void
    {
        $folder = $this->folderOf($event);
        if (!$folder) {
            return;
        }

        foreach ((array) $event['filenames'] as $name) {
            $picture = $folder . '/' . basename((string) $name);
            try {
                $mark = AiMark::read($picture);
                $flag = $mark ? new Flag($picture) : null;
                if ($flag && $flag->status() === null) {
                    $flag->save($mark->status);
                }
            } catch (Throwable $error) {
                // A picture that cannot be read is no reason to fail the upload.
                $this->grav['log']->warning("AI Mark Reader: $picture: {$error->getMessage()}");
            }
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
        }

        return $folder ? rtrim($folder, '/') : null;
    }
}

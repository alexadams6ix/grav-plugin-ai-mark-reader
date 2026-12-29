<?php

declare(strict_types=1);

namespace Grav\Plugin;

use Grav\Common\Plugin;

/** Stands for a plugin that sends new pictures on, on a server whose current folder is not the site's. */
class WatcherPlugin extends Plugin
{
    public static function getSubscribedEvents(): array
    {
        return ['onAdminAfterAddMedia' => [['leave', 2000], ['look', 0]]];
    }

    public function leave(): void
    {
        chdir(sys_get_temp_dir());
    }

    public function look(): void
    {
        chdir(GRAV_ROOT);
        // Only the first upload counts: on the second one the first picture has its notes in any case.
        if (!is_file('made-seen.txt')) {
            $notes = 'user/pages/01.home/made.png.meta.yaml';
            file_put_contents('made-seen.txt', is_file($notes) ? file_get_contents($notes) : 'nothing');
        }
    }
}

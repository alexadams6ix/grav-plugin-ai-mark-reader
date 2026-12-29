<?php

declare(strict_types=1);

namespace Grav\Plugin\AiMarkReader;

use Grav\Common\Yaml;
use RuntimeException;
use Throwable;

/** The AI status of a picture in the `.meta.yaml` beside it, where templates and the AI Label plugin look for it. */
final class Flag
{
    private const KEY = 'ai_status';

    private readonly string $file;
    private readonly string $text;

    /** @var array<string, mixed> */
    private array $meta;

    public function __construct(string $picture)
    {
        $this->file = "$picture.meta.yaml";
        $text = is_file($this->file) ? @file_get_contents($this->file) : '';
        $meta = $text === false ? null : (Yaml::parse($text) ?? []);
        if (!is_array($meta) || ($meta && array_is_list($meta))) {
            throw new RuntimeException('its .meta.yaml cannot be read');
        }
        $this->text = $text;
        $this->meta = $meta;
    }

    /** What is written there, `none` too, or null when nobody has said anything yet. */
    public function status(): ?string
    {
        $status = $this->meta[self::KEY] ?? null;

        return is_scalar($status) && $status !== '' ? (string) $status : null;
    }

    public function save(string $status): void
    {
        $this->meta[self::KEY] = $status;
        if (@file_put_contents($this->file, $this->withStatus($status), LOCK_EX) === false) {
            throw new RuntimeException('its .meta.yaml cannot be written');
        }
    }

    /** One line more, and the rest of the file as a person wrote it, remarks and all. */
    private function withStatus(string $status): string
    {
        $line = self::KEY . ": $status";
        $text = preg_replace('/^' . self::KEY . '[ \t]*:.*$/m', $line, $this->text, 1, $found);
        if (!$found) {
            $text = ($this->text === '' ? '' : rtrim($this->text) . "\n") . "$line\n";
        }
        try {
            $same = Yaml::parse($text) == $this->meta;
        } catch (Throwable) {
            $same = false;
        }

        // A file in one line, such as "{alt: Fox}", has no place for a line more.
        return $same ? $text : Yaml::dump($this->meta, 99, 2);
    }
}

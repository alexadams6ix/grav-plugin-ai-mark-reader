<?php

declare(strict_types=1);

namespace Grav\Plugin\AiMarkReader;

use Grav\Common\Yaml;

/** The AI status of a picture in the `.meta.yaml` beside it, where templates and the AI Label plugin look for it. */
final class Flag
{
    private const KEY = 'ai_status';

    /** @var array<string, mixed> */
    private array $meta;

    public function __construct(private readonly string $picture)
    {
        $file = "$picture.meta.yaml";
        $this->meta = is_file($file) ? (array) Yaml::parse((string) file_get_contents($file)) : [];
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
        file_put_contents("$this->picture.meta.yaml", Yaml::dump($this->meta, 99, 2));
    }
}

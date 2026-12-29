# AI Mark Reader for Grav

Many programs that make pictures with AI say so inside the file. This plugin reads that mark when a picture is uploaded
and keeps it as `ai_status` in the picture's `.meta.yaml`, so nobody has to flag the picture by hand.

It sets the same status that the [AI Label](https://github.com/trilbymedia/grav-plugin-ai-label) plugin shows on pictures.
It is useful without AI Label too: your templates can read the status themselves.

## What it reads

| Mark | Who writes it |
|---|---|
| Content Credentials (C2PA) | OpenAI, Google, Seedream, FLUX, Ideogram, Recraft and others |
| IPTC photo metadata, "digital source type" | Meta, imagera.ai and others who follow the photo metadata standard |
| Settings of Stable Diffusion programs, ComfyUI workflows | The programs people run on their own computer |
| The AIGC label of the Chinese standard GB 45438-2025 | Qwen and others in China |

It reads JPEG, PNG, WebP and AVIF. The result is `generated` for a picture made with AI, or `altered` for a photo or
drawing that was changed with AI.

## Install

You need Grav 2.0 and PHP 8.3 or newer.

```bash
bin/gpm install ai-mark-reader
```

There is nothing to set up. From now on it looks at every picture that is added to a page, to the site's media or to a
Flex object, in Admin2 or through the API plugin. Pictures that come in through a file field of a form or a blueprint tell
plugins nothing: the scan finds those that are kept under `user/`.

For the pictures that are on your site already:

```bash
bin/plugin ai-mark-reader scan --dry-run   # only shows what it found
bin/plugin ai-mark-reader scan             # sets the status
```

```
 Picture                            Mark        Found in              Status
 user/pages/02.blog/fox.png         generated   Content Credentials   flagged
 user/pages/02.blog/harbour.jpg     altered     IPTC photo metadata   stays "none"
```

A status that is already there is never changed, and the rest of the `.meta.yaml` stays as it is. That also counts when you
replace a picture by another one of the same name: Grav keeps the notes of the old one, so look at its status then.

## Use it in a template

```twig
{% set image = page.media['fox.png'] %}
<figure>
  {{ image.html('', 'A fox in the snow') }}
  {% if image.ai_status == 'generated' %}<figcaption>Made with AI</figcaption>{% endif %}
</figure>
```

With AI Label installed, `{{ image|ai_label_text }}` gives you the wording in the visitor's language, and for pages and site
media the status stands in the picture's metadata window in Admin2, where you can change it.

AI Label 1.0.0 needs [this fix](https://github.com/trilbymedia/grav-plugin-ai-label/issues/1) before it draws labels onto
pictures on Grav 2.2.13 and newer.

## What it cannot do

- **A picture without a mark can still be made with AI.** Screenshots, messengers, social networks and many editors remove
  the notes from a file. This plugin does not guess from the pixels.
- A mark is a statement of whoever wrote the file. The signature of Content Credentials is not checked.
- Grav's own `upload_resize` option of the API plugin shrinks a picture before plugins see it, and that removes the notes.
  It is off unless you turned it on.
- It is an aid, not legal advice. What you have to label depends on where you publish and what the picture shows.

The plugin sends nothing anywhere. It opens the file, reads the notes and leaves the picture as it is.

## Development

```bash
phpunit                               # the reader, with small pictures built byte by byte
tests/in-grav.sh /path/to/fresh-grav  # uploads through the API of a real Grav
```

## Who makes this

The team behind [imagera.ai](https://imagera.ai), an AI studio for pictures and videos. You need no account for the
plugin. It follows the same rules as our readers for [DuckDB](https://github.com/alexadams6ix/duckdb-image-metadata) and
[PostgreSQL](https://github.com/alexadams6ix/pg-image-metadata), and gave the same answer for each of 7,781 pictures.
Questions and wrong results: please open an issue, best with the picture attached.

MIT license, see [LICENSE](LICENSE).

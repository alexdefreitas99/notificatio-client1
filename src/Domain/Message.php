<?php

declare(strict_types=1);

namespace Bm\Notifications\Domain;

use Bm\Notifications\Domain\Enums\Status;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * The transport-agnostic notification model and its fluent builder.
 *
 * `Message` is an immutable value object: every builder method returns a *new*
 * instance (copy-on-write), so a message can be shared, reused and sent to
 * multiple channels without any risk of mutation. It knows nothing about
 * Adaptive Cards, Teams, Slack or any transport — channels translate it.
 *
 * @phpstan-type MetadataArray array<string, scalar|null>
 */
final readonly class Message
{
    /**
     * @param  list<Fact>  $facts
     * @param  list<Button>  $buttons
     * @param  list<Section>  $sections
     * @param  array<string, scalar|null>  $metadata
     * @param  list<Mention>  $mentions
     */
    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public ?string $text = null,
        public Status $status = Status::None,
        public array $facts = [],
        public array $buttons = [],
        public array $sections = [],
        public ?string $environment = null,
        public ?DateTimeImmutable $timestamp = null,
        public array $metadata = [],
        public array $mentions = [],
        public bool $markdown = true,
        public ?string $footer = null,
    ) {
    }

    public static function make(): self
    {
        return new self();
    }

    public function title(string $title): self
    {
        return $this->with(['title' => $title]);
    }

    public function subtitle(string $subtitle): self
    {
        return $this->with(['subtitle' => $subtitle]);
    }

    public function text(string $text): self
    {
        return $this->with(['text' => $text]);
    }

    public function footer(string $footer): self
    {
        return $this->with(['footer' => $footer]);
    }

    public function status(Status $status): self
    {
        return $this->with(['status' => $status]);
    }

    public function success(): self
    {
        return $this->status(Status::Success);
    }

    public function warning(): self
    {
        return $this->status(Status::Warning);
    }

    public function danger(): self
    {
        return $this->status(Status::Danger);
    }

    public function info(): self
    {
        return $this->status(Status::Info);
    }

    public function fact(string $name, string $value): self
    {
        return $this->with(['facts' => [...$this->facts, new Fact($name, $value)]]);
    }

    /**
     * @param  array<string, string>|list<Fact>  $facts
     */
    public function facts(array $facts): self
    {
        return $this->with(['facts' => [...$this->facts, ...Section::normalizeFacts($facts)]]);
    }

    public function button(string $label, string $url): self
    {
        return $this->with(['buttons' => [...$this->buttons, new Button($label, $url)]]);
    }

    /**
     * @param  array<string, string>|list<Button>  $buttons
     */
    public function buttons(array $buttons): self
    {
        return $this->with(['buttons' => [...$this->buttons, ...Section::normalizeButtons($buttons)]]);
    }

    public function section(Section|string $section, ?string $text = null): self
    {
        $section = $section instanceof Section
            ? $section
            : Section::make(title: $section, text: $text);

        return $this->with(['sections' => [...$this->sections, $section]]);
    }

    /**
     * @param  list<Section>  $sections
     */
    public function sections(array $sections): self
    {
        return $this->with(['sections' => [...$this->sections, ...array_values($sections)]]);
    }

    public function markdown(bool $enabled = true): self
    {
        return $this->with(['markdown' => $enabled]);
    }

    public function environment(string $environment): self
    {
        return $this->with(['environment' => $environment]);
    }

    public function timestamp(DateTimeInterface|null $timestamp = null): self
    {
        $timestamp ??= new DateTimeImmutable();

        return $this->with([
            'timestamp' => DateTimeImmutable::createFromInterface($timestamp),
        ]);
    }

    /**
     * @param  array<string, scalar|null>|string  $key
     */
    public function metadata(array|string $key, string|int|float|bool|null $value = null): self
    {
        $pairs = is_array($key) ? $key : [$key => $value];

        return $this->with(['metadata' => [...$this->metadata, ...$pairs]]);
    }

    public function mention(string $identifier, ?string $name = null): self
    {
        return $this->with(['mentions' => [...$this->mentions, new Mention($identifier, $name)]]);
    }

    public function hasContent(): bool
    {
        return $this->title !== null
            || $this->text !== null
            || $this->facts !== []
            || $this->sections !== [];
    }

    /**
     * @return array{
     *     title: ?string, subtitle: ?string, text: ?string, status: Status,
     *     facts: list<Fact>, buttons: list<Button>, sections: list<Section>,
     *     environment: ?string, timestamp: ?DateTimeImmutable,
     *     metadata: array<string, scalar|null>, mentions: list<Mention>,
     *     markdown: bool, footer: ?string
     * }
     */
    private function state(): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'text' => $this->text,
            'status' => $this->status,
            'facts' => $this->facts,
            'buttons' => $this->buttons,
            'sections' => $this->sections,
            'environment' => $this->environment,
            'timestamp' => $this->timestamp,
            'metadata' => $this->metadata,
            'mentions' => $this->mentions,
            'markdown' => $this->markdown,
            'footer' => $this->footer,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function with(array $overrides): self
    {
        /** @phpstan-ignore-next-line named args via spread */
        return new self(...array_merge($this->state(), $overrides));
    }
}

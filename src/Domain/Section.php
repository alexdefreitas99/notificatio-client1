<?php

declare(strict_types=1);

namespace Bm\Notifications\Domain;

/**
 * An immutable, self-contained block within a message.
 *
 * A section carries its own title/text/facts/buttons and is rendered by a
 * channel as a grouped container. Like {@see Message}, every mutation returns
 * a new instance (copy-on-write), so a Section value is never changed in place.
 *
 * @phpstan-type FactList list<Fact>
 * @phpstan-type ButtonList list<Button>
 */
final readonly class Section
{
    /**
     * @param  list<Fact>  $facts
     * @param  list<Button>  $buttons
     */
    public function __construct(
        public ?string $title = null,
        public ?string $text = null,
        public array $facts = [],
        public array $buttons = [],
    ) {
    }

    public static function make(?string $title = null, ?string $text = null): self
    {
        return new self(title: $title, text: $text);
    }

    public function title(string $title): self
    {
        return $this->with(['title' => $title]);
    }

    public function text(string $text): self
    {
        return $this->with(['text' => $text]);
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
        return $this->with(['facts' => [...$this->facts, ...self::normalizeFacts($facts)]]);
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
        return $this->with(['buttons' => [...$this->buttons, ...self::normalizeButtons($buttons)]]);
    }

    /**
     * @param  array<string, string>|list<Fact>  $facts
     * @return list<Fact>
     */
    public static function normalizeFacts(array $facts): array
    {
        $normalized = [];

        foreach ($facts as $key => $value) {
            $normalized[] = $value instanceof Fact ? $value : new Fact((string) $key, (string) $value);
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>|list<Button>  $buttons
     * @return list<Button>
     */
    public static function normalizeButtons(array $buttons): array
    {
        $normalized = [];

        foreach ($buttons as $key => $value) {
            $normalized[] = $value instanceof Button ? $value : new Button((string) $key, (string) $value);
        }

        return $normalized;
    }

    /**
     * @return array{title: ?string, text: ?string, facts: list<Fact>, buttons: list<Button>}
     */
    private function state(): array
    {
        return [
            'title' => $this->title,
            'text' => $this->text,
            'facts' => $this->facts,
            'buttons' => $this->buttons,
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

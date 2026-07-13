<?php

declare(strict_types=1);

namespace Bm\Notifications\Channels\Teams;

use Bm\Notifications\Contracts\PayloadRenderer;
use Bm\Notifications\Domain\Button;
use Bm\Notifications\Domain\Enums\Status;
use Bm\Notifications\Domain\Fact;
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Domain\Section;

/**
 * Renders a {@see Message} into a Microsoft Teams Workflows message payload
 * containing an Adaptive Card (schema 1.5).
 *
 * This is the only place in the package that knows the Microsoft payload shape.
 * Application code and the rest of the package never see it.
 */
final class AdaptiveCardBuilder implements PayloadRenderer
{
    private const string SCHEMA = 'http://adaptivecards.io/schemas/adaptive-card.json';

    private const string CONTENT_TYPE = 'application/vnd.microsoft.card.adaptive';

    private const string VERSION = '1.5';

    /**
     * @return array<string, mixed>
     */
    public function render(Message $message): array
    {
        return [
            'type' => 'message',
            'attachments' => [
                [
                    'contentType' => self::CONTENT_TYPE,
                    'content' => $this->card($message),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Message $message): array
    {
        $card = [
            '$schema' => self::SCHEMA,
            'type' => 'AdaptiveCard',
            'version' => self::VERSION,
            'msteams' => ['width' => 'Full'],
            'body' => $this->body($message),
        ];

        $actions = $this->actions($message->buttons);

        if ($actions !== []) {
            $card['actions'] = $actions;
        }

        return $card;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function body(Message $message): array
    {
        $blocks = [];

        if ($message->environment !== null || $message->status !== Status::None) {
            $blocks[] = $this->badgeRow($message);
        }

        if ($message->title !== null) {
            $blocks[] = [
                'type' => 'TextBlock',
                'text' => $message->title,
                'size' => 'Large',
                'weight' => 'Bolder',
                'color' => $this->statusColor($message->status),
                'wrap' => true,
            ];
        }

        if ($message->subtitle !== null) {
            $blocks[] = [
                'type' => 'TextBlock',
                'text' => $message->subtitle,
                'isSubtle' => true,
                'spacing' => 'None',
                'wrap' => true,
            ];
        }

        if ($message->text !== null) {
            $blocks[] = $this->textBlock($message->text, $message->markdown);
        }

        if ($message->facts !== []) {
            $blocks[] = $this->factSet($message->facts);
        }

        foreach ($message->sections as $section) {
            $blocks[] = $this->section($section, $message->markdown);
        }

        $footer = $this->footer($message);

        if ($footer !== null) {
            $blocks[] = $footer;
        }

        return $blocks;
    }

    /**
     * @return array<string, mixed>
     */
    private function badgeRow(Message $message): array
    {
        $badges = [];

        if ($message->environment !== null) {
            $badges[] = [
                'type' => 'TextBlock',
                'text' => strtoupper($message->environment),
                'weight' => 'Bolder',
                'size' => 'Small',
                'color' => $this->environmentColor($message->environment),
                'spacing' => 'None',
            ];
        }

        if ($message->status !== Status::None) {
            $badges[] = [
                'type' => 'TextBlock',
                'text' => strtoupper($message->status->label()),
                'weight' => 'Bolder',
                'size' => 'Small',
                'color' => $this->statusColor($message->status),
                'horizontalAlignment' => 'Right',
                'spacing' => 'None',
            ];
        }

        return [
            'type' => 'ColumnSet',
            'columns' => array_map(
                static fn (array $badge): array => [
                    'type' => 'Column',
                    'width' => 'stretch',
                    'items' => [$badge],
                ],
                $badges,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function section(Section $section, bool $markdown): array
    {
        $items = [];

        if ($section->title !== null) {
            $items[] = [
                'type' => 'TextBlock',
                'text' => $section->title,
                'weight' => 'Bolder',
                'wrap' => true,
            ];
        }

        if ($section->text !== null) {
            $items[] = $this->textBlock($section->text, $markdown);
        }

        if ($section->facts !== []) {
            $items[] = $this->factSet($section->facts);
        }

        $actions = $this->actions($section->buttons);

        if ($actions !== []) {
            $items[] = [
                'type' => 'ActionSet',
                'actions' => $actions,
            ];
        }

        return [
            'type' => 'Container',
            'separator' => true,
            'spacing' => 'Medium',
            'items' => $items,
        ];
    }

    /**
     * @param  list<Fact>  $facts
     * @return array<string, mixed>
     */
    private function factSet(array $facts): array
    {
        return [
            'type' => 'FactSet',
            'facts' => array_map(
                static fn (Fact $fact): array => [
                    'title' => $fact->name,
                    'value' => $fact->value,
                ],
                $facts,
            ),
        ];
    }

    /**
     * @param  list<Button>  $buttons
     * @return list<array<string, mixed>>
     */
    private function actions(array $buttons): array
    {
        return array_map(
            static fn (Button $button): array => [
                'type' => 'Action.OpenUrl',
                'title' => $button->label,
                'url' => $button->url,
            ],
            $buttons,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function textBlock(string $text, bool $markdown): array
    {
        return [
            'type' => 'TextBlock',
            'text' => $text,
            'wrap' => true,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function footer(Message $message): ?array
    {
        $parts = [];

        if ($message->footer !== null) {
            $parts[] = $message->footer;
        }

        if ($message->timestamp !== null) {
            $parts[] = $message->timestamp->format('Y-m-d H:i:s T');
        }

        if ($parts === []) {
            return null;
        }

        return [
            'type' => 'TextBlock',
            'text' => implode(' • ', $parts),
            'isSubtle' => true,
            'size' => 'Small',
            'wrap' => true,
            'separator' => true,
            'spacing' => 'Medium',
        ];
    }

    private function statusColor(Status $status): string
    {
        return match ($status) {
            Status::Success => 'Good',
            Status::Warning => 'Warning',
            Status::Danger => 'Attention',
            Status::Info => 'Accent',
            Status::None => 'Default',
        };
    }

    private function environmentColor(string $environment): string
    {
        return match (strtolower($environment)) {
            'production', 'prod', 'live' => 'Attention',
            'staging', 'stage', 'uat', 'preprod' => 'Warning',
            default => 'Accent',
        };
    }
}

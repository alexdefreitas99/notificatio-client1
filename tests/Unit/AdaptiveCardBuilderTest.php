<?php

declare(strict_types=1);

use Bm\Notifications\Channels\Teams\AdaptiveCardBuilder;
use Bm\Notifications\Domain\Message;

function renderCard(Message $message): array
{
    $payload = (new AdaptiveCardBuilder())->render($message);

    return $payload['attachments'][0]['content'];
}

it('wraps the card in the Teams Workflows envelope', function (): void {
    $payload = (new AdaptiveCardBuilder())->render(Message::make()->title('Hi'));

    expect($payload['type'])->toBe('message')
        ->and($payload['attachments'][0]['contentType'])->toBe('application/vnd.microsoft.card.adaptive')
        ->and($payload['attachments'][0]['content']['type'])->toBe('AdaptiveCard')
        ->and($payload['attachments'][0]['content']['version'])->toBe('1.5');
});

it('renders title, subtitle and text blocks', function (): void {
    $card = renderCard(
        Message::make()->title('Deployment')->subtitle('Orders API')->text('Done.')
    );

    $texts = array_column($card['body'], 'text');

    expect($texts)->toContain('Deployment')
        ->and($texts)->toContain('Orders API')
        ->and($texts)->toContain('Done.');
});

it('maps status to an adaptive card color', function (): void {
    $card = renderCard(Message::make()->title('X')->danger());

    $title = collect($card['body'])->firstWhere('text', 'X');

    expect($title['color'])->toBe('Attention');
});

it('renders facts as a FactSet', function (): void {
    $card = renderCard(
        Message::make()->title('X')->fact('Env', 'Production')->fact('Version', '2.4.1')
    );

    $factSet = collect($card['body'])->firstWhere('type', 'FactSet');

    expect($factSet['facts'])->toBe([
        ['title' => 'Env', 'value' => 'Production'],
        ['title' => 'Version', 'value' => '2.4.1'],
    ]);
});

it('renders buttons as Action.OpenUrl actions', function (): void {
    $card = renderCard(
        Message::make()->title('X')->button('Open Pipeline', 'https://ci.example.com')
    );

    expect($card['actions'])->toBe([
        [
            'type' => 'Action.OpenUrl',
            'title' => 'Open Pipeline',
            'url' => 'https://ci.example.com',
        ],
    ]);
});

it('renders an environment badge', function (): void {
    $card = renderCard(Message::make()->title('X')->environment('production'));

    $badgeRow = collect($card['body'])->firstWhere('type', 'ColumnSet');
    $badge = $badgeRow['columns'][0]['items'][0];

    expect($badge['text'])->toBe('PRODUCTION')
        ->and($badge['color'])->toBe('Attention');
});

it('renders sections as separated containers', function (): void {
    $card = renderCard(
        Message::make()->title('X')->section('Details', 'Body')
    );

    $container = collect($card['body'])->firstWhere('type', 'Container');

    expect($container['separator'])->toBeTrue()
        ->and($container['items'][0]['text'])->toBe('Details')
        ->and($container['items'][1]['text'])->toBe('Body');
});

it('renders footer and timestamp together', function (): void {
    $when = new DateTimeImmutable('2026-01-01 10:00:00', new DateTimeZone('UTC'));
    $card = renderCard(
        Message::make()->title('X')->footer('Orders API')->timestamp($when)
    );

    $footer = collect($card['body'])->last();

    expect($footer['text'])->toContain('Orders API')
        ->and($footer['text'])->toContain('2026-01-01 10:00:00');
});

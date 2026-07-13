<?php

declare(strict_types=1);

use Bm\Notifications\Domain\Button;
use Bm\Notifications\Domain\Enums\Status;
use Bm\Notifications\Domain\Fact;
use Bm\Notifications\Domain\Message;
use Bm\Notifications\Domain\Section;

it('builds a message fluently', function (): void {
    $message = Message::make()
        ->title('Deployment completed')
        ->subtitle('Orders API')
        ->success()
        ->text('Deployment completed successfully.')
        ->fact('Environment', 'Production')
        ->fact('Version', '2.4.1')
        ->button('Open Pipeline', 'https://ci.example.com/42');

    expect($message->title)->toBe('Deployment completed')
        ->and($message->subtitle)->toBe('Orders API')
        ->and($message->status)->toBe(Status::Success)
        ->and($message->text)->toBe('Deployment completed successfully.')
        ->and($message->facts)->toHaveCount(2)
        ->and($message->facts[0])->toBeInstanceOf(Fact::class)
        ->and($message->facts[0]->name)->toBe('Environment')
        ->and($message->buttons[0])->toBeInstanceOf(Button::class)
        ->and($message->buttons[0]->url)->toBe('https://ci.example.com/42');
});

it('is immutable: builder methods return new instances', function (): void {
    $base = Message::make()->title('One');
    $changed = $base->title('Two');

    expect($base->title)->toBe('One')
        ->and($changed->title)->toBe('Two')
        ->and($base)->not->toBe($changed);
});

it('treats status helpers as mutually exclusive (last wins)', function (): void {
    $message = Message::make()->success()->danger();

    expect($message->status)->toBe(Status::Danger);
});

it('accepts facts as an associative array', function (): void {
    $message = Message::make()->facts(['Env' => 'prod', 'Version' => '1.0']);

    expect($message->facts)->toHaveCount(2)
        ->and($message->facts[1]->name)->toBe('Version')
        ->and($message->facts[1]->value)->toBe('1.0');
});

it('supports sections as objects or shorthand', function (): void {
    $message = Message::make()
        ->section('Details', 'Some text')
        ->section(Section::make('Manual')->fact('Key', 'Value'));

    expect($message->sections)->toHaveCount(2)
        ->and($message->sections[0]->title)->toBe('Details')
        ->and($message->sections[0]->text)->toBe('Some text')
        ->and($message->sections[1]->facts[0]->value)->toBe('Value');
});

it('merges metadata from key/value and arrays', function (): void {
    $message = Message::make()
        ->metadata('trace_id', 'abc')
        ->metadata(['team' => 'orders', 'trace_id' => 'xyz']);

    expect($message->metadata)->toBe(['trace_id' => 'xyz', 'team' => 'orders']);
});

it('defaults timestamp to now when none is given', function (): void {
    $message = Message::make()->timestamp();

    expect($message->timestamp)->toBeInstanceOf(DateTimeImmutable::class);
});

it('reports whether it has content', function (): void {
    expect(Message::make()->hasContent())->toBeFalse()
        ->and(Message::make()->title('x')->hasContent())->toBeTrue()
        ->and(Message::make()->text('x')->hasContent())->toBeTrue();
});

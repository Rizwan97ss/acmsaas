<?php

namespace App\Notifications;

use App\Enums\MeetingProvider;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * In-app notice about learning activity: new lessons, live classes and reminders, quizzes,
 * and marked work. Uses the same shape as other notifications so the bell renders it.
 */
class LearningUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Not in the constructor's list, so notices queued by an older release still load.
     *
     * @var array<string, mixed>
     */
    public array $values = [];

    /**
     * Pass the English texts marked with Text::mark(), not translations: each recipient
     * gets them in their own language.
     *
     * @param  array<string, mixed>  $values  for both texts; dates and enums are written out per language
     */
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public string $url,
        array $values = [],
    ) {
        $this->values = $values;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        $values = array_map(fn (mixed $value): mixed => match (true) {
            $value instanceof CarbonInterface => $value->isoFormat('llll'),
            $value instanceof MeetingProvider => $value->label(),
            default => $value,
        }, $this->values);

        return [
            'kind' => $this->kind,
            'title' => __($this->title, $values),
            'body' => __($this->body, $values),
            'url' => $this->url,
        ];
    }
}

<?php

namespace Modules\Newsletter\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class NewsletterSubscribersWidget extends BaseWidget
{
    /** Stats band (10–19). */
    protected static ?int $sort = 14;

    protected ?string $pollingInterval = null;

    /** Half the dashboard: pairs with its neighbour in the band. */
    protected int|string|array $columnSpan = 1;

    protected int|array|null $columns = 1;

    public static function canView(): bool
    {
        return filled(config('newsletter.lists.subscribers.id'));
    }

    protected function getStats(): array
    {
        $count = $this->subscriberCount();

        return [
            Stat::make(__('Newsletter Subscribers'), $count === null ? '—' : number_format($count))
                ->description($count === null ? __('Brevo could not be reached') : __('Current Brevo list size'))
                ->descriptionIcon('heroicon-m-envelope')
                ->color($count === null ? 'gray' : 'success'),
        ];
    }

    private function subscriberCount(): ?int
    {
        $listId = config('newsletter.lists.subscribers.id');

        if (blank($listId)) {
            return null;
        }

        return Cache::remember('newsletter.brevo.total_subscribers', now()->addMinutes(5), function () use ($listId): ?int {
            try {
                // Brevo-only: any other driver's API throws here and shows the dash.
                return app('newsletter')->getApi()->contacts->getList((int) $listId)?->totalSubscribers;
            } catch (Throwable $e) {
                Log::warning('Failed to fetch Brevo subscriber count.', ['exception' => $e]);

                return null;
            }
        });
    }
}

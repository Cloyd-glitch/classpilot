<?php

namespace App\Console\Commands;

use App\Jobs\DispatchUpcomingEventRemindersJob;
use Illuminate\Console\Command;

class SendUpcomingEventRemindersCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'classpilot:send-event-reminders {--sync : Run immediately in the current process instead of queuing}';

    /**
     * @var string
     */
    protected $description = 'Dispatch queued reminder emails for upcoming school calendar events';

    public function handle(): int
    {
        if ($this->option('sync')) {
            DispatchUpcomingEventRemindersJob::dispatchSync();
            $this->info('Upcoming event reminders processed synchronously.');

            return self::SUCCESS;
        }

        DispatchUpcomingEventRemindersJob::dispatch();
        $this->info('Upcoming event reminder job queued.');

        return self::SUCCESS;
    }
}

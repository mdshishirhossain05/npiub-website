<?php

namespace App\Filament\Widgets;

use App\Models\AdmissionInquiry;
use App\Models\ContactMessage;
use App\Models\News;
use App\Models\Notice;
use App\Models\Person;
use App\Models\Program;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * At-a-glance counts on the admin dashboard, so staff see the state of the
 * site the moment they log in.
 */
class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = -3;

    protected function getStats(): array
    {
        $newInquiries = AdmissionInquiry::where('status', 'new')->count();
        $newMessages = ContactMessage::where('status', 'new')->count();

        return [
            Stat::make('Programmes', Program::where('is_active', true)->count())
                ->description('Active degree programmes')
                ->color('success'),
            Stat::make('Faculty members', Person::where('type', Person::TYPE_FACULTY)->where('is_active', true)->count())
                ->description('Active teaching staff')
                ->color('info'),
            Stat::make('Published news', News::where('status', 'published')->count())
                ->description('Live news articles')
                ->color('gray'),
            Stat::make('Published notices', Notice::where('status', 'published')->count())
                ->description('Live notices')
                ->color('gray'),
            Stat::make('New inquiries', $newInquiries)
                ->description('Admission inquiries to review')
                ->color($newInquiries > 0 ? 'warning' : 'gray'),
            Stat::make('New messages', $newMessages)
                ->description('Contact messages to review')
                ->color($newMessages > 0 ? 'warning' : 'gray'),
        ];
    }
}

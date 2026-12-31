<?php

declare(strict_types=1);

use AlizHarb\ActivityLog\Pages\AuditDashboard;
use AlizHarb\ActivityLog\Tests\Fixtures\User;
use AlizHarb\ActivityLog\Widgets\ActivityChartWidget;
use AlizHarb\ActivityLog\Widgets\ActivityHeatmapWidget;
use AlizHarb\ActivityLog\Widgets\ActivityStatsWidget;
use AlizHarb\ActivityLog\Widgets\LatestActivityWidget;
use Illuminate\Support\Facades\Gate;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('activity widgets', [
    'latest activity' => [LatestActivityWidget::class],
    'activity chart' => [ActivityChartWidget::class],
    'activity stats' => [ActivityStatsWidget::class],
    'activity heatmap' => [ActivityHeatmapWidget::class],
]);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Panel User',
        'email' => 'panel-user@example.com',
        'password' => bcrypt('password'),
    ]);
});

it('shows activity widgets when permissions are disabled', function (string $widget) {
    config()->set('filament-activity-log.permissions.enabled', false);

    actingAs($this->user);

    expect($widget::canView())->toBeTrue();
})->with('activity widgets');

it('shows activity widgets to users granted view_any', function (string $widget) {
    config()->set('filament-activity-log.permissions.enabled', true);
    Gate::define('view_any_activity', fn (): bool => true);

    actingAs($this->user);

    expect($widget::canView())->toBeTrue();
})->with('activity widgets');

it('hides activity widgets from users denied view_any', function (string $widget) {
    config()->set('filament-activity-log.permissions.enabled', true);
    Gate::define('view_any_activity', fn (): bool => false);

    actingAs($this->user);

    expect($widget::canView())->toBeFalse();
})->with('activity widgets');

it('hides activity widgets from users denied by custom authorization', function (string $widget) {
    config()->set('filament-activity-log.permissions.custom_authorization', fn (): bool => false);

    actingAs($this->user);

    expect($widget::canView())->toBeFalse();
})->with('activity widgets');

it('keeps the widget enabled flags working for authorized users', function () {
    actingAs($this->user);

    config()->set('filament-activity-log.widgets.latest_activity.enabled', false);
    config()->set('filament-activity-log.widgets.activity_chart.enabled', false);

    expect(LatestActivityWidget::canView())->toBeFalse()
        ->and(ActivityChartWidget::canView())->toBeFalse();
});

it('allows the audit dashboard for users who may view the activity log', function () {
    config()->set('filament-activity-log.permissions.enabled', true);
    Gate::define('view_any_activity', fn (): bool => true);

    actingAs($this->user);

    get(AuditDashboard::getUrl())->assertSuccessful();
});

it('forbids the audit dashboard for users denied view_any', function () {
    config()->set('filament-activity-log.permissions.enabled', true);
    Gate::define('view_any_activity', fn (): bool => false);

    actingAs($this->user);

    expect(AuditDashboard::canAccess())->toBeFalse();

    get(AuditDashboard::getUrl())->assertForbidden();
});

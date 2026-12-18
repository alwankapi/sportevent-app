<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\CompetitionRosterController;
use App\Http\Controllers\CompetitionRuleSetController;
use App\Http\Controllers\CompetitionStructureController;
use App\Http\Controllers\CoreMasterController;
use App\Http\Controllers\CoreMasterPageController;
use App\Http\Controllers\EventAssignmentController;
use App\Http\Controllers\EventSettingController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InternalDashboardController;
use App\Http\Controllers\InternalShellController;
use App\Http\Controllers\MatchLineupController;
use App\Http\Controllers\MatchScheduleController;
use App\Http\Controllers\MatchScoreController;
use App\Http\Controllers\MatchSummaryController;
use App\Http\Controllers\OperatorHomeController;
use App\Http\Controllers\PublicCompetitionController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\RegistrationReviewController;
use App\Livewire\Public\TeamRegistrationForm;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->group(function (): void {
    Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');
    Route::get('/health/ready', [HealthController::class, 'ready'])->name('health.ready');
    Route::get('/health/liveness', [HealthController::class, 'live']);
    Route::get('/health/readiness', [HealthController::class, 'ready']);
});

Route::name('public.')->group(function (): void {
    Route::get('/', PublicHomeController::class)->name('home');

    Route::get('/event', [PublicCompetitionController::class, 'event'])->name('event');
    Route::get('/event/{event}/pendaftaran', [PublicCompetitionController::class, 'eventRegistration'])->name('events.registration');
    Route::get('/event/{event}/poster', [PublicCompetitionController::class, 'eventPoster'])->name('events.poster');
    Route::get('/pertandingan', [PublicCompetitionController::class, 'matches'])->name('pertandingan');
    Route::get('/live', [PublicCompetitionController::class, 'live'])->name('live');
    Route::get('/live/poll', [PublicCompetitionController::class, 'livePayload'])->middleware('throttle:60,1')->name('live.poll');
    Route::get('/klasemen', [PublicCompetitionController::class, 'standings'])->name('klasemen');
    Route::get('/bracket', [PublicCompetitionController::class, 'bracket'])->name('bracket');
    Route::view('/tentang', 'public.about')->name('tentang');
    Route::view('/privasi', 'public.privacy')->name('privacy');

    Route::get('/registrations/competitions/{competition}', TeamRegistrationForm::class)->name('registrations.create');
    Route::post('/registrations/competitions/{competition}', [PublicRegistrationController::class, 'store'])->name('registrations.store');

    Route::get('/pertandingan/{match}', [PublicCompetitionController::class, 'matchDetail'])->name('matches.show');
    Route::get('/tim/{team}', [PublicCompetitionController::class, 'teamDetail'])->name('teams.show');
    Route::get('/tim/{team}/logo', [PublicCompetitionController::class, 'teamLogo'])->name('teams.logo');
    Route::get('/pemain/{player}', [PublicCompetitionController::class, 'playerDetail'])->name('players.show');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->name('internal.')->group(function (): void {
        Route::get('/', InternalDashboardController::class)->middleware('can:platform.dashboard.view')->name('dashboard');
        Route::get('/dashboard', InternalDashboardController::class)->middleware('can:platform.dashboard.view');
        Route::get('/operator', OperatorHomeController::class)->name('operator.home');
        Route::prefix('users')->name('users.')->group(function (): void {
            Route::get('/', [AdminUserController::class, 'index'])->name('index');
            Route::get('/create', [AdminUserController::class, 'create'])->name('create');
            Route::post('/', [AdminUserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [AdminUserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [AdminUserController::class, 'update'])->name('update');
            Route::post('/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('toggle-status');
        });
        Route::prefix('event-assignments')->name('event-assignments.')->group(function (): void {
            Route::get('/', [EventAssignmentController::class, 'index'])->name('index');
            Route::post('/', [EventAssignmentController::class, 'store'])->name('store');
            Route::post('/{assignment}/revoke', [EventAssignmentController::class, 'revoke'])->name('revoke');
        });
        Route::prefix('events/{event}/settings')->name('events.settings.')->group(function (): void {
            Route::get('/', [EventSettingController::class, 'index'])->name('index');
            Route::post('/', [EventSettingController::class, 'update'])->name('update');
        });
        Route::prefix('archives/{resource}/{record}')->name('archives.')->where(['resource' => 'events|competitions', 'record' => '[0-9]+'])->group(function (): void {
            Route::post('/restore', [ArchiveController::class, 'restore'])->name('restore');
            Route::delete('/', [ArchiveController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('masters')->name('masters.')->where(['resource' => 'sports|events|teams|players', 'record' => '[0-9]+'])->group(function (): void {
            Route::get('/events/{record}/poster', [CoreMasterPageController::class, 'eventPoster'])->name('events.poster');
            Route::get('/{resource}', [CoreMasterPageController::class, 'index'])->name('index');
            Route::get('/{resource}/create', [CoreMasterPageController::class, 'form'])->name('create');
            Route::post('/{resource}', [CoreMasterPageController::class, 'store'])->name('store');
            Route::get('/{resource}/{record}/edit', [CoreMasterPageController::class, 'form'])->name('edit');
            Route::put('/{resource}/{record}', [CoreMasterPageController::class, 'update'])->name('update');
            Route::post('/{resource}/{record}/archive', [CoreMasterPageController::class, 'archive'])->name('archive');
        });
        Route::prefix('registration-submissions')->name('registration-submissions.')->group(function (): void {
            Route::get('/', [RegistrationReviewController::class, 'index'])->name('index');
            Route::get('/{submission}', [RegistrationReviewController::class, 'show'])->name('show');
            Route::get('/{submission}/logo', [RegistrationReviewController::class, 'logo'])->name('logo');
            Route::get('/{submission}/players/{player}/{document}', [RegistrationReviewController::class, 'playerDocument'])->whereNumber('player')->where('document', 'photo|ktp')->name('players.document');
            Route::post('/{submission}/approve', [RegistrationReviewController::class, 'approve'])->name('approve');
            Route::post('/{submission}/reject', [RegistrationReviewController::class, 'reject'])->name('reject');
        });
        Route::prefix('core/v1')->name('core.')->group(function (): void {
            Route::get('/{resource}', [CoreMasterController::class, 'index'])->where('resource', 'sports|events|teams|players')->name('index');
            Route::post('/{resource}', [CoreMasterController::class, 'store'])->where('resource', 'sports|events|teams|players')->name('store');
            Route::get('/{resource}/{record}', [CoreMasterController::class, 'show'])->where('resource', 'sports|events|teams|players')->whereNumber('record')->name('show');
            Route::put('/{resource}/{record}', [CoreMasterController::class, 'update'])->where('resource', 'sports|events|teams|players')->whereNumber('record')->name('update');
            Route::post('/{resource}/{record}/archive', [CoreMasterController::class, 'archive'])->where('resource', 'sports|events|teams|players')->whereNumber('record')->name('archive');
        });
        Route::prefix('competitions')->name('competitions.')->group(function (): void {
            Route::get('/', [CompetitionController::class, 'index'])->name('index');
            Route::get('/create', [CompetitionController::class, 'create'])->name('create');
            Route::post('/', [CompetitionController::class, 'store'])->name('store');
            Route::post('/{competition}/archive', [ArchiveController::class, 'archive'])->whereNumber('competition')->name('archive');
            Route::get('/{competition}/edit', [CompetitionController::class, 'edit'])->name('edit');
            Route::put('/{competition}', [CompetitionController::class, 'update'])->name('update');
            Route::get('/{competition}/structure', [CompetitionStructureController::class, 'index'])->name('structure');
            Route::get('/{competition}/rules', [CompetitionRuleSetController::class, 'index'])->name('rules.index');
            Route::post('/{competition}/rules', [CompetitionRuleSetController::class, 'store'])->name('rules.store');
            Route::post('/{competition}/rules/{ruleSet}/activate', [CompetitionRuleSetController::class, 'activate'])->name('rules.activate');
            Route::get('/{competition}/roster', [CompetitionRosterController::class, 'index'])->name('roster.index');
            Route::post('/{competition}/teams', [CompetitionRosterController::class, 'storeTeam'])->name('teams.store');
            Route::put('/{competition}/teams/{teamCompetition}', [CompetitionRosterController::class, 'updateTeam'])->name('teams.update');
            Route::delete('/{competition}/teams/{teamCompetition}', [CompetitionRosterController::class, 'destroyTeam'])->name('teams.destroy');
            Route::get('/{competition}/teams/{teamCompetition}/logo', [CompetitionRosterController::class, 'teamLogo'])->name('teams.logo');
            Route::post('/{competition}/roster', [CompetitionRosterController::class, 'storeRoster'])->name('roster.store');
            Route::put('/{competition}/roster/{roster}', [CompetitionRosterController::class, 'updateRoster'])->name('roster.update');
            Route::get('/{competition}/roster/{roster}/documents/{document}', [CompetitionRosterController::class, 'playerDocument'])->where('document', 'photo|ktp')->name('roster.document');
            Route::post('/{competition}/stages', [CompetitionStructureController::class, 'storeStage'])->name('stages.store');
            Route::put('/{competition}/stages/{stage}', [CompetitionStructureController::class, 'updateStage'])->name('stages.update');
            Route::delete('/{competition}/stages/{stage}', [CompetitionStructureController::class, 'destroyStage'])->name('stages.destroy');
            Route::post('/{competition}/groups', [CompetitionStructureController::class, 'storeGroup'])->name('groups.store');
            Route::put('/{competition}/groups/{group}', [CompetitionStructureController::class, 'updateGroup'])->name('groups.update');
            Route::delete('/{competition}/groups/{group}', [CompetitionStructureController::class, 'destroyGroup'])->name('groups.destroy');
            Route::post('/{competition}/venues', [CompetitionStructureController::class, 'storeVenue'])->name('venues.store');
            Route::put('/{competition}/venues/{competitionVenue}', [CompetitionStructureController::class, 'updateVenue'])->name('venues.update');
            Route::delete('/{competition}/venues/{competitionVenue}', [CompetitionStructureController::class, 'destroyVenue'])->name('venues.destroy');
            Route::post('/{competition}/group-teams', [CompetitionStructureController::class, 'placeTeam'])->name('group-teams.store');
            Route::put('/{competition}/group-teams/{placement}', [CompetitionStructureController::class, 'updatePlacement'])->name('group-teams.update');
            Route::delete('/{competition}/group-teams/{placement}', [CompetitionStructureController::class, 'destroyPlacement'])->name('group-teams.destroy');
            Route::get('/{competition}/matches', [MatchScheduleController::class, 'index'])->name('matches.index');
            Route::post('/{competition}/matches', [MatchScheduleController::class, 'store'])->name('matches.store');
            Route::put('/{competition}/matches/{match}', [MatchScheduleController::class, 'update'])->name('matches.update');
            Route::post('/{competition}/matches/{match}/operators', [MatchScheduleController::class, 'assignOperator'])->name('matches.operators.store');
            Route::post('/{competition}/matches/{match}/operators/{assignment}/revoke', [MatchScheduleController::class, 'revokeOperator'])->name('matches.operators.revoke');
            Route::get('/matches/{match}/lineup', [MatchLineupController::class, 'index'])->name('matches.lineup');
            Route::post('/matches/{match}/lineup', [MatchLineupController::class, 'store'])->name('matches.lineup.store');
            Route::get('/matches/{match}/lineup/export', [MatchLineupController::class, 'export'])->name('matches.lineup.export');
            Route::post('/{competition}/bracket', [MatchScheduleController::class, 'generateBracket'])->name('matches.bracket.store');
            Route::post('/{competition}/bracket-from-standings', [MatchScheduleController::class, 'generateBracketFromStandings'])->name('matches.bracket.standings.store');
            Route::post('/{competition}/round-robin', [MatchScheduleController::class, 'generateRoundRobin'])->name('matches.round-robin.store');
            Route::post('/{competition}/auto-flow', [MatchScheduleController::class, 'generateAutoFlow'])->name('matches.auto-flow.store');
            Route::post('/{competition}/third-place', [MatchScheduleController::class, 'storeThirdPlace'])->name('matches.third-place.store');
        });
        Route::prefix('scores')->name('scores.')->group(function (): void {
            Route::get('/{match}', [MatchScoreController::class, 'show'])->name('show');
            Route::get('/{match}/operator', [MatchSummaryController::class, 'operator'])->name('operator');
            Route::get('/{match}/summary', [MatchSummaryController::class, 'show'])->name('summary.show');
            Route::get('/{match}/summary-pdf', [MatchScoreController::class, 'exportSummaryPdf'])->name('summary.export');
            Route::get('/{match}/summary/state', [MatchSummaryController::class, 'state'])->name('summary.state');
            Route::put('/{match}/summary/metadata', [MatchSummaryController::class, 'updateMetadata'])->name('summary.metadata.update');
            Route::post('/{match}/summary/periods/start', [MatchSummaryController::class, 'startPeriod'])->name('summary.periods.start');
            Route::post('/{match}/summary/periods/end', [MatchSummaryController::class, 'endPeriod'])->name('summary.periods.end');
            Route::post('/{match}/summary/events', [MatchSummaryController::class, 'storeEvent'])->name('summary.events.store');
            Route::post('/{match}/summary/substitutions', [MatchSummaryController::class, 'storeSubstitutions'])->name('summary.substitutions.store');
            Route::post('/{match}/summary/events/{event}/void', [MatchSummaryController::class, 'voidEvent'])->whereNumber('event')->name('summary.events.void');
            Route::post('/{match}/summary/draft', [MatchSummaryController::class, 'refreshDraft'])->name('summary.draft');
            Route::post('/{match}/summary/finalize', [MatchSummaryController::class, 'finalize'])->name('summary.finalize');
            Route::post('/{match}/summary/revise', [MatchSummaryController::class, 'revise'])->name('summary.revise');
            Route::post('/{match}/status', [MatchScoreController::class, 'updateStatus'])->name('status');
            Route::post('/{match}/finalize', [MatchScoreController::class, 'finalize'])->name('finalize');
            Route::post('/matches/{match}/score/finalize', [MatchScoreController::class, 'finalize'])->name('matches.score.finalize');
            Route::post('/matches/{match}/score/finalize-volleyball', [MatchScoreController::class, 'finalizeVolleyball'])->name('matches.score.finalize-volleyball');
            Route::post('/matches/{match}/score/correct', [MatchScoreController::class, 'correct'])->name('matches.score.correct');
            Route::post('/matches/{match}/events', [MatchScoreController::class, 'storeEvent'])->name('matches.events.store');
            Route::post('/matches/{match}/sets', [MatchScoreController::class, 'updateSet'])->name('matches.score.set');
        });
        Route::get('/{path?}', InternalShellController::class)->where('path', '.*')->name('unavailable');
    });
});

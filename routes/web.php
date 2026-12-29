<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\RacketController;
use App\Http\Controllers\StringJobController;

Route::get('/', function () {
    return redirect()->route('leagues.index');
});

Route::post('/internal/restore-from-s3', [ConfigurationController::class, 'restoreFromS3Internal'])->name('internal.restoreFromS3');

Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
Route::get('/players/create', [PlayerController::class, 'create'])->name('players.create');
Route::get('/players/{player}', [PlayerController::class, 'show'])->name('players.show');
Route::post('/players', [PlayerController::class, 'store'])->name('players.store');
Route::get('/players/{player}/head-to-head', [PlayerController::class, 'headToHead'])->name('players.headToHead');
Route::get('/players/{player}/edit', [PlayerController::class, 'edit'])->name('players.edit');
Route::put('/players/{player}', [PlayerController::class, 'update'])->name('players.update');
Route::delete('/players/{player}', [PlayerController::class, 'destroy'])->name('players.destroy');
Route::post('/players/update-utr', [PlayerController::class, 'updateUtrRatings'])->name('players.updateUtr');
Route::post('/players/fetch-missing-utr-ids', [PlayerController::class, 'fetchMissingUtrIds'])->name('players.fetchMissingUtrIds');
Route::get('/players/utr-search-progress', [PlayerController::class, 'getUtrSearchProgress'])->name('players.utrSearchProgress');
Route::get('/players/utr-update-progress', [PlayerController::class, 'getUtrUpdateProgress'])->name('players.utrUpdateProgress');
Route::post('/players/{player}/update-utr', [PlayerController::class, 'updateUtr'])->name('players.updateUtrSingle');
Route::post('/players/{player}/search-utr-id', [PlayerController::class, 'searchUtrId'])->name('players.searchUtrId');
Route::post('/players/{player}/sync-tr-profile', [PlayerController::class, 'syncTrProfile'])->name('players.syncTrProfile');

Route::resource('teams', TeamController::class);
Route::post('/teams/{team}/add-player', [TeamController::class, 'addPlayer'])->name('teams.addPlayer');
Route::delete('/teams/{team}/remove-player/{player}', [TeamController::class, 'removePlayer'])->name('teams.removePlayer');
Route::post('/teams/{team}/update-utr', [TeamController::class, 'updateUtr'])->name('teams.updateUtr');
Route::post('/teams/{team}/find-missing-utr-ids', [TeamController::class, 'findMissingUtrIds'])->name('teams.findMissingUtrIds');
Route::post('/teams/{team}/players/{player}/set-utr-data', [TeamController::class, 'setPlayerUtrData'])->name('teams.setPlayerUtrData');
Route::post('/teams/create-from-usta', [TeamController::class, 'createFromUstaLink'])->name('teams.createFromUstaLink');
Route::get('/teams/usta-creation-progress', [TeamController::class, 'getUstaCreationProgress'])->name('teams.ustaCreationProgress');
Route::post('/teams/create-from-tennis-record', [TeamController::class, 'createFromTennisRecordLink'])->name('teams.createFromTennisRecord');
Route::get('/teams/tennis-record-creation-progress', [TeamController::class, 'getTennisRecordCreationProgress'])->name('teams.tennisRecordCreationProgress');
Route::post('/teams/{team}/sync-from-tennis-record', [TeamController::class, 'syncFromTennisRecord'])->name('teams.syncFromTennisRecord');
Route::get('/teams/tennis-record-sync-progress', [TeamController::class, 'getTennisRecordSyncProgress'])->name('teams.tennisRecordSyncProgress');
Route::post('/teams/{team}/sync-team-matches', [TeamController::class, 'syncTeamMatches'])->name('teams.syncTeamMatches');
Route::post('/teams/{team}/sync-match-details', [TeamController::class, 'syncMatchDetails'])->name('teams.syncMatchDetails');
Route::post('/teams/{team}/sync-tr-profiles', [TeamController::class, 'syncTrProfiles'])->name('teams.syncTrProfiles');
Route::get('/config', function () {
    return redirect()->route('configurations.index');
});
Route::post('/configurations/backup-database', [ConfigurationController::class, 'backupDatabase'])->name('configurations.backupDatabase');
Route::post('/configurations/list-backups', [ConfigurationController::class, 'listBackups'])->name('configurations.listBackups');
Route::post('/configurations/restore-database', [ConfigurationController::class, 'restoreDatabase'])->name('configurations.restoreDatabase');
Route::delete('/configurations/delete-backup', [ConfigurationController::class, 'deleteBackup'])->name('configurations.deleteBackup');
Route::resource('configurations', ConfigurationController::class);
Route::resource('leagues', LeagueController::class);
Route::post('/leagues/{league}/add-teams', [LeagueController::class, 'addTeams'])->name('leagues.addTeams');
Route::delete('/leagues/{league}/remove-team/{team}', [LeagueController::class, 'removeTeam'])->name('leagues.removeTeam');
Route::post('/leagues/{league}/update-utr', [LeagueController::class, 'updateUtr'])->name('leagues.updateUtr');
Route::post('/leagues/{league}/create-teams-from-league', [LeagueController::class, 'createTeamsFromLeague'])->name('leagues.createTeamsFromLeague');
Route::get('/leagues/league-creation-progress', [LeagueController::class, 'getLeagueCreationProgress'])->name('leagues.leagueCreationProgress');
Route::post('/leagues/{league}/teams/{team}/find-missing-utr-ids', [LeagueController::class, 'findMissingUtrIdsForTeam'])->name('leagues.findMissingUtrIdsForTeam');
Route::post('/players/{player}/set-utr-data', [LeagueController::class, 'setPlayerUtrData'])->name('leagues.setPlayerUtrData');
Route::post('/leagues/{league}/sync-all-teams', [LeagueController::class, 'syncAllTeamsFromTennisRecord'])->name('leagues.syncAllTeams');
Route::post('/leagues/{league}/sync-tr-profiles', [LeagueController::class, 'syncTrProfiles'])->name('leagues.syncTrProfiles');
Route::get('/leagues/tr-sync-progress', [LeagueController::class, 'getTrSyncProgress'])->name('leagues.trSyncProgress');
Route::post('/leagues/{league}/sync-team-matches', [LeagueController::class, 'syncTeamMatches'])->name('leagues.syncTeamMatches');
Route::post('/leagues/{league}/sync-match-details', [LeagueController::class, 'syncMatchDetails'])->name('leagues.syncMatchDetails');
Route::post('/leagues/{league}/update-league', [LeagueController::class, 'updateLeague'])->name('leagues.updateLeague');
Route::post('/leagues/{league}/toggle-daily-update', [LeagueController::class, 'toggleDailyUpdate'])->name('leagues.toggleDailyUpdate');
Route::post('/leagues/{league}/update-daily-time', [LeagueController::class, 'updateDailyTime'])->name('leagues.updateDailyTime');
Route::get('/leagues/{league}/court-results/{type}/{number}', [LeagueController::class, 'courtResults'])->name('leagues.courtResults');

Route::get('/tennis-matches/{match}', [\App\Http\Controllers\TennisMatchController::class, 'show'])->name('tennis-matches.show');
Route::get('/tennis-matches/{match}/calendar.ics', [\App\Http\Controllers\TennisMatchController::class, 'calendar'])->name('tennis-matches.calendar');
Route::get('/tennis-matches/{match}/edit', [\App\Http\Controllers\TennisMatchController::class, 'edit'])->name('tennis-matches.edit');
Route::put('/tennis-matches/{match}', [\App\Http\Controllers\TennisMatchController::class, 'update'])->name('tennis-matches.update');
Route::delete('/tennis-matches/{match}', [\App\Http\Controllers\TennisMatchController::class, 'destroy'])->name('tennis-matches.destroy');
Route::post('/tennis-matches/{match}/availability', [\App\Http\Controllers\TennisMatchController::class, 'setAvailability'])->name('tennis-matches.setAvailability');
Route::post('/tennis-matches/{match}/update-score', [\App\Http\Controllers\TennisMatchController::class, 'updateScore'])->name('tennis-matches.updateScore');
Route::post('/tennis-matches/{match}/sync-from-tennis-record', [\App\Http\Controllers\TennisMatchController::class, 'syncFromTennisRecord'])->name('tennis-matches.syncFromTennisRecord');

Route::resource('rackets', RacketController::class);
Route::get('/rackets/{racket}/string-jobs/create', [StringJobController::class, 'create'])->name('rackets.string-jobs.create');
Route::post('/rackets/{racket}/string-jobs', [StringJobController::class, 'store'])->name('rackets.string-jobs.store');
Route::get('/string-jobs/{stringJob}/edit', [StringJobController::class, 'edit'])->name('string-jobs.edit');
Route::put('/string-jobs/{stringJob}', [StringJobController::class, 'update'])->name('string-jobs.update');
Route::delete('/string-jobs/{stringJob}', [StringJobController::class, 'destroy'])->name('string-jobs.destroy');
Route::post('/string-jobs/{stringJob}/set-current', [StringJobController::class, 'setCurrent'])->name('string-jobs.setCurrent');
Route::post('/string-jobs/{stringJob}/add-time', [StringJobController::class, 'addTime'])->name('string-jobs.addTime');

Route::delete('/courts/{court}', [\App\Http\Controllers\CourtController::class, 'destroy'])->name('courts.destroy');

Route::resource('tournaments', TournamentController::class);
Route::post('/tournaments/{tournament}/add-player', [TournamentController::class, 'addPlayer'])->name('tournaments.addPlayer');
Route::delete('/tournaments/{tournament}/remove-player/{player}', [TournamentController::class, 'removePlayer'])->name('tournaments.removePlayer');
Route::post('/tournaments/{tournament}/sync-utr', [TournamentController::class, 'syncFromUtr'])->name('tournaments.syncFromUtr');
Route::post('/tournaments/create-from-utr', [TournamentController::class, 'createFromUtrLink'])->name('tournaments.createFromUtrLink');
Route::post('/tournaments/create-from-usta', [TournamentController::class, 'createFromUstaLink'])->name('tournaments.createFromUstaLink');
Route::post('/tournaments/{tournament}/find-missing-utr-ids', [TournamentController::class, 'findMissingUtrIds'])->name('tournaments.findMissingUtrIds');
Route::post('/tournaments/{tournament}/import-usta-players', [TournamentController::class, 'importUstaPlayers'])->name('tournaments.importUstaPlayers');

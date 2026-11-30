import assert from 'node:assert/strict';
import test from 'node:test';
import { mkdtemp, stat, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { psnGame, xboxGames, resolvePsnOnlineId, resolveXboxGamertag, writePrivateJson } from './sync.mjs';

test('PlayStation converts earned trophies with IDs, dates and rarity', () => {
    const title = {
        npCommunicationId: 'NPWR12345_00',
        trophyTitleName: 'Sample game',
        trophyTitleIconUrl: 'https://example.com/image.jpg',
        lastUpdatedDateTime: '2026-11-20T13:00:00Z',
    };
    const game = psnGame(
        title,
        [
            { trophyId: 1, trophyName: 'First', trophyEarnedRate: '4.3' },
            { trophyId: 2, trophyName: 'Second', trophyEarnedRate: '20' },
        ],
        [
            { trophyId: 1, earned: true, earnedDateTime: '2026-11-20T13:00:00Z' },
            { trophyId: 2, earned: false },
        ],
        'account-123',
    );

    assert.equal(game.id, 'NPWR12345_00');
    assert.equal(game.total, 2);
    assert.equal(game.source_account_id, 'account-123');
    assert.deepEqual(game.achievements, [
        { id: '1', name: 'First', unlocked_at: '2026-11-20T13:00:00.000Z', rarity_percentage: 4.3 },
    ]);
});

test('Xbox converts completed achievements and deduplicates titles', () => {
    const games = xboxGames([
        {
            id: '1',
            titleAssociations: [{ id: 556, name: 'Sample game' }],
            name: 'One',
            progressState: 'Achieved',
            progression: { timeUnlocked: '2026-11-20T08:00:00.0000000Z' },
        },
        {
            id: '2',
            titleAssociations: [{ id: 556, name: 'Sample game' }],
            name: 'Two',
            progressState: 'NotStarted',
        },
        {
            id: '1',
            titleAssociations: [{ id: 556, name: 'Sample game' }],
            name: 'Duplicate page entry',
            progressState: 'Achieved',
        },
    ]);

    assert.equal(games.length, 1);
    assert.equal(games[0].id, '556');
    assert.equal(games[0].total, 2);
    assert.deepEqual(games[0].achievements, [
        { id: '1', name: 'One', unlocked_at: '2026-11-20T08:00:00.000Z' },
    ]);
});

test('Xbox preserves older unlocks without a timestamp for lifetime counts', () => {
    const games = xboxGames([
        {
            id: '56',
            titleAssociations: [{ id: '123', name: 'Legacy game' }],
            progressState: 'Achieved',
            name: 'Undated achievement',
        },
    ]);

    assert.deepEqual(games[0].achievements, [{ id: '56', name: 'Undated achievement' }]);
});

test('PlayStation Online ID lookup requires an exact match', async () => {
    const psn = {
        makeUniversalSearch: async () => ({
            domainResponses: [{ results: [
                { socialMetadata: { onlineId: 'Player-123', accountId: '7654321' } },
                { socialMetadata: { onlineId: 'Player-123-Clone', accountId: '9999999' } },
            ] }],
        }),
    };

    assert.equal(await resolvePsnOnlineId(psn, {}, 'player-123'), '7654321');
    await assert.rejects(() => resolvePsnOnlineId(psn, {}, 'unknown'), /Cannot resolve PSN/);
});

test('PlayStation uses the authenticated account for Online ID me without searching', async () => {
    const psn = {
        makeUniversalSearch: () => {
            throw new Error('Search must not run for me.');
        },
    };

    assert.equal(await resolvePsnOnlineId(psn, {}, 'me'), 'me');
    assert.equal(await resolvePsnOnlineId(psn, {}, 'ME'), 'me');
});

test('Xbox gamertag lookup rejects fuzzy matches', async () => {
    const request = async () => ({
        ok: true,
        json: async () => ({ code: 200, content: {
            people: [
                { gamertag: 'PlayerABC', xuid: '2533274792093122' },
                { gamertag: 'Player', xuid: '2533274792093123' },
            ],
        } }),
    });

    assert.equal(await resolveXboxGamertag('player', 'test-key', request), '2533274792093123');
    await assert.rejects(() => resolveXboxGamertag('NoMatch', 'test-key', request), /exact XUID/);
});

test('console imports are group-readable but PSN tokens remain private', async () => {
    const directory = await mkdtemp(join(tmpdir(), 'achievement-battle-import-'));

    try {
        const importPath = join(directory, 'import', 'console-achievements.json');
        const tokenPath = join(directory, 'import', 'psn-tokens.json');
        await writePrivateJson(importPath, { peter: {} }, 0o640);
        await writePrivateJson(tokenPath, { refreshToken: 'example' });

        assert.equal((await stat(importPath)).mode & 0o777, 0o640);
        assert.equal((await stat(tokenPath)).mode & 0o777, 0o600);
    } finally {
        await rm(directory, { recursive: true, force: true });
    }
});

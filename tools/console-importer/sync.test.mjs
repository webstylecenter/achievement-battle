import assert from 'node:assert/strict';
import test from 'node:test';
import { mkdtemp, stat, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { psnGame, resolvePsnOnlineId, preparePlayStationImport, writePrivateJson } from './sync.mjs';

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
            { trophyId: 1, trophyName: 'First', trophyDetail: 'Finish the tutorial', trophyIconUrl: 'https://example.com/trophy.png', trophyEarnedRate: '4.3' },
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
        { id: '1', name: 'First', description: 'Finish the tutorial', image: 'https://example.com/trophy.png', unlocked_at: '2026-11-20T13:00:00.000Z', rarity_percentage: 4.3 },
    ]);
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

test('legacy imports retain PlayStation data but drop Xbox and keep sync timestamps', () => {
    const current = {
        peter: {
            playstation: [{ id: 'existing', achievements: [] }],
            xbox: [{ id: 'old-xbox' }],
        },
        florian: { xbox: [] },
        _sync: { playstation: { peter: '2026-12-10T12:00:00.000Z' } },
    };

    const next = preparePlayStationImport(current);

    assert.deepEqual(next.peter.playstation, current.peter.playstation);
    assert.deepEqual(next.florian, {});
    assert.deepEqual(next._sync.playstation, current._sync.playstation);
    assert.equal('xbox' in next.peter, false);
});

test('older PlayStation imports without sync metadata are accepted', () => {
    const next = preparePlayStationImport({
        peter: { playstation: [{ id: 'legacy', achievements: [] }] },
    });

    assert.equal(next.peter.playstation[0].id, 'legacy');
    assert.deepEqual(next._sync.playstation, {});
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

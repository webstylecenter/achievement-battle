import { randomBytes } from 'node:crypto';
import { readFile, mkdir, open, rename, unlink } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const outputPath = resolve(root, 'var/import/console-achievements.json');
const tokenPath = resolve(root, 'var/import/psn-tokens.json');
const players = Object.keys(process.env)
    .map(name => /^PSN_([A-Z][A-Z0-9_]*)_(?:ACCOUNT|ONLINE)_ID$/.exec(name)?.[1]?.toLowerCase())
    .filter(Boolean);

function required(value, label) {
    if (typeof value !== 'string' || value.trim() === '') {
        throw new Error(label + ' must be configured.');
    }

    return value.trim();
}

function validIsoDate(value) {
    if (typeof value !== 'string' || !/(Z|[+-]\d{2}:\d{2})$/i.test(value)) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date.toISOString();
}

function percentage(value) {
    const number = Number(value);

    return value !== undefined && value !== null && value !== '' && Number.isFinite(number)
        && number >= 0 && number <= 100
        ? number
        : null;
}

async function readJson(path, fallback) {
    try {
        return JSON.parse(await readFile(path, 'utf8'));
    } catch (error) {
        if (error.code === 'ENOENT') {
            return fallback;
        }

        throw error;
    }
}

export async function writePrivateJson(path, data, mode = 0o600) {
    await mkdir(dirname(path), { recursive: true, mode: 0o750 });
    const temporary = path + '.' + randomBytes(8).toString('hex') + '.tmp';
    const handle = await open(temporary, 'wx', mode);

    try {
        await handle.writeFile(JSON.stringify(data, null, 2) + '\n');
        await handle.chmod(mode);
    } finally {
        await handle.close();
    }

    try {
        await rename(temporary, path);
    } catch (error) {
        await unlink(temporary);
        throw error;
    }
}

async function pause() {
    await new Promise((done) => setTimeout(done, Math.max(0, Number(process.env.CONSOLE_IMPORT_DELAY_MS ?? 350))));
}

async function psnAuthorization(psn) {
    const saved = await readJson(tokenPath, {});
    let tokens;

    if (typeof saved.refreshToken === 'string') {
        try {
            tokens = await psn.exchangeRefreshTokenForAuthTokens(saved.refreshToken);
        } catch {
            // The refresh token may be expired or revoked; NPSSO can bootstrap again.
        }
    }

    if (!tokens) {
        const npsso = required(process.env.PSN_NPSSO, 'PSN_NPSSO');
        const code = await psn.exchangeNpssoForAccessCode(npsso);
        tokens = await psn.exchangeAccessCodeForAuthTokens(code);
    }

    if (!tokens?.accessToken || !tokens?.refreshToken) {
        throw new Error('PSN did not return valid access and refresh tokens.');
    }

    await writePrivateJson(tokenPath, { refreshToken: tokens.refreshToken });

    return { accessToken: tokens.accessToken };
}

async function psnPages(getPage) {
    const items = [];
    let offset = 0;

    for (;;) {
        const response = await getPage(offset);

        if (!response || !Array.isArray(response.trophies)) {
            throw new Error('Unexpected PSN trophy response.');
        }

        items.push(...response.trophies);
        const total = response.totalItemCount;

        if (!Number.isInteger(total)) {
            throw new Error('PSN omitted trophy pagination metadata.');
        }

        if (response.trophies.length === 0 || items.length >= total) {
            if (Number.isInteger(total) && items.length < total) {
                throw new Error('PSN returned an incomplete trophy list.');
            }

            return items;
        }

        offset += response.trophies.length;
        await pause();
    }
}

export function psnGame(title, trophies, earned, accountId = '') {
    if (!title || typeof title.npCommunicationId !== 'string') {
        throw new Error('PSN title has no communication ID.');
    }

    const earnedById = new Map(earned.map((trophy) => [String(trophy.trophyId), trophy]));
    const achievements = [];

    for (const trophy of trophies) {
        const unlocked = earnedById.get(String(trophy.trophyId));

        if (unlocked?.earned !== true) {
            continue;
        }

        const row = {
            id: String(trophy.trophyId),
            name: trophy.trophyName || 'Unnamed trophy',
            description: trophy.trophyDetail ?? '',
            image: trophy.trophyIconUrl ?? '',
        };
        const unlockedAt = validIsoDate(unlocked.earnedDateTime);

        if (unlockedAt !== null) {
            row.unlocked_at = unlockedAt;
        }

        const rarity = percentage(trophy.trophyEarnedRate);

        if (rarity !== null) {
            row.rarity_percentage = rarity;
        }

        achievements.push(row);
    }

    return {
        id: title.npCommunicationId,
        name: title.trophyTitleName || title.npCommunicationId,
        image: title.trophyTitleIconUrl ?? '',
        total: trophies.length,
        source_updated_at: title.lastUpdatedDateTime ?? null,
        source_account_id: accountId,
        achievements,
    };
}

export async function resolvePsnOnlineId(psn, authorization, onlineId) {
    if (onlineId.toLowerCase() === 'me') {
        return 'me';
    }

    const response = await psn.makeUniversalSearch(authorization, onlineId, 'SocialAllAccounts');
    const results = (response.domainResponses ?? []).flatMap((domain) => domain.results ?? []);
    const match = results.find((result) => (
        typeof result.socialMetadata?.onlineId === 'string'
        && result.socialMetadata.onlineId.toLowerCase() === onlineId.toLowerCase()
    ));
    const accountId = match?.socialMetadata?.accountId;

    if (typeof accountId !== 'string' || !/^\d+$/.test(accountId)) {
        throw new Error('Cannot resolve PSN Online ID ' + onlineId + '. Use a numeric account ID or "me".');
    }

    return accountId;
}

async function psnTitles(psn, authorization, accountId) {
    const titles = [];

    for (let offset = 0; ; offset += 800) {
        const response = await psn.getUserTitles(authorization, accountId, { limit: 800, offset });

        if (!response || !Array.isArray(response.trophyTitles)) {
            throw new Error('Unexpected PSN title list response.');
        }

        titles.push(...response.trophyTitles);

        if (titles.length >= response.totalItemCount || response.trophyTitles.length < 800) {
            if (Number.isInteger(response.totalItemCount) && titles.length < response.totalItemCount) {
                throw new Error('Incomplete PSN title list.');
            }

            return titles;
        }

        await pause();
    }
}

async function importPsn(psn, authorization, accountId, previous) {
    const titles = await psnTitles(psn, authorization, accountId);
    const cached = new Map(previous.map((game) => [game.id, game]));
    const games = [];

    for (const [index, title] of titles.entries()) {
        const old = cached.get(title.npCommunicationId);

        if (
            old
            && old.source_account_id === accountId
            && old.source_updated_at
            && old.source_updated_at === title.lastUpdatedDateTime
            && Array.isArray(old.achievements)
            && old.achievements.every((achievement) => typeof achievement.description === 'string')
            && Number.isInteger(old.total)
        ) {
            games.push(old);
            continue;
        }

        const options = title.trophyTitlePlatform?.includes('PS5') ? {} : { npServiceName: 'trophy' };
        const trophyId = title.npCommunicationId;
        const trophies = await psnPages((offset) => psn.getTitleTrophies(
            authorization, trophyId, 'all', { ...options, limit: 100, offset },
        ));
        await pause();
        const earned = await psnPages((offset) => psn.getUserTrophiesEarnedForTitle(
            authorization, accountId, trophyId, 'all', { ...options, limit: 100, offset },
        ));

        games.push(psnGame(title, trophies, earned, accountId));
        console.log('PSN ' + accountId + ': ' + (index + 1) + '/' + titles.length + ' titles');
        await pause();
    }

    return games;
}

export function preparePlayStationImport(current) {
    if (!current || typeof current !== 'object' || Array.isArray(current)) {
        throw new Error('Existing console import is malformed. Not overwriting it.');
    }

    const next = {
        _sync: {
            playstation: {
                ...(current._sync?.playstation ?? {}),
            },
        },
    };

    for (const key of new Set([...players, ...Object.keys(current)])) {
        if (!/^[a-z][a-z0-9_]*$/.test(key)) continue;
        next[key] = {};

        if (Array.isArray(current[key]?.playstation)) {
            next[key].playstation = current[key].playstation;
        }
    }

    return next;
}

export async function sync(importPsnAccount = importPsn) {
    const current = await readJson(outputPath, {});
    const next = preparePlayStationImport(current);
    const accounts = [...new Set(players)].filter((key) => (
        process.env['PSN_' + key.toUpperCase() + '_ACCOUNT_ID']
        || process.env['PSN_' + key.toUpperCase() + '_ONLINE_ID']
    ));

    if (accounts.length === 0) {
        throw new Error('No PlayStation accounts configured. Set PSN_*_ONLINE_ID or PSN_*_ACCOUNT_ID.');
    }

    const psn = await import('psn-api');
    const authorization = await psnAuthorization(psn);

    for (const key of accounts) {
        const supplied = process.env['PSN_' + key.toUpperCase() + '_ACCOUNT_ID'];
        const accountId = supplied
            ? required(supplied, key + ' PSN account ID')
            : await resolvePsnOnlineId(
                psn,
                authorization,
                required(process.env['PSN_' + key.toUpperCase() + '_ONLINE_ID'], key + ' PSN Online ID'),
            );
        const previous = Array.isArray(current[key]?.playstation) ? current[key].playstation : [];
        next[key].playstation = await importPsnAccount(psn, authorization, accountId, previous);
        next._sync.playstation[key] = new Date().toISOString();
        console.log('PSN ' + key + ': imported ' + next[key].playstation.length + ' games.');
    }

    // Only successful PSN imports are published. Old Xbox data is deliberately not copied.
    await writePrivateJson(outputPath, next, 0o640);
    console.log('PlayStation import saved. The dashboard will use it on the next request.');
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
    sync().catch((error) => {
        const secrets = [process.env.PSN_NPSSO]
            .filter((secret) => typeof secret === 'string' && secret.length > 0);
        let message = error instanceof Error ? error.message : String(error);

        for (const secret of secrets) {
            message = message.replaceAll(secret, '[REDACTED]');
        }

        console.error('Console sync failed; previous import retained: ' + message);
        process.exitCode = 1;
    });
}

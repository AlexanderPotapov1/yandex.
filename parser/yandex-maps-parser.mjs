import { chromium } from 'playwright';

const url = process.argv[2];
const maxReviewsArg = Number(process.argv[3] || process.env.YANDEX_PARSER_MAX_REVIEWS || 700);
const maxReviews = Number.isFinite(maxReviewsArg) ? Math.min(Math.max(maxReviewsArg, 1), 700) : 700;
const timeoutEnv = Number(process.env.YANDEX_PARSER_TIMEOUT || 120);
const timeout = timeoutEnv < 1000 ? timeoutEnv * 1000 : timeoutEnv;

if (!url) {
    console.error('URL is required');
    process.exit(1);
}

function fail(message) {
    console.error(message);
    process.exit(1);
}

function clean(value) {
    return String(value || '').replace(/\s+/g, ' ').trim();
}

function toNumber(value) {
    const normalized = clean(value).replace(',', '.').replace(/[^\d.]/g, '');
    const parsed = Number(normalized);
    return Number.isFinite(parsed) ? parsed : null;
}

function extractFirstMatch(text, patterns) {
    for (const pattern of patterns) {
        const match = text.match(pattern);
        if (match?.[1]) {
            return clean(match[1]);
        }
    }

    return null;
}

async function clickIfVisible(page, selectors) {
    for (const selector of selectors) {
        const locator = page.locator(selector).first();
        if (await locator.count().catch(() => 0)) {
            await locator.click({ timeout: 1500 }).catch(() => {});
            return true;
        }
    }

    return false;
}

async function openReviewsSection(page) {
    const selectors = [
        'button:has-text("Отзывы")',
        '[role="button"]:has-text("Отзывы")',
        'a:has-text("Отзывы")',
    ];

    await clickIfVisible(page, selectors);
    await page.waitForTimeout(1000);
}

function parseReviewText(text) {
    const lines = clean(text).split(' ');
    return lines.join(' ');
}

async function collectReviews(page, limit) {
    const collected = new Map();
    const selectors = [
        '[data-entity="review"]',
        '[data-testid*="review"]',
        '[class*="review"]',
    ];

    let stagnantRounds = 0;
    let lastCount = 0;

    for (let iteration = 0; iteration < 40 && collected.size < limit; iteration += 1) {
        for (const selector of selectors) {
            const nodes = page.locator(selector);
            const count = Math.min(await nodes.count().catch(() => 0), 120);

            for (let index = 0; index < count && collected.size < limit; index += 1) {
                const node = nodes.nth(index);
                const text = clean(await node.innerText().catch(() => ''));

                if (!text || text.length < 20) {
                    continue;
                }

                const author =
                    clean(await node.locator('[class*="author"], [data-testid*="author"]').first().innerText().catch(() => '')) ||
                    extractFirstMatch(text, [/^([^\n]+)\n/, /Автор[:\s]+([^\n]+)/i]);
                const reviewedAt = extractFirstMatch(text, [/\b(\d{2}\.\d{2}\.\d{4})\b/, /\b(\d{4}-\d{2}-\d{2})\b/]);
                const rating = toNumber(
                    clean(await node.locator('[aria-label*="из 5"], [class*="rating"]').first().innerText().catch(() => '')) ||
                        extractFirstMatch(text, [/\b([1-5])\b/])
                );

                const hashSource = [author || '', reviewedAt || '', rating || '', text.toLowerCase()].join('|');
                if (collected.has(hashSource)) {
                    continue;
                }

                collected.set(hashSource, {
                    externalId: await node.getAttribute('data-id').catch(() => null),
                    author: author || null,
                    reviewedAt: reviewedAt || null,
                    text: parseReviewText(text),
                    rating: rating || null,
                });
            }
        }

        if (collected.size === lastCount) {
            stagnantRounds += 1;
        } else {
            stagnantRounds = 0;
            lastCount = collected.size;
        }

        if (stagnantRounds >= 2) {
            break;
        }

        await page.mouse.wheel(0, 1600).catch(() => {});
        await page.waitForTimeout(800);
    }

    return Array.from(collected.values()).slice(0, limit);
}

async function extractState(page) {
    const scripts = await page.locator('script').evaluateAll((nodes) =>
        nodes.map((node) => node.textContent || '').filter(Boolean)
    );

    for (const script of scripts) {
        const nextDataMatch = script.match(/<script[^>]*id="__NEXT_DATA__"[^>]*>([\s\S]*?)<\/script>/);
        if (nextDataMatch?.[1]) {
            try {
                return JSON.parse(nextDataMatch[1]);
            } catch {
                // ignore
            }
        }

        if (script.includes('__INITIAL_STATE__')) {
            const match = script.match(/__INITIAL_STATE__\s*=\s*(\{.*\});?/s);
            if (match?.[1]) {
                try {
                    return JSON.parse(match[1]);
                } catch {
                    // ignore malformed inline JSON
                }
            }
        }
    }

    return null;
}

function pickTitle(state, fallbackText) {
    return (
        state?.organization?.name ||
        state?.org?.name ||
        state?.result?.item?.name ||
        extractFirstMatch(fallbackText, [/^(.+?)\s+[·•|]/m]) ||
        null
    );
}

function pickRating(text) {
    return toNumber(
        extractFirstMatch(text, [
            /([0-5](?:[.,]\d)?)\s*из\s*5/i,
            /рейтинг[:\s]+([0-5](?:[.,]\d)?)/i,
        ]) || ''
    );
}

function pickCount(text, patterns) {
    const raw = extractFirstMatch(text, patterns);
    if (!raw) {
        return null;
    }

    const value = Number(raw.replace(/\s+/g, ''));
    return Number.isFinite(value) ? value : null;
}

const browser = await chromium.launch({ headless: true });

try {
    const page = await browser.newPage({
        viewport: { width: 1440, height: 1800 },
        locale: 'ru-RU',
    });

    await page.goto(url, { waitUntil: 'domcontentloaded', timeout });
    await page.waitForLoadState('networkidle', { timeout: Math.min(timeout, 30000) }).catch(() => {});
    await page.waitForTimeout(1500);

    const bodyText = clean(await page.locator('body').innerText().catch(() => ''));
    if (!bodyText) {
        fail('Empty page body received from Yandex Maps.');
    }

    await openReviewsSection(page);

    const state = await extractState(page);
    const title = pickTitle(state, bodyText);
    const rating = pickRating(bodyText);
    const ratingsCount = pickCount(bodyText, [ /([\d\s]+)\s*оценк/i, /([\d\s]+)\s*ratings?/i ]);
    const reviewsCount = pickCount(bodyText, [ /([\d\s]+)\s*отзыв/i, /([\d\s]+)\s*reviews?/i ]);

    if (!title) {
        fail('Unable to detect organization title. Yandex Maps layout may have changed.');
    }

    const reviews = await collectReviews(page, maxReviews);
    if (!reviews.length) {
        fail('Unable to collect reviews. Review selectors may have changed or content did not load.');
    }

    const output = {
        title,
        rating: Number.isFinite(rating) ? rating : null,
        ratingsCount: Number.isFinite(ratingsCount) ? ratingsCount : 0,
        reviewsCount: Number.isFinite(reviewsCount) ? reviewsCount : reviews.length,
        reviews,
    };

    process.stdout.write(JSON.stringify(output));
} catch (error) {
    fail(error?.stack || error?.message || String(error));
} finally {
    await browser.close().catch(() => {});
}

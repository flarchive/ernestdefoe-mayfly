import { test } from 'node:test';
import assert from 'node:assert/strict';
import { deadline, expired, remaining, nextTick } from '../src/forum/time.ts';

const now = Date.parse('2026-11-28T12:00:00Z');
const at = (s: number) => new Date(now + s * 1000).toISOString();

test('a message without a timer never expires', () => {
  assert.equal(deadline({ seconds: null, endsAt: at(10), maxAt: at(10) }), null);
  assert.equal(expired({ seconds: 0, endsAt: at(-10), maxAt: at(-10) }, now), false);
});

test('waiting to be read: no deadline, but the cap still applies', () => {
  assert.equal(deadline({ seconds: 300, endsAt: null, maxAt: at(600) }), null);
  assert.equal(expired({ seconds: 300, endsAt: null, maxAt: at(600) }, now), false);
  assert.equal(expired({ seconds: 300, endsAt: null, maxAt: at(-1) }, now), true);
});

test('the countdown or the cap, whichever comes first', () => {
  assert.equal(deadline({ seconds: 300, endsAt: at(300), maxAt: at(100) }), now + 100000);
  assert.equal(expired({ seconds: 300, endsAt: at(0), maxAt: at(100) }, now), true);
});

test('remaining time as the clock shows it', () => {
  assert.deepEqual(remaining(2 * 86400000), { unit: 'days', count: 2 });
  assert.deepEqual(remaining(5 * 3600000 + 5), { unit: 'hours', count: 5 });
  assert.deepEqual(remaining(90000), { unit: 'minutes', count: 2 });
  assert.deepEqual(remaining(3599000), { unit: 'hours', count: 1 });
  assert.deepEqual(remaining(3539000), { unit: 'minutes', count: 59 });
  assert.equal((remaining(42000) as { clock: string }).clock, '0:42');
  assert.equal((remaining(60000) as { clock: string }).clock, '1:00');
  assert.equal((remaining(0) as { clock: string }).clock, '0:00');
});

test('ticks every second only in the last minute', () => {
  assert.equal(nextTick([now + 30000], now), 1000);
  assert.equal(nextTick([now + 70000], now), 10000);
  assert.equal(nextTick([now + 3600000], now), 15000);
  assert.equal(nextTick([], now), 15000);
});

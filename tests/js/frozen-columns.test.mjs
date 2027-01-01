import assert from 'node:assert/strict';
import test from 'node:test';
import { columnsThatFit } from '../../resources/js/frozen-columns.js';

test('freezes what was asked for when there is room', () => {
    assert.equal(columnsThatFit(2, [200, 120, 120, 300], 900, 40), 2);
    assert.equal(columnsThatFit(3, [160, 120, 120, 300, 300], 1000, 40), 3);
});

test('always keeps the first, and leaves at least half the box to scroll', () => {
    assert.equal(columnsThatFit(3, [400, 200, 200, 300], 700), 1);
    assert.equal(columnsThatFit(3, [200, 140, 200, 300], 700), 2);
});

test('leaves the last column free', () => {
    assert.equal(columnsThatFit(3, [50, 50], 900), 1);
});

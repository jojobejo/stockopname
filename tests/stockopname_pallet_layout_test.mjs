import assert from 'node:assert/strict';
import { boxPositions, validQuantity } from '../assets/js/stockopname-pallet-layout.js';

for (const value of ['', ' ', '0', '-1', '501', '1.5', 'abc', 'Infinity', 'NaN']) assert.equal(validQuantity(value), null, value);
for (const count of [1, 5, 15, 16, 30, 60, 500]) {
    assert.equal(validQuantity(String(count)), count);
    const positions = boxPositions(count);
    assert.equal(positions.length, count);
    assert.equal(new Set(positions.map(p => `${p.x},${p.y},${p.z}`)).size, count, 'No overlapping box positions');
    assert.equal(new Set(positions.map(p => p.y)).size, Math.ceil(count / 15), 'Correct layers');
    assert.ok(positions.every(p => Math.abs(p.x) < 2.1 && Math.abs(p.z) < 1.2 && p.y > 0.42));
}
assert.throws(() => boxPositions(501), RangeError);
assert.throws(() => boxPositions(0), RangeError);
console.log('PASS quantities, exact counts, non-overlapping positions, pallet bounds, partial layers and 500-box limit');

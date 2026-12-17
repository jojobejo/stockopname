export const MAX_BOXES = 500;
export const COLUMNS = 5;
export const ROWS = 3;
export const BOX_WIDTH = 0.94;
export const BOX_DEPTH = 1.08;
export const BOX_HEIGHT = 0.78;
export function validQuantity(value) {
    const text = String(value).trim();
    const number = Number(text);
    return text !== '' && Number.isInteger(number) && number >= 1 && number <= MAX_BOXES ? number : null;
}
export function boxPositions(quantity) {
    if (validQuantity(quantity) === null) throw new RangeError('Jumlah box harus bilangan bulat 1–500.');
    return Array.from({ length: quantity }, (_, index) => ({
        x: ((index % COLUMNS) - (COLUMNS - 1) / 2) * 1.02,
        y: 0.42 + BOX_HEIGHT / 2 + Math.floor(index / (COLUMNS * ROWS)) * 0.8,
        z: (Math.floor(index / COLUMNS) % ROWS - (ROWS - 1) / 2) * 1.16
    }));
}

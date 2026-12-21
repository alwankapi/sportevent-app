// Sample the visible rectangle, ignoring transparent padding added by Fit.
export function detectBackground({ data, width, height }) {
    let left = width, right = -1, top = height, bottom = -1;
    for (let i = 0; i < width * height; i++) {
        if (data[i * 4 + 3] < 240) continue;
        const x = i % width, y = Math.floor(i / width);
        left = Math.min(left, x);
        right = Math.max(right, x);
        top = Math.min(top, y);
        bottom = Math.max(bottom, y);
    }
    if (right < left) return null;

    const bins = new Map();
    let best, count = 0;
    function sample(x, y) {
        const i = (y * width + x) * 4;
        if (data[i + 3] < 240) return;
        const key = (data[i] >> 4) * 256 + (data[i + 1] >> 4) * 16 + (data[i + 2] >> 4);
        const hits = (bins.get(key) ?? 0) + 1;
        bins.set(key, hits);
        if (hits > count) {
            best = i;
            count = hits;
        }
    }
    for (let x = left; x <= right; x++) {
        sample(x, top);
        sample(x, bottom);
    }
    for (let y = top; y <= bottom; y++) {
        sample(left, y);
        sample(right, y);
    }
    if (count < (right - left + bottom - top + 2) * 0.8) return null;
    return '#' + Array.from(data.slice(best, best + 3), n => n.toString(16).padStart(2, '0')).join('');
}

export function removeBackground({ data, width, height }, color, tolerance) {
    const [r, g, b] = color.slice(1).match(/../g).map(channel => parseInt(channel, 16));
    const limit = Math.round(tolerance * 255 / 100);
    const seen = new Uint8Array(width * height);
    const queue = new Uint32Array(seen.length);
    let end = 0, changed = 0;
    function visit(index) {
        if (seen[index]) return;
        seen[index] = 1;
        const i = index * 4;
        const alpha = data[i + 3];
        if (alpha) {
            const distance = Math.max(Math.abs(data[i] - r), Math.abs(data[i + 1] - g), Math.abs(data[i + 2] - b));
            // Feather only the boundary. Never flood through a partially matched pixel.
            if (distance > limit) {
                if (limit && distance < limit + 12) data[i + 3] = alpha * (distance - limit) / 12;
                return;
            }
            data[i + 3] = 0;
            changed++;
        }
        queue[end++] = index;
    }
    for (let x = 0; x < width; x++) {
        visit(x);
        visit((height - 1) * width + x);
    }
    for (let y = 0; y < height; y++) {
        visit(y * width);
        visit(y * width + width - 1);
    }
    for (let head = 0; head < end; head++) {
        const index = queue[head];
        if (index % width) visit(index - 1);
        if (index % width < width - 1) visit(index + 1);
        if (index >= width) visit(index - width);
        if (index + width < seen.length) visit(index + width);
    }
    return changed;
}

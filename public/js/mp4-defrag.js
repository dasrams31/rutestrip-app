/*
 * rsDefragMp4(bytes): rewrite the MP4 that the browser's MediaRecorder produces into a plain one.
 *
 * MediaRecorder writes a fragmented MP4: a header that says the video lasts (almost) nothing, then
 * the picture in many small pieces (moof + mdat). Browsers play that, but phone galleries and chat
 * apps read the header and show a clip of a few seconds, or cut it short. This puts every frame in
 * one table (stts, stsz, stss, stco) with the real length in the header, table first, so any player
 * reads the whole video.
 *
 * Takes and returns a Uint8Array. Returns null when the file is not a single-track fragmented MP4
 * it understands; the caller then keeps the original file. Used by the 3D terrain recording on the
 * route page (resources/views/routes/show.blade.php).
 */
(function (root) {
    'use strict';

    var CONTAINERS = { moov: 1, trak: 1, mdia: 1, minf: 1, stbl: 1 };
    var REPLACED = { stts: 1, ctts: 1, stss: 1, stsc: 1, stsz: 1, stco: 1, co64: 1 };

    function run(src) {
        var dv = new DataView(src.buffer, src.byteOffset, src.byteLength);
        var name = function (o) { return String.fromCharCode(src[o + 4], src[o + 5], src[o + 6], src[o + 7]); };
        var u64 = function (o) { return dv.getUint32(o) * 4294967296 + dv.getUint32(o + 4); };

        // Boxes between two offsets: { type, start, end, body } (body = first byte after the box header).
        var list = function (from, to) {
            var out = [], o = from;
            while (o + 8 <= to) {
                var size = dv.getUint32(o), head = 8;
                if (size === 1) { size = u64(o + 8); head = 16; }
                if (size === 0) size = to - o;
                if (size < head || o + size > to) throw new Error('bad box');
                out.push({ type: name(o), start: o, end: o + size, body: o + head });
                o += size;
            }
            return out;
        };
        var inside = function (box) { return list(box.body, box.end); };
        var first = function (boxes, type) { for (var i = 0; i < boxes.length; i++) if (boxes[i].type === type) return boxes[i]; return null; };
        var all = function (boxes, type) { return boxes.filter(function (b) { return b.type === type; }); };

        var top = list(0, src.length);
        var ftyp = first(top, 'ftyp'), moov = first(top, 'moov'), moofs = all(top, 'moof');
        if (!ftyp || !moov || !moofs.length) return null;
        var moovKids = inside(moov);
        if (all(moovKids, 'trak').length !== 1) return null;

        // Defaults for every piece (mvex > trex): duration, size, flags.
        var def = { duration: 0, size: 0, flags: 0 };
        var mvex = first(moovKids, 'mvex'), trex = mvex && first(inside(mvex), 'trex');
        if (trex) def = { duration: dv.getUint32(trex.body + 12), size: dv.getUint32(trex.body + 16), flags: dv.getUint32(trex.body + 20) };

        // Every frame of every piece: where its bytes are, when it is decoded, whether it is a keyframe.
        var samples = [], clock = 0;
        moofs.forEach(function (moof) {
            var trafs = all(inside(moof), 'traf');
            if (trafs.length !== 1) throw new Error('one track per piece expected');
            var kids = inside(trafs[0]);
            var tfhd = first(kids, 'tfhd'), tfdt = first(kids, 'tfdt');
            if (!tfhd) throw new Error('no tfhd');
            var hf = dv.getUint32(tfhd.body) & 0xffffff, p = tfhd.body + 8;
            var base = moof.start, d = { duration: def.duration, size: def.size, flags: def.flags };
            if (hf & 0x01) { base = u64(p); p += 8; }
            if (hf & 0x02) p += 4;
            if (hf & 0x08) { d.duration = dv.getUint32(p); p += 4; }
            if (hf & 0x10) { d.size = dv.getUint32(p); p += 4; }
            if (hf & 0x20) { d.flags = dv.getUint32(p); p += 4; }
            if (tfdt) clock = src[tfdt.body] === 1 ? u64(tfdt.body + 4) : dv.getUint32(tfdt.body + 4);

            var at = null; // where the next frame's bytes start
            all(kids, 'trun').forEach(function (trun) {
                var version = src[trun.body], rf = dv.getUint32(trun.body) & 0xffffff;
                var count = dv.getUint32(trun.body + 4), q = trun.body + 8, firstFlags = null;
                if (rf & 0x01) { at = base + dv.getInt32(q); q += 4; }
                if (rf & 0x04) { firstFlags = dv.getUint32(q); q += 4; }
                if (at === null) throw new Error('no data offset');
                for (var i = 0; i < count; i++) {
                    var duration = d.duration, size = d.size, flags = i === 0 && firstFlags !== null ? firstFlags : d.flags, shift = 0;
                    if (rf & 0x100) { duration = dv.getUint32(q); q += 4; }
                    if (rf & 0x200) { size = dv.getUint32(q); q += 4; }
                    if (rf & 0x400) { flags = dv.getUint32(q); q += 4; }
                    if (rf & 0x800) { shift = version === 0 ? dv.getUint32(q) : dv.getInt32(q); q += 4; }
                    if (at + size > src.length) throw new Error('frame outside file');
                    samples.push({ at: at, size: size, time: clock, duration: duration, shift: shift, key: !(flags & 0x10000) });
                    at += size;
                    clock += duration;
                }
            });
        });
        if (!samples.length) return null;

        // A frame lasts until the next one starts (pieces can leave small gaps); the last keeps its own length.
        var n = samples.length, total = 0, dataSize = 0, i;
        for (i = 0; i < n; i++) {
            var gap = i + 1 < n ? samples[i + 1].time - samples[i].time : samples[i].duration;
            samples[i].duration = gap > 0 ? gap : Math.max(1, samples[i].duration);
            total += samples[i].duration;
            dataSize += samples[i].size;
        }
        if (dataSize > 0xfff00000) return null; // would need 64-bit offsets; such a recording is not made here

        // ---- writing ----
        var bytes = function (length) { return new Uint8Array(length); };
        var join = function (parts) {
            var length = 0, k;
            for (k = 0; k < parts.length; k++) length += parts[k].length;
            var out = bytes(length), o = 0;
            for (k = 0; k < parts.length; k++) { out.set(parts[k], o); o += parts[k].length; }
            return out;
        };
        var box = function (type, parts) {
            var body = join(parts), out = bytes(8 + body.length);
            new DataView(out.buffer).setUint32(0, out.length);
            for (var k = 0; k < 4; k++) out[4 + k] = type.charCodeAt(k);
            out.set(body, 8);
            return out;
        };
        var table = function (type, version, words) { // full box: version + flags, then 32-bit numbers
            var body = bytes(4 + words.length * 4), view = new DataView(body.buffer);
            body[0] = version;
            for (var k = 0; k < words.length; k++) view.setUint32(4 + k * 4, words[k] >>> 0);
            return box(type, [body]);
        };
        var copy = function (b) { return src.slice(b.start, b.end); };
        var put64 = function (view, o, value) { view.setUint32(o, Math.floor(value / 4294967296)); view.setUint32(o + 4, value >>> 0); };

        // mvhd, tkhd and mdhd copied with the real length written in.
        var mvhd = first(moovKids, 'mvhd');
        var mdia = first(inside(first(moovKids, 'trak')), 'mdia'), mdhd = first(inside(mdia), 'mdhd');
        if (!mvhd || !mdhd) return null;
        var mediaScale = dv.getUint32(mdhd.body + (src[mdhd.body] === 1 ? 20 : 12));
        var movieScale = dv.getUint32(mvhd.body + (src[mvhd.body] === 1 ? 20 : 12));
        if (!mediaScale || !movieScale) return null;
        var movieLength = Math.round(total * movieScale / mediaScale);
        var timed = function (b, value, v1, v0) { // offsets of the length field from the box body
            var out = copy(b), view = new DataView(out.buffer), head = b.body - b.start;
            if (src[b.body] === 1) put64(view, head + v1, value); else view.setUint32(head + v0, value);
            return out;
        };

        var stts = [], ctts = [], stss = [], sizes = [], shifted = false;
        for (i = 0; i < n; i++) {
            var s = samples[i];
            if (stts.length && stts[stts.length - 1] === s.duration) stts[stts.length - 2]++; else stts.push(1, s.duration);
            if (ctts.length && ctts[ctts.length - 1] === s.shift) ctts[ctts.length - 2]++; else ctts.push(1, s.shift);
            if (s.shift) shifted = true;
            if (s.key) stss.push(i + 1);
            sizes.push(s.size);
        }

        var build = function (b, dataStart) {
            if (b.type === 'mvex' || b.type === 'edts') return null; // only meant for the pieces
            if (b.type === 'mvhd') return timed(b, movieLength, 24, 16);
            if (b.type === 'tkhd') return timed(b, movieLength, 28, 20);
            if (b.type === 'mdhd') return timed(b, total, 24, 16);
            if (!CONTAINERS[b.type]) return REPLACED[b.type] ? null : copy(b);
            var parts = [];
            inside(b).forEach(function (kid) { var made = build(kid, dataStart); if (made) parts.push(made); });
            if (b.type === 'stbl') {
                parts.push(table('stts', 0, [stts.length / 2].concat(stts)));
                if (shifted) parts.push(table('ctts', 1, [ctts.length / 2].concat(ctts)));
                if (stss.length < n) parts.push(table('stss', 0, [stss.length].concat(stss)));
                parts.push(table('stsc', 0, [1, 1, n, 1])); // one chunk holding every frame
                parts.push(table('stsz', 0, [0, n].concat(sizes)));
                parts.push(table('stco', 0, [1, dataStart]));
            }
            return box(b.type, parts);
        };

        var head = copy(ftyp);
        var dataStart = head.length + build(moov, 0).length + 8; // the table's size does not depend on the offset in it
        var out = bytes(dataStart + dataSize), o = dataStart;
        out.set(head, 0);
        out.set(build(moov, dataStart), head.length);
        new DataView(out.buffer).setUint32(dataStart - 8, 8 + dataSize);
        out.set([109, 100, 97, 116], dataStart - 4); // "mdat"
        for (i = 0; i < n; i++) {
            out.set(src.subarray(samples[i].at, samples[i].at + samples[i].size), o);
            o += samples[i].size;
        }
        return out;
    }

    root.rsDefragMp4 = function (bytes) {
        try { return run(bytes); } catch (e) { return null; }
    };
})(typeof window !== 'undefined' ? window : globalThis);

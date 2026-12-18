/**
 * OCR Dokumen Indonesia (KK & Akta Kelahiran) - Client-Side Engine
 * Menggunakan Tesseract.js (gratis, berjalan 100% di browser tanpa API key)
 * + PDF.js untuk render file PDF + Canvas Preprocessing untuk akurasi optimal.
 */
(function (global) {
    'use strict';

    const TESSERACT_CDN = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
    const PDFJS_CDN = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
    const PDFJS_WORKER_CDN = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

    const MONTHS_ID = {
        'januari': 1, 'january': 1, 'jan': 1,
        'februari': 2, 'pebruari': 2, 'february': 2, 'feb': 2, 'peb': 2,
        'maret': 3, 'march': 3, 'mar': 3,
        'april': 4, 'apr': 4,
        'mei': 5, 'may': 5,
        'juni': 6, 'june': 6, 'jun': 6,
        'juli': 7, 'july': 7, 'jul': 7,
        'agustus': 8, 'august': 8, 'agu': 8, 'ags': 8, 'agst': 8,
        'september': 9, 'sept': 9, 'sep': 9,
        'oktober': 10, 'october': 10, 'okt': 10, 'oct': 10,
        'november': 11, 'nopember': 11, 'nov': 11, 'nop': 11,
        'desember': 12, 'december': 12, 'des': 12, 'dec': 12
    };

    const WORD_NUMS = {
        'nol': 0, 'kosong': 0,
        'satu': 1, 'kesatu': 1, 'pertama': 1, 'se': 1,
        'dua': 2, 'kedua': 2,
        'tiga': 3, 'ketiga': 3,
        'empat': 4, 'keempat': 4,
        'lima': 5, 'kelima': 5,
        'enam': 6, 'keenam': 6,
        'tujuh': 7, 'ketujuh': 7,
        'delapan': 8, 'kedelapan': 8,
        'sembilan': 9, 'kesembilan': 9,
        'sepuluh': 10,
        'sebelas': 11
    };

    let tesseractPromise = null;
    let pdfjsPromise = null;

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const existing = document.querySelector(`script[src="${src}"]`);
            if (existing && existing.dataset.loaded === '1') {
                return resolve();
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => {
                s.dataset.loaded = '1';
                resolve();
            };
            s.onerror = () => reject(new Error('Gagal memuat library: ' + src));
            document.head.appendChild(s);
        });
    }

    function ensureTesseract() {
        if (global.Tesseract) return Promise.resolve(global.Tesseract);
        if (!tesseractPromise) {
            tesseractPromise = loadScript(TESSERACT_CDN).then(() => {
                if (!global.Tesseract) throw new Error('Tesseract.js gagal dimuat.');
                return global.Tesseract;
            });
        }
        return tesseractPromise;
    }

    function ensurePdfJs() {
        if (global.pdfjsLib) return Promise.resolve(global.pdfjsLib);
        if (!pdfjsPromise) {
            pdfjsPromise = loadScript(PDFJS_CDN).then(() => {
                if (!global.pdfjsLib) throw new Error('PDF.js gagal dimuat.');
                global.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_CDN;
                return global.pdfjsLib;
            });
        }
        return pdfjsPromise;
    }

    /**
     * Render File / Blob (Gambar atau PDF) ke Canvas dengan rotasi & preprocessing kontras
     */
    async function renderSourceToCanvas(source, options = {}) {
        const rotation = ((options.rotation || 0) % 360 + 360) % 360;
        const enhance = options.enhance !== false;
        const maxWidth = options.maxWidth || 2200;

        let rawCanvas = document.createElement('canvas');

        const isPdf = (source instanceof Blob && source.type === 'application/pdf') ||
            (source instanceof File && /\.pdf$/i.test(source.name)) ||
            (typeof source === 'string' && /\.pdf(\?|$)/i.test(source));

        if (isPdf) {
            const pdfjs = await ensurePdfJs();
            let pdfData;
            if (source instanceof Blob) {
                pdfData = new Uint8Array(await source.arrayBuffer());
            } else {
                const resp = await fetch(source);
                if (!resp.ok) throw new Error('Gagal mengambil file PDF.');
                pdfData = new Uint8Array(await resp.arrayBuffer());
            }
            const pdf = await pdfjs.getDocument({ data: pdfData }).promise;
            const page = await pdf.getPage(1);
            const viewport = page.getViewport({ scale: 2.4 });
            rawCanvas.width = viewport.width;
            rawCanvas.height = viewport.height;
            const ctx = rawCanvas.getContext('2d');
            await page.render({ canvasContext: ctx, viewport }).promise;
        } else {
            const img = await loadImage(source);
            let w = img.naturalWidth || img.width;
            let h = img.naturalHeight || img.height;

            // Upscale foto kecil agar huruf kecil di KK/Akta terbaca jelas
            if (w < 1400) {
                const scale = Math.min(2.2, 1600 / Math.max(w, 1));
                w = Math.round(w * scale);
                h = Math.round(h * scale);
            } else if (w > maxWidth) {
                const scale = maxWidth / w;
                w = Math.round(w * scale);
                h = Math.round(h * scale);
            }

            rawCanvas.width = w;
            rawCanvas.height = h;
            const ctx = rawCanvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);
            ctx.drawImage(img, 0, 0, w, h);
        }

        // Terapkan rotasi jika diminta
        let outCanvas = rawCanvas;
        if (rotation !== 0) {
            outCanvas = document.createElement('canvas');
            const swap = rotation === 90 || rotation === 270;
            outCanvas.width = swap ? rawCanvas.height : rawCanvas.width;
            outCanvas.height = swap ? rawCanvas.width : rawCanvas.height;
            const octx = outCanvas.getContext('2d');
            octx.fillStyle = '#ffffff';
            octx.fillRect(0, 0, outCanvas.width, outCanvas.height);
            octx.translate(outCanvas.width / 2, outCanvas.height / 2);
            octx.rotate((rotation * Math.PI) / 180);
            octx.drawImage(rawCanvas, -rawCanvas.width / 2, -rawCanvas.height / 2);
        }

        // Preprocessing grayscale + contrast stretch (sangat membantu untuk kertas KK biru & Akta hijau)
        if (enhance) {
            const ctx = outCanvas.getContext('2d', { willReadFrequently: true });
            const imgData = ctx.getImageData(0, 0, outCanvas.width, outCanvas.height);
            const data = imgData.data;

            let minL = 255;
            let maxL = 0;
            const lum = new Uint8Array(data.length / 4);

            for (let i = 0, p = 0; i < data.length; i += 4, p++) {
                const g = Math.round(0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]);
                lum[p] = g;
                if (g < minL) minL = g;
                if (g > maxL) maxL = g;
            }

            const range = Math.max(maxL - minL, 1);
            const contrastFactor = 1.28;

            for (let i = 0, p = 0; i < data.length; i += 4, p++) {
                // Stretch histogram
                let v = ((lum[p] - minL) * 255) / range;
                // Mild S-curve / linear contrast boost around midtone
                v = (v - 128) * contrastFactor + 128;
                v = Math.max(0, Math.min(255, Math.round(v)));
                data[i] = v;
                data[i + 1] = v;
                data[i + 2] = v;
            }

            ctx.putImageData(imgData, 0, 0);
        }

        return outCanvas;
    }

    function loadImage(source) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            let objectUrl = null;
            img.onload = () => {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                resolve(img);
            };
            img.onerror = () => {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                reject(new Error('Gagal membaca gambar dokumen.'));
            };
            if (source instanceof Blob) {
                objectUrl = URL.createObjectURL(source);
                img.src = objectUrl;
            } else {
                img.src = source;
            }
        });
    }

    /**
     * Jalankan OCR Tesseract.js pada canvas/source
     */
    async function recognizeDocument(source, options = {}) {
        const onProgress = typeof options.onProgress === 'function' ? options.onProgress : () => {};
        const docTypeHint = options.docType || 'auto';

        onProgress({ stage: 'prepare', percent: 5, text: 'Menyiapkan & meningkatkan kontras dokumen...' });
        const canvas = await renderSourceToCanvas(source, options);

        onProgress({ stage: 'load', percent: 15, text: 'Memuat mesin OCR (Tesseract.js Bahasa Indonesia)...' });
        const Tesseract = await ensureTesseract();

        const result = await Tesseract.recognize(canvas, 'ind+eng', {
            logger: (m) => {
                if (!m || !m.status) return;
                if (m.status === 'loading tesseract core') {
                    onProgress({ stage: 'load', percent: 20, text: 'Memuat engine Tesseract...' });
                } else if (m.status === 'loading language traineddata') {
                    const p = Math.round(25 + (m.progress || 0) * 25);
                    onProgress({ stage: 'load', percent: p, text: 'Mengunduh kamus Bahasa Indonesia (disimpan di cache browser)...' });
                } else if (m.status === 'recognizing text') {
                    const p = Math.round(50 + (m.progress || 0) * 48);
                    onProgress({ stage: 'ocr', percent: p, text: `Membaca teks dokumen... ${Math.round((m.progress || 0) * 100)}%` });
                }
            }
        });

        const rawText = (result && result.data && result.data.text) ? result.data.text : '';
        const confidence = (result && result.data && typeof result.data.confidence === 'number')
            ? Math.round(result.data.confidence)
            : 0;

        onProgress({ stage: 'parse', percent: 99, text: 'Menganalisis data Nama, TTL, NIK & Orang Tua...' });

        const parsed = parseIndonesianDocument(rawText, docTypeHint);
        parsed.confidence = confidence;
        parsed.previewDataUrl = canvas.toDataURL('image/jpeg', 0.82);

        onProgress({ stage: 'done', percent: 100, text: 'Selesai!' });
        return parsed;
    }

    // =========================================================================
    // PARSER TEKS DOKUMEN INDONESIA (KK & AKTA KELAHIRAN)
    // =========================================================================

    function cleanSpaces(str) {
        return (str || '').replace(/[ \t]+/g, ' ').trim();
    }

    function cleanName(str) {
        if (!str) return '';
        let s = str
            .replace(/[|_~`^*=\[\]{}<>\\\/]/g, ' ')
            .replace(/^\s*[\d\.\-\)\:]+\s*/, '')
            .replace(/\s+/g, ' ')
            .trim();
        // Hapus kata penutup yang kadang ikut terbaca dari kalimat akta/KK
        s = s.replace(/\b(LAKI[\s\-]*LAKI|PEREMPUAN|ISLAM|KRISTEN|KATOLIK|HINDU|BUDDHA|KONGHUCU|BELUM|KAWIN|PELAJAR|MAHASISWA|WNI|ANAK\s+KE.*|YANG\s+LAHIR.*|KUTIPAN\s+INI.*|BERDASARKAN.*|PADA\s+TANGGAL.*|DENGAN\s+INI.*)$/i, '').trim();
        // Buang simbol sisa di ujung
        s = s.replace(/^[\s\.,;:\-'"()]+|[\s\.,;:\-'"()]+$/g, '').trim();
        // Hanya terima jika minimal 2 huruf
        if ((s.match(/[A-Za-z]/g) || []).length < 2) return '';
        return s.toUpperCase();
    }

    function cleanPlace(str) {
        if (!str) return '';
        let s = str
            .replace(/[|_~`^*=\[\]{}<>\\\/0-9]/g, ' ')
            .replace(/\b(PADA|TANGGAL|TGL|LAHIR|KABUPATEN|KAB|KOTA|PROVINSI|DI)\b/gi, (m) => {
                // Pertahankan "KOTA" atau "KABUPATEN" hanya jika bukan kata pembuka "DI"
                return /^(PADA|TANGGAL|TGL|LAHIR|DI)$/i.test(m) ? ' ' : m;
            })
            .replace(/\s+/g, ' ')
            .replace(/^[\s\.,;:\-'"()]+|[\s\.,;:\-'"()]+$/g, '')
            .trim();
        if ((s.match(/[A-Za-z]/g) || []).length < 3) return '';
        return s.toUpperCase();
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function formatIsoDate(year, month, day) {
        const y = parseInt(year, 10);
        const m = parseInt(month, 10);
        const d = parseInt(day, 10);
        if (isNaN(y) || isNaN(m) || isNaN(d)) return '';
        if (y < 1950 || y > 2030 || m < 1 || m > 12 || d < 1 || d > 31) return '';
        return `${y}-${pad2(m)}-${pad2(d)}`;
    }

    /**
     * Konversi bilangan terbilang Bahasa Indonesia (misal: "dua puluh lima", "dua ribu dua belas")
     */
    function parseIndonesianNumberWords(text) {
        if (!text) return null;
        const cleaned = text.toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
        if (!cleaned) return null;

        // Jika langsung angka
        if (/^\d+$/.test(cleaned)) {
            return parseInt(cleaned, 10);
        }

        const tokens = cleaned.split(' ');
        let total = 0;
        let current = 0;
        let matchedAny = false;

        for (let i = 0; i < tokens.length; i++) {
            const w = tokens[i];
            if (w === 'seribu') {
                current = (current || 1) * 1000;
                total += current;
                current = 0;
                matchedAny = true;
            } else if (w === 'ribu') {
                current = (current || 1) * 1000;
                total += current;
                current = 0;
                matchedAny = true;
            } else if (w === 'seratus') {
                total += 100;
                current = 0;
                matchedAny = true;
            } else if (w === 'ratus') {
                total += (current || 1) * 100;
                current = 0;
                matchedAny = true;
            } else if (w === 'puluh') {
                total += (current || 1) * 10;
                current = 0;
                matchedAny = true;
            } else if (w === 'belas') {
                total += (current || 1) + 10;
                current = 0;
                matchedAny = true;
            } else if (Object.prototype.hasOwnProperty.call(WORD_NUMS, w)) {
                current += WORD_NUMS[w];
                matchedAny = true;
            } else if (/^\d+$/.test(w)) {
                current += parseInt(w, 10);
                matchedAny = true;
            }
        }

        total += current;
        return matchedAny && total > 0 ? total : null;
    }

    /**
     * Parsing tanggal dari berbagai format (DD-MM-YYYY, DD Bulan YYYY, terbilang Akta)
     */
    function parseAnyDate(text) {
        if (!text) return '';
        const t = text.replace(/\s+/g, ' ');

        // 1. Format numerik DD-MM-YYYY atau DD/MM/YYYY
        let m = t.match(/\b(\d{1,2})[\-\/\.\s](\d{1,2})[\-\/\.\s]((?:19|20)\d{2})\b/);
        if (m) {
            const iso = formatIsoDate(m[3], m[2], m[1]);
            if (iso) return iso;
        }

        // 2. Format YYYY-MM-DD
        m = t.match(/\b((?:19|20)\d{2})[\-\/](\d{1,2})[\-\/](\d{1,2})\b/);
        if (m) {
            const iso = formatIsoDate(m[1], m[2], m[3]);
            if (iso) return iso;
        }

        // 3. Format "15 Januari 2012" atau "15 JAN 2012"
        const monthKeys = Object.keys(MONTHS_ID).join('|');
        const reDayMonthYear = new RegExp(`\\b(\\d{1,2})\\s+(?:bulan\\s+)?(${monthKeys})\\s+(?:tahun\\s+)?((?:19|20)\\d{2})\\b`, 'i');
        m = t.match(reDayMonthYear);
        if (m) {
            const monthNum = MONTHS_ID[m[2].toLowerCase()];
            const iso = formatIsoDate(m[3], monthNum, m[1]);
            if (iso) return iso;
        }

        // 4. Format terbilang Akta Kelahiran:
        // "tanggal dua puluh lima bulan Januari tahun dua ribu dua belas"
        // atau "tanggal lima belas Januari tahun dua ribu sebelas"
        const reSpelled = new RegExp(
            `(?:tanggal|tgl\\.?)\\s+([a-z0-9\\s]{1,35}?)\\s+(?:bulan\\s+)?(${monthKeys})\\s+(?:tahun\\s+)?([a-z0-9\\s]{4,45})`,
            'i'
        );
        m = t.match(reSpelled);
        if (m) {
            const day = parseIndonesianNumberWords(m[1]);
            const monthNum = MONTHS_ID[m[2].toLowerCase()];
            const year = parseIndonesianNumberWords(m[3]);
            if (day && monthNum && year) {
                const iso = formatIsoDate(year, monthNum, day);
                if (iso) return iso;
            }
        }

        return '';
    }

    function extractNikCandidates(text) {
        // Normalisasi karakter mirip angka hanya di sekitar deretan angka panjang
        const matches = text.match(/(?:\d[\s\-]?){15,17}/g) || [];
        const niks = [];
        for (const raw of matches) {
            const digits = raw.replace(/\D/g, '');
            if (digits.length === 16 && !niks.includes(digits)) {
                niks.push(digits);
            }
        }
        return niks;
    }

    function detectDocType(text, hint) {
        if (hint === 'kk' || hint === 'akta') return hint;
        const upper = (text || '').toUpperCase();
        let kkScore = 0;
        let aktaScore = 0;

        if (/KARTU\s+KELUARGA/.test(upper)) kkScore += 5;
        if (/KEPALA\s+KELUARGA/.test(upper)) kkScore += 3;
        if (/STATUS\s+HUBUNGAN|PENDIDIKAN|JENIS\s+PEKERJAAN/.test(upper)) kkScore += 3;
        if (/NAMA\s+ORANG\s+TUA/.test(upper)) kkScore += 3;
        const niks = extractNikCandidates(upper);
        if (niks.length >= 2) kkScore += 4;

        if (/AKTA\s+KELAHIRAN|KUTIPAN\s+AKTA/.test(upper)) aktaScore += 5;
        if (/TELAH\s+LAHIR/.test(upper)) aktaScore += 4;
        if (/ANAK\s+KE/.test(upper)) aktaScore += 3;
        if (/PENCATATAN\s+SIPIL|CATATAN\s+SIPIL/.test(upper)) aktaScore += 2;
        if (/BAHWA\s+DI\s+/.test(upper)) aktaScore += 3;

        if (kkScore > aktaScore) return 'kk';
        if (aktaScore > kkScore) return 'akta';
        return niks.length >= 2 ? 'kk' : 'akta';
    }

    /**
     * Parser khusus Akta Kelahiran Indonesia
     */
    function parseAkta(text) {
        const res = {
            nama: '',
            nik: '',
            gender: '',
            tempat_lahir: '',
            tanggal_lahir: '',
            nama_ayah: '',
            nama_ibu: ''
        };

        const flat = text.replace(/\r/g, '');
        const singleLine = flat.replace(/\n+/g, ' ').replace(/\s+/g, ' ');

        // NIK
        const niks = extractNikCandidates(flat);
        if (niks.length > 0) res.nik = niks[0];

        // Gender
        if (/LAKI[\s\-]*LAKI|\bPUTRA\b/i.test(singleLine)) {
            res.gender = 'L';
        } else if (/PEREMPUAN|\bPUTRI\b|\bWANITA\b/i.test(singleLine)) {
            res.gender = 'P';
        }

        // Tempat & Tanggal Lahir (pola standar akta: "bahwa di PEKALONGAN pada tanggal ...")
        const mBahwa = singleLine.match(/bahwa\s+di\s+([A-Za-z\s\.]{3,45}?)(?:,|\s+pada)?\s+(?:tanggal|tgl\.?)/i);
        if (mBahwa) {
            res.tempat_lahir = cleanPlace(mBahwa[1]);
        }

        // Pola label "Tempat/Tgl Lahir : Pekalongan, 12-05-2013"
        const mTtlLabel = flat.match(/Tempat\s*(?:\/|&|dan|,)?\s*T(?:ang)?g(?:a)?l\.?\s*Lahir\s*[:\-]\s*([A-Za-z\s\.]{2,40})[,\s]+([^\n]{6,45})/i);
        if (mTtlLabel) {
            if (!res.tempat_lahir) res.tempat_lahir = cleanPlace(mTtlLabel[1]);
            const d = parseAnyDate(mTtlLabel[2]);
            if (d) res.tanggal_lahir = d;
        }

        if (!res.tempat_lahir) {
            const mTmp = flat.match(/Tempat\s+Lahir\s*[:\-]\s*([^\n]{3,45})/i);
            if (mTmp) res.tempat_lahir = cleanPlace(mTmp[1]);
        }

        if (!res.tanggal_lahir) {
            // Cari bagian sekitar "pada tanggal ..."
            const mTglChunk = singleLine.match(/(?:pada\s+)?(?:tanggal|tgl\.?)\s+[^\.,;]{6,90}/i);
            if (mTglChunk) {
                res.tanggal_lahir = parseAnyDate(mTglChunk[0]);
            }
        }
        if (!res.tanggal_lahir) {
            res.tanggal_lahir = parseAnyDate(singleLine);
        }

        // Nama Anak: pola "telah lahir : <NAMA>" (bisa di baris yang sama atau baris berikutnya)
        const mTelahLahir = flat.match(/telah\s+lahir\s*[:\-]?\s*\n?\s*([A-Za-z][A-Za-z\s\.'\-]{2,70})/i);
        if (mTelahLahir) {
            const candidate = cleanName(mTelahLahir[1].split('\n')[0]);
            if (candidate && !/^(ANAK|LAKI|PEREMPUAN|SEORANG|BAYI)/.test(candidate)) {
                res.nama = candidate;
            }
        }

        // Pola alternatif: "telah lahir seorang anak laki-laki/perempuan bernama : <NAMA>"
        if (!res.nama) {
            const mBernama = singleLine.match(/(?:bernama|dengan\s+nama)\s*[:\-]?\s*([A-Za-z\s\.'\-]{3,70}?)(?:\s+anak\s+ke|\s+dari|\s*,|\s*\.|$)/i);
            if (mBernama) res.nama = cleanName(mBernama[1]);
        }

        // Pola label "Nama : ..."
        if (!res.nama) {
            const mNamaLabel = flat.match(/^\s*Nama(?:\s+Lengkap|\s+Anak)?\s*[:\-]\s*([^\n]{3,70})/im);
            if (mNamaLabel) res.nama = cleanName(mNamaLabel[1]);
        }

        // Nama Ayah & Ibu: pola "dari ayah <AYAH> dan ibu <IBU>" atau "dari suami istri <AYAH> dan <IBU>"
        const mOrtu = singleLine.match(
            /dari\s+(?:pasangan\s+)?(?:suami\s+istri|ayah)\s*[:\-]?\s*([A-Za-z\s\.'\-]{3,60}?)\s+dan\s+(?:ibu\s+|istri\s+)?[:\-]?\s*([A-Za-z\s\.'\-]{3,60}?)(?:\s+(?:kutipan|berdasarkan|yang|pada|dikeluarkan|di\s+[A-Z])|\.|,|$)/i
        );
        if (mOrtu) {
            res.nama_ayah = cleanName(mOrtu[1]);
            res.nama_ibu = cleanName(mOrtu[2]);
        }

        // Fallback label eksplisit Nama Ayah / Nama Ibu
        if (!res.nama_ayah) {
            const mAyah = flat.match(/(?:Nama\s+)?Ayah\s*[:\-]\s*([^\n]{3,60})/i);
            if (mAyah) res.nama_ayah = cleanName(mAyah[1]);
        }
        if (!res.nama_ibu) {
            const mIbu = flat.match(/(?:Nama\s+)?Ibu\s*[:\-]\s*([^\n]{3,60})/i);
            if (mIbu) res.nama_ibu = cleanName(mIbu[1]);
        }

        return res;
    }

    /**
     * Parser khusus Kartu Keluarga (KK) Indonesia
     * Mendeteksi beberapa anggota keluarga sekaligus + nama orang tua
     */
    function parseKK(text) {
        const lines = (text || '').replace(/\r/g, '').split('\n').map(l => cleanSpaces(l)).filter(Boolean);
        const members = [];

        let kepalaKeluarga = '';
        let detectedAyah = '';
        let detectedIbu = '';

        // 1. Cari Nama Kepala Keluarga di header KK
        for (const line of lines.slice(0, 12)) {
            const mKK = line.match(/Nama\s+Kepala\s+Keluarga\s*[:\-]\s*(.+)/i);
            if (mKK) {
                kepalaKeluarga = cleanName(mKK[1].split(/\s{2,}|Kecamatan|Kabupaten|Desa|Kelurahan|RT/i)[0]);
                break;
            }
        }

        // 2. Scan baris anggota keluarga (umumnya mengandung NIK 16 digit atau Gender + Tanggal Lahir)
        for (const line of lines) {
            // Skip baris header tabel
            if (/NAMA\s+LENGKAP|JENIS\s+KELAMIN|TEMPAT\s+LAHIR|TANGGAL\s+LAHIR|NO\.\s*PASPOR/i.test(line)) {
                continue;
            }

            const niks = extractNikCandidates(line);
            const hasGender = /LAKI[\s\-]*LAKI|PEREMPUAN/i.test(line);
            const isoDate = parseAnyDate(line);

            if (niks.length > 0 || (hasGender && isoDate)) {
                const nik = niks[0] || '';
                let gender = '';
                if (/LAKI[\s\-]*LAKI/i.test(line)) gender = 'L';
                else if (/PEREMPUAN/i.test(line)) gender = 'P';

                // Ekstrak Nama: teks sebelum NIK (jika ada NIK) atau sebelum LAKI-LAKI/PEREMPUAN
                let namaRaw = '';
                if (nik) {
                    const idx = line.indexOf(nik.slice(0, 8));
                    if (idx > 0) namaRaw = line.slice(0, idx);
                } else if (hasGender) {
                    const gm = line.match(/LAKI[\s\-]*LAKI|PEREMPUAN/i);
                    if (gm) namaRaw = line.slice(0, gm.index);
                }
                const nama = cleanName(namaRaw);

                // Ekstrak Tempat Lahir: teks antara gender (atau NIK) dan tanggal lahir
                let tempatLahir = '';
                let afterGender = line;
                const gm = line.match(/LAKI[\s\-]*LAKI|PEREMPUAN/i);
                if (gm) {
                    afterGender = line.slice(gm.index + gm[0].length);
                } else if (nik) {
                    const idx = line.indexOf(nik.slice(0, 8));
                    if (idx >= 0) afterGender = line.slice(idx + 16);
                }

                const dateMatch = afterGender.match(/\b\d{1,2}[\-\/\.\s]\d{1,2}[\-\/\.\s](?:19|20)\d{2}\b/);
                if (dateMatch) {
                    tempatLahir = cleanPlace(afterGender.slice(0, dateMatch.index));
                }

                if (nama || nik || isoDate) {
                    members.push({
                        nama,
                        nik,
                        gender,
                        tempat_lahir: tempatLahir,
                        tanggal_lahir: isoDate,
                        nama_ayah: '',
                        nama_ibu: ''
                    });
                }
            }
        }

        // 3. Cari bagian bawah KK: Status Hubungan (KEPALA KELUARGA, ISTRI, ANAK) & Nama Orang Tua (Ayah / Ibu)
        const upperText = lines.join('\n');
        const ayahIbuPairs = [];
        for (const line of lines) {
            // Baris tabel bawah KK sering mengandung "WNI" diikuti nama ayah & ibu, atau "ANAK"
            const mWni = line.match(/\bWNI\b\s+([A-Z\s\.'\-]{6,})$/i);
            if (mWni) {
                const rest = cleanSpaces(mWni[1]).replace(/[\-\d]+/g, ' ').trim();
                if (rest.length >= 6) {
                    ayahIbuPairs.push(rest);
                }
            }
        }

        // Heuristik sangat berguna di KK:
        // Anggota #1 (L) biasanya Kepala Keluarga (Ayah), Anggota #2 (P) biasanya Istri (Ibu)
        if (!detectedAyah) {
            if (kepalaKeluarga) {
                detectedAyah = kepalaKeluarga;
            } else {
                const firstMale = members.find(m => m.gender === 'L' && m.nama);
                if (firstMale) detectedAyah = firstMale.nama;
            }
        }
        if (!detectedIbu) {
            // Biasanya istri adalah anggota perempuan tertua (tahun lahir paling kecil / muncul di baris 2)
            const females = members.filter(m => m.gender === 'P' && m.nama);
            if (females.length > 0) {
                // Urutkan berdasarkan tahun lahir tertua jika ada tanggal lahir
                const sortedF = [...females].sort((a, b) => (a.tanggal_lahir || '9999').localeCompare(b.tanggal_lahir || '9999'));
                const oldestF = sortedF[0];
                // Pastikan kemungkinan besar ibu (lahir sebelum 2005 atau baris ke-2)
                if (oldestF && (!oldestF.tanggal_lahir || parseInt(oldestF.tanggal_lahir.slice(0, 4), 10) <= 2004 || members.indexOf(oldestF) <= 1)) {
                    detectedIbu = oldestF.nama;
                }
            }
        }

        // Tempelkan nama ayah & ibu ke setiap kandidat anak di KK
        members.forEach((m, idx) => {
            // Untuk anak (biasanya bukan baris 0 & 1 atau lahir >= 2005), isi nama ayah & ibu
            const birthYear = m.tanggal_lahir ? parseInt(m.tanggal_lahir.slice(0, 4), 10) : 0;
            const isLikelyChild = idx >= 2 || birthYear >= 2005;
            if (isLikelyChild) {
                m.nama_ayah = detectedAyah;
                m.nama_ibu = detectedIbu;
            }
        });

        // Pilih kandidat default atlet (anak termuda/pertama yang lahir >= 2005, atau anggota terakhir)
        let defaultMember = members.find(m => m.tanggal_lahir && parseInt(m.tanggal_lahir.slice(0, 4), 10) >= 2005)
            || members[members.length - 1]
            || {
                nama: '',
                nik: '',
                gender: '',
                tempat_lahir: '',
                tanggal_lahir: '',
                nama_ayah: detectedAyah,
                nama_ibu: detectedIbu
            };

        return {
            primary: {
                nama: defaultMember.nama || '',
                nik: defaultMember.nik || '',
                gender: defaultMember.gender || '',
                tempat_lahir: defaultMember.tempat_lahir || '',
                tanggal_lahir: defaultMember.tanggal_lahir || '',
                nama_ayah: defaultMember.nama_ayah || detectedAyah,
                nama_ibu: defaultMember.nama_ibu || detectedIbu
            },
            members,
            kepala_keluarga: kepalaKeluarga,
            ayah_ibu_raw: ayahIbuPairs
        };
    }

    function parseIndonesianDocument(rawText, docTypeHint = 'auto') {
        const docType = detectDocType(rawText, docTypeHint);

        if (docType === 'kk') {
            const kk = parseKK(rawText);
            const aktaFallback = parseAkta(rawText);

            // Gabungkan jika ada field kosong yang kebetulan tertangkap parser akta
            const merged = {
                nama: kk.primary.nama || aktaFallback.nama,
                nik: kk.primary.nik || aktaFallback.nik,
                gender: kk.primary.gender || aktaFallback.gender,
                tempat_lahir: kk.primary.tempat_lahir || aktaFallback.tempat_lahir,
                tanggal_lahir: kk.primary.tanggal_lahir || aktaFallback.tanggal_lahir,
                nama_ayah: kk.primary.nama_ayah || aktaFallback.nama_ayah,
                nama_ibu: kk.primary.nama_ibu || aktaFallback.nama_ibu
            };

            return {
                docType: 'kk',
                docTypeLabel: 'Kartu Keluarga (KK)',
                fields: merged,
                members: kk.members,
                rawText: rawText || ''
            };
        }

        const akta = parseAkta(rawText);
        const kkFallback = parseKK(rawText);

        const merged = {
            nama: akta.nama || kkFallback.primary.nama,
            nik: akta.nik || kkFallback.primary.nik,
            gender: akta.gender || kkFallback.primary.gender,
            tempat_lahir: akta.tempat_lahir || kkFallback.primary.tempat_lahir,
            tanggal_lahir: akta.tanggal_lahir || kkFallback.primary.tanggal_lahir,
            nama_ayah: akta.nama_ayah || kkFallback.primary.nama_ayah,
            nama_ibu: akta.nama_ibu || kkFallback.primary.nama_ibu
        };

        return {
            docType: 'akta',
            docTypeLabel: 'Akta Kelahiran',
            fields: merged,
            members: kkFallback.members.length > 1 ? kkFallback.members : [],
            rawText: rawText || ''
        };
    }

    global.OcrDokumen = {
        recognizeDocument,
        parseIndonesianDocument,
        parseAnyDate,
        parseIndonesianNumberWords
    };
})(window);

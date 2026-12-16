-- Sample data (taken from the KALCER.EXE design example)
USE komik;

INSERT INTO comics (id, slug, title, tagline, synopsis, hero_quote, kana_accent, cover_image, mascot_image, status, is_featured) VALUES
(1, 'kalcer-exe', 'KALCER.EXE', 'KISAH PROGRAMMER ANTI-KAKU',
 'Siapa bilang ngoding harus kaku? Ikuti keseharian Yuka ngeberesin bug sambil tetap tampil kalcer.',
 'Ngoding santai, deploy aman!', 'カルチャー', 'assets/img/yuka/thumbs-up.png', 'assets/img/yuka/squat-peace.png', 'ongoing', 1);

INSERT INTO comic_features (comic_id, position, title, body) VALUES
(1, 1, 'HUMOR TECH RELATABLE', 'Cerita seputar drama bug, deadline, dan klien yang dekat dengan keseharian developer.'),
(1, 2, 'GAYA KALCER ANTI-KAKU', 'Karakter utama dengan fashion streetwear/skena yang kontras dari stereotip IT.'),
(1, 3, 'SLICE OF LIFE & KOPI', 'Latar tongkrongan coffeeshop, begadang produktif, dan obrolan santai.'),
(1, 4, 'UPDATE RUTIN TIAP MINGGU', 'Format vertikal ringan yang nyaman dibaca langsung lewat smartphone.');

INSERT INTO chapters (id, comic_id, number, title, summary, published_at) VALUES
(1, 1, 2, 'DEPLOY HARI JUMAT', 'Niat hati pulang cepat buat nongkrong sore, eh server staging malah ngambek pas jam lima tepat.', '2026-11-27 17:00:00'),
(2, 1, 3, 'AMERICANO & ERROR 500', 'Begadang di coffeeshop demi ngejar hotfix darurat sambil ditemani es americano gelas kedua.', '2026-12-04 17:00:00'),
(3, 1, 4, 'OUTFIT SKENA KE KANTOR', 'Ketika celana kargo dan beanie jadi andalan presentasi sprint review di depan klien korporat.', '2026-12-11 17:00:00'),
(4, 1, 1, 'BUKAN PROGRAMMER KAKU', 'Kenalan sama Yuka: full-stack developer yang bukti kalau ngoding nggak harus kaku, kodenya rapi, gayanya tetap kalcer.', '2026-11-20 17:00:00'),
(5, 1, 5, 'REVISI KLIEN DI MALAM MINGGU', 'Sabtu malam santai berubah saat klien minta revisi kecil buat Senin pagi. Untung arsitektur kodenya modular: beres dalam 30 menit, nongkrong tetap lanjut.', '2026-12-18 17:00:00'),
(6, 1, 6, 'PIXEL-PERFECT & SALTING.EXE', 'Yuka lagi santai ngoding di kafe saat Jesica, UI/UX designer paling pixel-perfect, numpang meja. CPU otak Yuka langsung 100% usage, dan integrasi logika vs perasaan pun dimulai.', '2026-12-25 17:00:00'),
(7, 1, 7, 'LIVE DEMO BUG & MODE SERIUS', 'Dalam perjalanan ke toko buku, notifikasi merah masuk: endpoint demo nyangkut. Yuka mode serius, bug beres cepat, dan jalan bareng Jesica tetap lanjut.', '2027-01-01 17:00:00'),
(8, 1, 8, 'PRESENTASI DI DEPAN GEBETAN.EXE', 'Presentasi progres aplikasi biasanya santai buat Yuka, sampai Jesica ikut duduk di ruang review. RAM otak drop ke 2%, tapi demo tetap lolos tanpa catatan besar.', '2027-01-08 17:00:00'),
(9, 1, 9, 'LUNCH BREAK & RIVAL.EXE', 'Makan siang bareng Jesica terasa seperti reward terbaik, sampai Dion, rekan kerja yang akrab banget, ikut gabung di meja. Malamnya Yuka malah overthinking.', '2027-01-15 17:00:00');

-- Ep 02 pages: CONTOH KOMIK/1-3.jpeg converted to WebP.
-- Ep 03: komik/episode-03 pages (header cropped, WebP).
-- Ep 04: komik/episode-04 pages (header cropped, WebP).
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(1, 1, 'uploads/kalcer-exe/ep02-deploy-hari-jumat/01.webp'), (1, 2, 'uploads/kalcer-exe/ep02-deploy-hari-jumat/02.webp'), (1, 3, 'uploads/kalcer-exe/ep02-deploy-hari-jumat/03.webp'),
(2, 1, 'uploads/kalcer-exe/ep03-americano-error-500/01.webp'), (2, 2, 'uploads/kalcer-exe/ep03-americano-error-500/02.webp'), (2, 3, 'uploads/kalcer-exe/ep03-americano-error-500/03.webp'),
(3, 1, 'uploads/kalcer-exe/ep04-outfit-skena-ke-kantor/01.webp'), (3, 2, 'uploads/kalcer-exe/ep04-outfit-skena-ke-kantor/02.webp'), (3, 3, 'uploads/kalcer-exe/ep04-outfit-skena-ke-kantor/03.webp');

-- Episode 01 pages: komik/episode-01/EPS 1 bagian N.jpeg converted to WebP
-- and placed at the paths below.
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(4, 1, 'uploads/kalcer-exe/ep01-bukan-programmer-kaku/01.webp'),
(4, 2, 'uploads/kalcer-exe/ep01-bukan-programmer-kaku/02.webp'),
(4, 3, 'uploads/kalcer-exe/ep01-bukan-programmer-kaku/03.webp');

-- Ep 05: komik/episode-05 pages (header cropped, WebP).
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(5, 1, 'uploads/kalcer-exe/ep05-revisi-klien-di-malam-minggu/01.webp'),
(5, 2, 'uploads/kalcer-exe/ep05-revisi-klien-di-malam-minggu/02.webp'),
(5, 3, 'uploads/kalcer-exe/ep05-revisi-klien-di-malam-minggu/03.webp');

-- Ep 06: komik/episode-06 pages (header cropped, WebP).
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(6, 1, 'uploads/kalcer-exe/ep06-pixel-perfect-salting-exe/01.webp'),
(6, 2, 'uploads/kalcer-exe/ep06-pixel-perfect-salting-exe/02.webp'),
(6, 3, 'uploads/kalcer-exe/ep06-pixel-perfect-salting-exe/03.webp');

-- Ep 07: komik/episode-07 pages (header cropped, WebP).
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(7, 1, 'uploads/kalcer-exe/ep07-live-demo-bug-mode-serius/01.webp'),
(7, 2, 'uploads/kalcer-exe/ep07-live-demo-bug-mode-serius/02.webp'),
(7, 3, 'uploads/kalcer-exe/ep07-live-demo-bug-mode-serius/03.webp');

-- Ep 08: komik/episode-08 pages (header cropped, WebP).
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(8, 1, 'uploads/kalcer-exe/ep08-presentasi-di-depan-gebetan-exe/01.webp'),
(8, 2, 'uploads/kalcer-exe/ep08-presentasi-di-depan-gebetan-exe/02.webp'),
(8, 3, 'uploads/kalcer-exe/ep08-presentasi-di-depan-gebetan-exe/03.webp');

-- Ep 09: komik/episode-09 pages (header cropped, WebP).
INSERT INTO chapter_pages (chapter_id, page_number, image_path) VALUES
(9, 1, 'uploads/kalcer-exe/ep09-lunch-break-rival-exe/01.webp'),
(9, 2, 'uploads/kalcer-exe/ep09-lunch-break-rival-exe/02.webp'),
(9, 3, 'uploads/kalcer-exe/ep09-lunch-break-rival-exe/03.webp');

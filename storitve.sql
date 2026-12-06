-- Storitve in cene za AI Storitve (MySQL / phpMyAdmin)
-- Uvoz: phpMyAdmin -> baza ai_storitve -> zavihek "Uvozi" -> izberi to datoteko -> Izvedi
-- Cene urejaš v phpMyAdmin v tabeli storitve_paketi. Na Neon jih preneseš z: php sinhroniziraj.php storitve-v-neon

CREATE TABLE IF NOT EXISTS storitve_kategorije (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kljuc VARCHAR(40) NOT NULL UNIQUE,      -- v naslovu strani: storitve.php#kljuc
  naslov VARCHAR(100) NOT NULL,
  kratko VARCHAR(40) NOT NULL,           -- krajše ime za telefon
  opis TEXT NOT NULL,
  vrstni_red INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE IF NOT EXISTS storitve (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategorija_id INT NOT NULL,
  ime VARCHAR(150) NOT NULL,
  opis TEXT NOT NULL,
  opomba VARCHAR(255) NULL,              -- drobni tisk pod opisom (neobvezno)
  vrstni_red INT NOT NULL DEFAULT 0,
  FOREIGN KEY (kategorija_id) REFERENCES storitve_kategorije(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE IF NOT EXISTS storitve_paketi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  storitev_id INT NOT NULL,
  kolicina VARCHAR(60) NOT NULL,         -- npr. 10 slik
  cena VARCHAR(40) NOT NULL,             -- npr. 5 € (kar vidi obiskovalec)
  cena_centi INT NULL,                   -- za Stripe: 500 = 5 €. NULL = cena po dogovoru (povpraševanje)
  mesecno TINYINT(1) NOT NULL DEFAULT 0, -- 1 = mesečna naročnina
  enota VARCHAR(60) NOT NULL DEFAULT '', -- npr. 0,50 € na sliko
  priporocen TINYINT(1) NOT NULL DEFAULT 0, -- 1 = Najbolj priljubljeno
  vrstni_red INT NOT NULL DEFAULT 0,
  FOREIGN KEY (storitev_id) REFERENCES storitve(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

INSERT INTO storitve_kategorije (id, kljuc, naslov, kratko, opis, vrstni_red) VALUES
(1, 'slike', 'AI slike in grafika', 'AI slike', 'Slike za objave, fotografije izdelkov in oglasi, narejeni z AI.', 1),
(2, 'video', 'AI video generacija', 'AI video', 'Kratki videi za TikTok, Reels in Shorts, brez snemanja.', 2),
(3, 'avtomatizacija', 'AI avtomatizacija', 'Avtomatizacija', 'E-novice in objave na družbenih omrežjih, ki se pripravijo in pošljejo same.', 3);

INSERT INTO storitve (id, kategorija_id, ime, opis, opomba, vrstni_red) VALUES
(1, 1, 'Urejanje slik za družbena omrežja', 'Popravimo svetlobo, barve in ozadje ter sliko obrežemo za Instagram, Facebook ali TikTok.', NULL, 1),
(2, 1, 'Generiranje slik za družbena omrežja', 'Nove slike po tvojem opisu, v pravem formatu za objavo.', NULL, 2),
(3, 1, 'Studijske fotografije izdelkov', 'Iz navadne fotografije izdelka naredimo profesionalno studijsko sliko. Brez fotografa in brez studia.', NULL, 3),
(4, 1, 'Profesionalni oglasi', 'Oglas s sliko in besedilom, pripravljen za objavo.', 'Cena je odvisna od velikosti in števila formatov.', 4),
(5, 2, 'UGC videi', 'Kratki videi v slogu pristnih posnetkov uporabnikov, ki predstavijo tvoj izdelek ali storitev.', NULL, 1),
(6, 2, 'Animacija produktnih slik', 'Fotografija izdelka oživi v kratek video z gibanjem kamere, svetlobo in učinki.', NULL, 2),
(7, 3, 'Avtomatizacija e-novic', 'Pripravimo in pošljemo e-novice tvojim naročnikom.', 'Cena velja za eno pošiljanje: 5 € vključuje 100 prejemnikov, vsakih nadaljnjih 100 je 1 €.', 1),
(8, 3, 'Avtomatizacija družbenih omrežij', 'Avtomatsko objavljanje: ideje za objave, priprava in obdelava, opisi in hashtagi, generiranje objav in načrtovanje.', 'Cena velja za en račun na mesec.', 2);

INSERT INTO storitve_paketi (id, storitev_id, kolicina, cena, cena_centi, mesecno, enota, priporocen, vrstni_red) VALUES
(1, 1, '1 slika', '1 €', 100, 0, '', 0, 1),
(2, 1, '10 slik', '5 €', 500, 0, '0,50 € na sliko', 1, 2),
(3, 1, '50 slik', '20 €', 2000, 0, '0,40 € na sliko', 0, 3),
(4, 2, '1 slika', '2 €', 200, 0, '', 0, 1),
(5, 2, '5 slik', '5 €', 500, 0, '1 € na sliko', 1, 2),
(6, 2, '20 slik', '18 €', 1800, 0, '0,90 € na sliko', 0, 3),
(7, 3, '1 slika', '2 €', 200, 0, '', 0, 1),
(8, 3, '3 slike', '5 €', 500, 0, '1,67 € na sliko', 1, 2),
(9, 3, '10 slik', '15 €', 1500, 0, '1,50 € na sliko', 0, 3),
(10, 4, '1 oglas', 'od 10 €', NULL, 0, '', 0, 1),
(11, 4, '3 oglasi', 'od 25 €', NULL, 0, 'od 8,33 € na oglas', 1, 2),
(12, 4, '10 oglasov', 'od 75 €', NULL, 0, 'od 7,50 € na oglas', 0, 3),
(13, 5, '1 video', '5 €', 500, 0, '', 0, 1),
(14, 5, '3 videi', '12 €', 1200, 0, '4 € na video', 1, 2),
(15, 5, '10 videov', '35 €', 3500, 0, '3,50 € na video', 0, 3),
(16, 6, '1 video', '5 €', 500, 0, '', 0, 1),
(17, 6, '3 videi', '12 €', 1200, 0, '4 € na video', 1, 2),
(18, 6, '10 videov', '35 €', 3500, 0, '3,50 € na video', 0, 3),
(19, 7, 'do 100 prejemnikov', '5 €', 500, 0, '', 0, 1),
(20, 7, 'do 500 prejemnikov', '9 €', 900, 0, '1,80 € na 100', 1, 2),
(21, 7, 'do 1.000 prejemnikov', '14 €', 1400, 0, '1,40 € na 100', 0, 3),
(22, 8, '1 objava na teden', '25 € / mesec', 2500, 1, '', 0, 1),
(23, 8, '3 objave na teden', '59 € / mesec', 5900, 1, '4,54 € na objavo', 1, 2),
(24, 8, 'objava vsak dan', '119 € / mesec', 11900, 1, '3,92 € na objavo', 0, 3);

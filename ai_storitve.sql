-- Baza za spletno stran AI Storitve
-- Uvoz: phpMyAdmin -> zavihek "Uvozi" (Import) -> izberi to datoteko -> Izvedi

CREATE DATABASE IF NOT EXISTS ai_storitve
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_slovenian_ci;

USE ai_storitve;

DROP TABLE IF EXISTS prompti;
DROP TABLE IF EXISTS uporabniki;

-- Uporabniki (gesla so shranjena kot bcrypt hash, nikoli kot navadno besedilo)
CREATE TABLE uporabniki (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  ime       VARCHAR(50) NOT NULL,
  email     VARCHAR(255) NOT NULL UNIQUE,
  geslo     VARCHAR(255) NOT NULL,
  vloga     ENUM('uporabnik', 'admin') NOT NULL DEFAULT 'uporabnik',
  ustvarjen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- potrditev emaila s 6-mestno kodo (koda je shranjena samo kot hash)
  email_potrjen TINYINT(1) NOT NULL DEFAULT 0,
  koda_hash     VARCHAR(255) NULL,
  koda_velja    DATETIME NULL,
  koda_poskusi  INT NOT NULL DEFAULT 0,
  koda_poslana  DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

-- Admin račun ni vključen. Po uvozu se registriraj na strani (registracija.php ali Prijava z Google),
-- nato v phpMyAdmin zaženi (vpiši svoj email):
-- UPDATE uporabniki SET vloga = 'admin' WHERE email = 'tvoj@email.si';

CREATE TABLE prompti (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  naslov         VARCHAR(150) NOT NULL,
  besedilo       TEXT NOT NULL,
  odobren        TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = odobren (viden v knjižnici), 0 = čaka na pregled
  na_prvi_strani TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = Primary (viden na strani PROMPTI)
  avtor_id       INT NULL,
  ustvarjen      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (avtor_id) REFERENCES uporabniki(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

INSERT INTO prompti (naslov, besedilo, odobren, na_prvi_strani) VALUES
('Lego Prompt',
'Create a high-quality LEGO minifigure character based on the person in the reference image. Use the subject’s hairstyle, skin tone, facial expression, and outfit as inspiration. Translate their key features — such as eyes, eyebrows, mouth, and accessories — into the iconic LEGO minifigure aesthetic.',
1, 1),

('GTA V Effect',
'Rebuild the entire scene from the reference image as a real-time 3D render inside the GTA V RAGE engine. Do not apply a filter. Fully reconstruct all people, vehicles, architecture, terrain, and props as polygonal 3D assets native to GTA V. The result should look like an authentic in-game screenshot captured on a high-end PC, ultra settings enabled.

All subjects must be converted into clearly modeled geometry with visible polygon structure, baked normal maps, and game-ready textures. Faces, bodies, and clothing should follow GTA V character proportions and anatomy, slightly exaggerated, rigid, and digitally sculpted. Skin is matte and textured, no photographic pores. Hair is clumped, card-based, slightly stiff. Clothing uses flat fabric shaders with visible seams and texture repetition.

Environment must feel like Los Santos or Blaine County logic. Buildings are modular, edges slightly sharp, surfaces tiled and optimized. Roads, sidewalks, vegetation, street props, and background elements are simplified but dense, clearly game-constructed. No real-world photographic depth or lens artifacts.

Lighting follows GTA V real-time lighting behavior. Strong directional sunlight or overcast skylight depending on scene. Hard shadows with defined edges, subtle ambient occlusion in corners. Reflections are screen-space and imperfect. Colors are slightly saturated with the recognizable GTA V color grading. Contrast is controlled but punchy.

Materials must read as video game assets. Asphalt is flat and grainy. Metal has simple specular highlights. Glass is clean with limited reflection depth. Vegetation is slightly stiff and stylized. Nothing should appear physically accurate or cinematic-render realistic.

Camera should feel like a gameplay or Rockstar Editor capture. Third-person or free camera perspective. Slight wide-angle distortion. Stable framing. No depth-of-field blur. No motion blur unless minimal and engine-based.

Overall look is unmistakably GTA V. Real-time 3D. Polygonal. Textured. Optimized. Stylized realism. Clearly not a photograph.',
1, 1),

('Quality upscale Nano Banana',
'Ultra-high-resolution 4K enhancement based strictly on the provided reference image. Absolute fidelity to original facial anatomy, proportions, and identity. Preserve expression, gaze, pose, camera angle, framing, and perspective with zero deviation. Clothing, hair, skin, and background elements must remain unchanged in structure, placement, and design.

Recover fine-grain detail with natural realism. Enhance pores, fine lines, hair strands, eyelashes, fabric weave, seams, and material edges without introducing stylization. Maintain original color science, white balance, and tonal relationships exactly as captured. Lighting direction, intensity, contrast, and shadow behavior must match the source image precisely, with only improved clarity and expanded dynamic range. No relighting, no reshaping. Remove any grain.

Apply controlled sharpening and high-frequency detail reconstruction. Remove compression artifacts and noise while retaining authentic texture. No smoothing, no plastic skin, no artificial gloss. Facial features must remain consistent across the entire image with coherent anatomy and clean, stable edges.

Negative constraints: no warping, no facial drift, no added or missing anatomy, no altered hands, no distortions, no perspective shift, no text or graphics, no hallucinated detail, no stylized rendering. Output must read as a true-to-life, photorealistic upscale that matches the reference exactly, only clearer, sharper, and higher resolution.',
1, 1),

('MINECRAFT Prompt',
'{ "task": "image_transformation", "style": { "overall_aesthetic": "High-quality cinematic Minecraft screenshot.", "rendering_technique": "Mixed-media: Photorealistic subject embedded in a voxel-based environment." }, "subject_rules": { "main_subject": "The human person from the reference image must remain completely photorealistic and unchanged. No pixelation or block filters on their body, clothing, or face.", "interacting_objects": "CRITICAL: Any non-human object in direct physical contact with the subject e.g. or nearby pets dogs MUST be converted into Minecraft block models or mobs. A real dog becomes a Minecraft wolf." }, "environment_rules": { "background_analysis": "Analyze the reference image background structure and recreate it entirely out of Minecraft voxel blocks.", "elements": "Trees, terrain, paths, and foliage must be cubic blocks with pixel art textures.", "atmosphere": "Replicate the foggy forest atmosphere using blocky volumetric fog layers appropriate for Minecraft." }, "composition_and_lighting": { "camera": "Maintain the exact camera angle and framing from the reference photo.", "lighting": "Minecraft daylight with gentle haze and consistent block-based shadows." } } enhance',
1, 1);

-- Naročila (s strani Storitve, plačilo prek Stripe) in tiketi s strani Podpora
-- Storitve in cene so v storitve.sql
CREATE TABLE IF NOT EXISTS narocila (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  paket_id     INT NULL,
  storitev     VARCHAR(150) NOT NULL,
  paket        VARCHAR(60)  NOT NULL,
  cena         VARCHAR(40)  NOT NULL,
  cena_centi   INT NULL,
  mesecno      TINYINT(1) NOT NULL DEFAULT 0,
  uporabnik_id INT NULL,
  ime          VARCHAR(100) NOT NULL,
  email        VARCHAR(255) NOT NULL,
  opis         TEXT NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'caka_placilo',
  stripe_seja  VARCHAR(255) NULL,
  ustvarjeno   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  izbrisano    DATETIME NULL,  -- v košu od tega trenutka; po 30 dneh se trajno izbriše
  FOREIGN KEY (uporabnik_id) REFERENCES uporabniki(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE IF NOT EXISTS tiketi (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  uporabnik_id INT NULL,
  ime          VARCHAR(100) NOT NULL,
  email        VARCHAR(255) NOT NULL,
  zadeva       VARCHAR(150) NOT NULL,
  sporocilo    TEXT NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'odprt',
  ustvarjen    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (uporabnik_id) REFERENCES uporabniki(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

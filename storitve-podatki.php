<?php
// Storitve in cene iz baze (tabele storitve_kategorije, storitve, storitve_paketi).
// Urejaš jih v phpMyAdmin; začetni podatki so v storitve.sql. Na Neon: php sinhroniziraj.php storitve-v-neon
// Uporabljajo jih meni, začetna stran in storitve.php.

function storitve() {
    static $kategorije = null;
    if ($kategorije !== null) return $kategorije;
    $kategorije = [];
    try {
        $vrstice = poizvedba(
            "SELECT k.kljuc, k.naslov AS k_naslov, k.kratko, k.opis AS k_opis,
                    s.id AS s_id, s.ime, s.opis AS s_opis, s.opomba,
                    p.id AS p_id, p.kolicina, p.cena, p.cena_centi, p.mesecno, p.enota, p.priporocen
             FROM storitve_kategorije k
             JOIN storitve s ON s.kategorija_id = k.id
             JOIN storitve_paketi p ON p.storitev_id = s.id
             ORDER BY k.vrstni_red, k.id, s.vrstni_red, s.id, p.vrstni_red, p.id")->fetchAll();
    } catch (PDOException $e) {
        // tabel še ni (npr. Neon pred prenosom): stran deluje naprej, le brez storitev
        error_log("Storitve niso na voljo: " . $e->getMessage());
        return $kategorije;
    }
    foreach ($vrstice as $v) {
        $k = $v["kljuc"];
        if (!isset($kategorije[$k])) {
            $kategorije[$k] = ["naslov" => $v["k_naslov"], "kratko" => $v["kratko"], "opis" => $v["k_opis"], "storitve" => []];
        }
        $s = &$kategorije[$k]["storitve"][$v["s_id"]];
        if ($s === null) $s = ["ime" => $v["ime"], "opis" => $v["s_opis"], "opomba" => $v["opomba"], "paketi" => []];
        $s["paketi"][] = [
            "id"         => (int)$v["p_id"],
            "kolicina"   => $v["kolicina"],
            "cena"       => $v["cena"],
            "enota"      => $v["enota"],
            "priporocen" => (bool)$v["priporocen"],
        ];
        unset($s);
    }
    foreach ($kategorije as &$kat) $kat["storitve"] = array_values($kat["storitve"]);
    return $kategorije;
}

// Najnižja cena storitve (prvi paket), brez "od", za "od X €"
function storitev_od($storitev) {
    return preg_replace('/^od\s+/u', "", $storitev["paketi"][0]["cena"] ?? "");
}

// Najnižja cena v kategoriji
function kategorija_od($kategorija) {
    return storitev_od($kategorija["storitve"][0] ?? []);
}

// En paket s podatki o storitvi, za stran naročila
function najdi_paket($id) {
    try {
        return poizvedba(
            "SELECT p.id, p.kolicina, p.cena, p.cena_centi, p.mesecno, p.enota, s.ime AS storitev, s.opis AS storitev_opis
             FROM storitve_paketi p JOIN storitve s ON s.id = p.storitev_id WHERE p.id = ?", [(int)$id])->fetch() ?: null;
    } catch (PDOException $e) {
        return null;
    }
}

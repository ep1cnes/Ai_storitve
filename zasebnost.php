<?php
include "seja.php";
$naslov_strani = "Politika zasebnosti - AI Storitve";
include "glava.php";
?>

<main class="main-content">
    <div class="container">
        <header class="page-head">
            <h1 class="page-title">Politika zasebnosti</h1>
            <p class="page-lede">Katere podatke zbiramo, zakaj in kako jih lahko izbrišeš.</p>
        </header>

        <article class="prose">
            <p class="prose__meta">Velja od 4. decembra 2026</p>

            <h2>Kdo smo</h2>
            <p>AI Storitve (<a href="https://aistoritve.eu">aistoritve.eu</a>) je spletna stran s knjižnico promptov, orodji in tutoriali za umetno inteligenco. Upravljavec osebnih podatkov je skrbnik strani. Pišeš nam lahko na <a href="mailto:info@aistoritve.eu">info@aistoritve.eu</a>.</p>

            <h2>Katere podatke zbiramo</h2>
            <ul>
                <li><strong>Podatki računa:</strong> ime in email naslov, ki ju vpišeš ob registraciji, ter geslo. Geslo hranimo samo kot varnostni zgoščeni zapis (hash), nikoli v berljivi obliki.</li>
                <li><strong>Prijava z Google:</strong> če se prijaviš z Google, od Googla dobimo samo tvoje ime, email naslov in potrdilo, da je email preverjen. Ne dobimo tvojega Google gesla in nimamo dostopa do tvoje pošte, datotek ali drugih podatkov v Google računu.</li>
                <li><strong>Predlagani prompti:</strong> naslov in besedilo prompta, ki ga oddaš, skupaj s podatkom, kdo ga je oddal in kdaj.</li>
                <li><strong>Naročila:</strong> ime ali podjetje, email in opis tega, kar naročaš, ter izbrani paket in status plačila. Podatkov o kartici ne vidimo in ne hranimo: plačilo v celoti obdela Stripe.</li>
                <li><strong>Tiketi za podporo:</strong> ime, email, zadeva in sporočilo, ki ga oddaš na strani Podpora.</li>
                <li><strong>Sejni piškotek:</strong> ko si prijavljen, brskalnik hrani en nujen piškotek, ki te ohranja prijavljenega. Ne uporabljamo oglaševalskih ali analitičnih piškotkov in te ne sledimo po drugih straneh.</li>
            </ul>

            <h2>Zakaj jih uporabljamo</h2>
            <p>Podatke uporabljamo samo za delovanje strani: da se lahko prijaviš, da pregledamo in objavimo predlagane prompte, da izvedemo naročene storitve, odgovorimo na tikete ter da stran zaščitimo pred zlorabo. Podatkov ne prodajamo, ne oddajamo in jih ne uporabljamo za oglaševanje. Pravna podlaga je izvajanje storitve, ki si jo zahteval z registracijo (člen 6(1)(b) GDPR).</p>

            <h2>Kje so podatki shranjeni</h2>
            <p>Za delovanje uporabljamo te ponudnike, ki podatke obdelujejo v našem imenu:</p>
            <ul>
                <li><strong>Render</strong> gosti stran (strežniki v Frankfurtu, EU).</li>
                <li><strong>Neon</strong> gosti bazo podatkov (strežniki v Frankfurtu, EU).</li>
                <li><strong>Google</strong> skrbi za prijavo z Google, če jo izbereš, in dostavlja pisave, ki jih stran uporablja.</li>
                <li><strong>Stripe</strong> obdela plačila s kartico.</li>
                <li><strong>Resend</strong> nam dostavi obvestilo po emailu, ko oddaš naročilo ali tiket.</li>
                <li><strong>Loom</strong> predvaja videe na strani Tutoriali. Ko odpreš to stran, Loom prejme tvoj IP naslov.</li>
            </ul>

            <h2>Kako dolgo jih hranimo</h2>
            <p>Podatke računa hranimo, dokler račun obstaja. Ko zahtevaš izbris, izbrišemo račun v 30 dneh. Prompti, ki si jih oddal, ostanejo objavljeni brez povezave s tvojim računom, razen če zahtevaš, da jih izbrišemo.</p>

            <h2>Tvoje pravice</h2>
            <p>Imaš pravico do vpogleda v svoje podatke, do popravka, izbrisa in prenosa podatkov ter do ugovora obdelavi. Za katero koli od teh zahtev nam piši na <a href="mailto:info@aistoritve.eu">info@aistoritve.eu</a> z emaila, s katerim si registriran. Odgovorimo v 30 dneh. Pritožbo lahko vložiš tudi pri Informacijskem pooblaščencu (<a href="https://www.ip-rs.si" target="_blank" rel="noopener">ip-rs.si</a>).</p>

            <h2>Spremembe</h2>
            <p>Če to politiko spremenimo, na tej strani posodobimo datum veljavnosti. O večjih spremembah registrirane uporabnike obvestimo po emailu.</p>

            <p class="prose__meta">Glej tudi <a href="pogoji.php">Pogoje uporabe</a>.</p>
        </article>
    </div>
</main>

<?php include "noga.php"; ?>

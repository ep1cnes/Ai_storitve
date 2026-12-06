// Kopiranje in razširjanje kartic s prompti (prompti.php, admin.php).
// Brez onclick v HTML (Content-Security-Policy): gumbi imajo data-kopiraj="id besedila".
function copyText(id, btn) {
    const text = document.getElementById(id).innerText;
    navigator.clipboard.writeText(text);

    btn.classList.add("copied");
    btn.innerText = "KOPIRANO";
}

function resetBtn(btn) {
    btn.classList.remove("copied");
    btn.innerText = "KOPIRAJ";
}

document.addEventListener("click", e => {
    const btn = e.target.closest("[data-kopiraj]");
    if (btn) copyText(btn.dataset.kopiraj, btn);
});
document.addEventListener("mouseover", e => {
    const btn = e.target.closest("[data-kopiraj].copied");
    if (btn && !btn.contains(e.relatedTarget)) resetBtn(btn);
});

document.addEventListener("DOMContentLoaded", function () {
    // "Prikaži vse": gumb pod vsakim promptom, ki je skrajšan na tri vrstice. Klik na naslov naredi isto.
    const kartice = document.querySelectorAll(".prompt-card");
    const nastavi = (kartica, odprta) => {
        kartica.classList.toggle("expanded", odprta);
        const gumb = kartica.querySelector(".show-more");
        if (gumb) {
            gumb.textContent = odprta ? "Skrij" : "Prikaži vse";
            gumb.setAttribute("aria-expanded", odprta ? "true" : "false");
        }
    };

    kartice.forEach(kartica => {
        const besedilo = kartica.querySelector(".prompt-text");
        if (!besedilo) return;
        const gumb = document.createElement("button");
        gumb.type = "button";
        gumb.className = "show-more";
        gumb.textContent = "Prikaži vse";
        gumb.setAttribute("aria-expanded", "false");
        if (besedilo.id) gumb.setAttribute("aria-controls", besedilo.id);
        gumb.addEventListener("click", () => nastavi(kartica, !kartica.classList.contains("expanded")));
        besedilo.after(gumb);

        const naslov = kartica.querySelector(".prompt-title");
        if (naslov) naslov.addEventListener("click", () => nastavi(kartica, !kartica.classList.contains("expanded")));
    });

    // gumb je viden samo pri promptih, ki ne gredo v tri vrstice
    const preveri = () => kartice.forEach(kartica => {
        const besedilo = kartica.querySelector(".prompt-text");
        const gumb = kartica.querySelector(".show-more");
        if (!besedilo || !gumb || kartica.classList.contains("expanded")) return;
        gumb.hidden = besedilo.scrollHeight <= besedilo.clientHeight + 2;
    });
    preveri();
    window.addEventListener("resize", preveri);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(preveri);

    const popup = document.getElementById("popup");
    if (popup) {
        const zapri = () => {
            popup.classList.remove("show");
            history.replaceState(null, "", location.pathname);
        };
        document.getElementById("popupClose").addEventListener("click", zapri);
        popup.addEventListener("click", e => { if (e.target === popup) zapri(); });
    }
});

// Okno "Predlagaj prompt" na strani Prompti. Odpre se z gumbom ali s povezavo prompti.php#oddaj.
document.addEventListener("DOMContentLoaded", function () {
    const okno = document.getElementById("oddaj");
    if (!okno || typeof okno.showModal !== "function") return;

    const odpri = () => {
        if (okno.open) return;
        okno.showModal();
        const polje = okno.querySelector("input:not([type=hidden]), a");
        if (polje) polje.focus();
    };
    document.querySelectorAll("[data-odpri-oddajo]").forEach(g => g.addEventListener("click", odpri));
    okno.querySelector("[data-zapri-oddajo]").addEventListener("click", () => okno.close());
    // klik na zatemnjeno ozadje zapre okno
    okno.addEventListener("click", e => { if (e.target === okno) okno.close(); });
    okno.addEventListener("close", () => {
        if (location.hash === "#oddaj") history.replaceState(null, "", location.pathname + location.search);
    });
    if (location.hash === "#oddaj") odpri();
    // povezava "Predlagaj prompt" v meniju, ko si že na tej strani
    window.addEventListener("hashchange", () => { if (location.hash === "#oddaj") odpri(); });
    document.querySelectorAll('a[href$="#oddaj"]').forEach(a => a.addEventListener("click", e => {
        e.preventDefault();
        odpri();
    }));
});

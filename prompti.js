// Kopiranje in razširjanje kartic s prompti (prompti.php, admin.php)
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

document.addEventListener("DOMContentLoaded", function () {
    const cards = document.querySelectorAll(".prompt-card");

    document.querySelectorAll(".prompt-title").forEach(title => {
        title.addEventListener("click", function (e) {
            e.stopPropagation();
            const card = this.closest(".prompt-card");

            cards.forEach(c => {
                if (c !== card) c.classList.remove("expanded");
            });
            card.classList.toggle("expanded");
        });
    });

    document.addEventListener("click", function (e) {
        cards.forEach(card => {
            if (!card.contains(e.target)) card.classList.remove("expanded");
        });
    });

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

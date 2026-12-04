// Kopiranje in razširjanje kartic s prompti (prompti.php, knjiznica.php, admin.php)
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

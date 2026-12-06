// Obrazci: pokaži/skrij geslo (oko), sprotna pravila za geslo, ujemanje gesel in potrditev pred brisanjem.
// Vse prek poslušalcev dogodkov, brez onclick v HTML (Content-Security-Policy dovoli samo skripte iz datotek).
(function () {
    var PRAVILA = {
        dolzina:  function (v) { return Array.from(v).length >= 8; },
        stevilka: function (v) { return /\d/.test(v); },
        mala:     function (v) { return /\p{Ll}/u.test(v); },
        velika:   function (v) { return /\p{Lu}/u.test(v); }
    };

    // Oko: zamenja tip polja med password in text
    document.addEventListener("click", function (e) {
        var oko = e.target.closest(".geslo__oko");
        if (!oko) return;
        var vnos = document.getElementById(oko.getAttribute("aria-controls"));
        if (!vnos) return;
        var pokazi = vnos.type === "password";
        vnos.type = pokazi ? "text" : "password";
        oko.setAttribute("aria-pressed", pokazi ? "true" : "false");
        oko.setAttribute("aria-label", pokazi ? "Skrij geslo" : "Pokaži geslo");
        vnos.focus({ preventScroll: true });
        var konec = vnos.value.length;
        try { vnos.setSelectionRange(konec, konec); } catch (napaka) {}
    });

    function preveriEnako(vnos) {
        var drugo = document.getElementById(vnos.dataset.enako);
        if (drugo) vnos.setCustomValidity(vnos.value && vnos.value !== drugo.value ? "Gesli se ne ujemata." : "");
    }

    document.addEventListener("input", function (e) {
        var vnos = e.target;
        if (!vnos.dataset) return;

        // Sprotni seznam pravil pod geslom
        if (vnos.dataset.pravila) {
            var seznam = document.getElementById(vnos.dataset.pravila);
            if (seznam) seznam.querySelectorAll("[data-pravilo]").forEach(function (li) {
                li.classList.toggle("is-ok", PRAVILA[li.dataset.pravilo](vnos.value));
            });
            document.querySelectorAll('[data-enako="' + vnos.id + '"]').forEach(preveriEnako);
        }
        if (vnos.dataset.enako) preveriEnako(vnos);
    });

    // Gumbi v admin meniju z data-potrdi="Res izbrišem …?"
    document.addEventListener("submit", function (e) {
        var sporocilo = e.target.dataset && e.target.dataset.potrdi;
        if (sporocilo && !window.confirm(sporocilo)) e.preventDefault();
    });
})();
